<?php

namespace Tests\Feature\QueryFilters;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Facades\ProjectFactory;
use Tests\Facades\TaskFactory;
use Tests\Facades\UserFactory;
use Tests\TestCase;

/**
 * The generic list filter must not let a caller probe hidden attributes (e.g. the password hash) through
 * "search.fields" or "where", since the row count would act as a blind oracle for the hidden value.
 * A probe that cannot match the hash returns 0 rows if the hidden column is honoured, and the row is kept if the
 * hidden column is ignored as it should be.
 */
class HiddenColumnFilterTest extends TestCase
{
    private User $manager;

    private User $target;

    /** A value that is certainly not part of the target's password hash. */
    private const NON_MATCHING = 'not-a-bcrypt-fragment';

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = UserFactory::asManager()->withTokens()->create();
        $this->target = UserFactory::create();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function hiddenFieldSpellings(): array
    {
        return [
            'lowercase' => ['password'],
            'uppercase' => ['PASSWORD'],
            'mixed case' => ['Password'],
        ];
    }

    #[DataProvider('hiddenFieldSpellings')]
    public function test_search_cannot_probe_a_hidden_column(string $field): void
    {
        $response = $this->actingAs($this->manager)->postJson('users/count', [
            'where' => ['id' => $this->target->id],
            'search' => ['query' => self::NON_MATCHING, 'fields' => [$field]],
        ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('data.total'), 'The search on a hidden column must be ignored.');
    }

    #[DataProvider('hiddenFieldSpellings')]
    public function test_where_cannot_probe_a_hidden_column(string $field): void
    {
        $response = $this->actingAs($this->manager)->postJson('users/count', [
            'where' => [
                'id' => $this->target->id,
                $field => ['like', self::NON_MATCHING . '%'],
            ],
        ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('data.total'), 'The where on a hidden column must be ignored.');
    }

    #[DataProvider('hiddenFieldSpellings')]
    public function test_search_cannot_probe_a_hidden_column_of_a_relation(string $field): void
    {
        $task = TaskFactory::forUser($this->target)->create();

        $response = $this->actingAs($this->manager)->postJson('tasks/count', [
            'where' => ['id' => $task->id],
            'search' => ['query' => self::NON_MATCHING, 'fields' => ["users.$field"]],
        ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('data.total'), 'The search on a hidden relation column must be ignored.');
    }

    /**
     * @return array<string, array{int}>
     */
    public static function projectRoles(): array
    {
        return [
            'project manager' => [1],
            'project auditor' => [3],
        ];
    }

    #[DataProvider('projectRoles')]
    public function test_project_role_cannot_probe_a_hidden_column_of_a_project_member(int $roleId): void
    {
        $actor = UserFactory::asUser()->withTokens()->create();
        $project = ProjectFactory::create();
        $project->users()->attach($actor->id, ['role_id' => $roleId]);
        $project->users()->attach($this->target->id, ['role_id' => 2]);

        $response = $this->actingAs($actor)->postJson('users/count', [
            'where' => ['id' => $this->target->id],
            'search' => ['query' => self::NON_MATCHING, 'fields' => ['password']],
        ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('data.total'), 'The search on a hidden column must be ignored.');
    }

    public function test_search_validation_does_not_query_the_schema_per_field(): void
    {
        $schemaQueries = function (array $fields): int {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->actingAs($this->manager)
                ->postJson('users/count', ['search' => ['query' => 'x', 'fields' => $fields]])
                ->assertOk();

            $count = count(array_filter(
                DB::getQueryLog(),
                static fn(array $query): bool => str_contains(strtolower($query['query']), 'information_schema')
            ));

            DB::disableQueryLog();

            return $count;
        };

        $single = $schemaQueries(['email']);

        $this->assertGreaterThan(0, $single, 'The schema is expected to be read at least once.');
        $this->assertSame($single, $schemaQueries(array_fill(0, 50, 'email')));
    }

    public function test_search_by_a_visible_column_still_works(): void
    {
        $response = $this->actingAs($this->manager)->postJson('users/count', [
            'search' => ['query' => $this->target->email, 'fields' => ['email']],
        ]);

        $response->assertOk();
        $this->assertSame(1, $response->json('data.total'));
    }
}
