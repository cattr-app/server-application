<?php

namespace Tests\Feature\Tasks;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskHistory;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Facades\TaskFactory;
use Tests\Facades\UserFactory;
use Tests\TestCase;
use Tests\TestResponse;

class ActivityTest extends TestCase
{
    private const URI = 'tasks/activity';

    private User $admin;
    private Task $task;

    /** @var int[] comment ids in creation (ascending) order */
    private array $commentIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = UserFactory::refresh()->asAdmin()->withTokens()->create();
        $this->task = TaskFactory::create();

        foreach (['First', 'Second'] as $content) {
            $this->commentIds[] = TaskComment::create([
                'task_id' => $this->task->id,
                'user_id' => $this->admin->id,
                'content' => $content,
            ])->id;
        }
    }

    private function request(string $type, array $extra = []): TestResponse
    {
        return $this->actingAs($this->admin)->postJson(self::URI, [
            'task_id' => $this->task->id,
            'type' => $type,
            'page' => 1,
        ] + $extra);
    }

    private function idsOf(array $items): array
    {
        return collect($items)->where('content', '!=', null)->pluck('id')->all();
    }

    public static function activityTypes(): array
    {
        return [['all'], ['history'], ['comments']];
    }

    #[DataProvider('activityTypes')]
    public function test_order_by_is_optional(string $type): void
    {
        $this->request($type)->assertOk();
    }

    #[DataProvider('activityTypes')]
    public function test_order_by_without_direction_is_accepted(string $type): void
    {
        $this->request($type, ['orderBy' => ['id']])->assertOk();
    }

    public static function invalidOrderBy(): array
    {
        return [
            'empty' => [[]],
            'unknown direction' => [['id', 'invalid']],
            'too many items' => [['id', 'asc', 'extra']],
            'no column' => [[1 => 'asc']],
            'sparse' => [[0 => 'id', 2 => 'desc']],
        ];
    }

    #[DataProvider('invalidOrderBy')]
    public function test_malformed_order_by_is_rejected(array $orderBy): void
    {
        $this->request('comments', ['orderBy' => $orderBy])->assertUnprocessable();
    }

    public function test_direction_is_case_insensitive(): void
    {
        $desc = $this->idsOf($this->request('comments', ['orderBy' => ['id', 'DESC']])->json('data'));

        $this->assertSame(array_reverse($this->commentIds), $desc);
    }

    public function test_default_direction_is_ascending(): void
    {
        $default = $this->idsOf($this->request('comments')->json('data'));
        $idOnly = $this->idsOf($this->request('comments', ['orderBy' => ['id']])->json('data'));
        $asc = $this->idsOf($this->request('comments', ['orderBy' => ['id', 'asc']])->json('data'));
        $desc = $this->idsOf($this->request('comments', ['orderBy' => ['id', 'desc']])->json('data'));

        $this->assertSame($this->commentIds, $default);
        $this->assertSame($this->commentIds, $idOnly);
        $this->assertSame($this->commentIds, $asc);
        $this->assertSame(array_reverse($this->commentIds), $desc);
    }

    private function createHistory(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            TaskHistory::create([
                'task_id' => $this->task->id,
                'user_id' => $this->admin->id,
                'field' => 'task_name',
                'old_value' => "old $i",
                'new_value' => "new $i",
            ]);
        }
    }

    public function test_all_search_serves_only_the_sources_that_have_the_field(): void
    {
        $this->createHistory(3);

        $response = $this->request('all', ['search' => ['query' => 'First', 'fields' => ['content']]]);

        $response->assertOk()->assertJsonPath('pagination.total', 1);
        $this->assertSame([$this->commentIds[0]], collect($response->json('data'))->pluck('id')->all());
    }

    public function test_all_search_by_a_field_of_both_sources_searches_each_of_them(): void
    {
        $this->createHistory(3);

        $response = $this->request('all', ['search' => ['query' => 'new 1', 'fields' => ['content', 'new_value']]]);

        $response->assertOk()->assertJsonPath('pagination.total', 1);
        $this->assertSame('new 1', $response->json('data.0.new_value'));
    }

    public function test_history_search_by_a_comment_only_field_finds_nothing(): void
    {
        $this->createHistory(3);

        $this->request('history', ['search' => ['query' => 'old', 'fields' => ['content']]])
            ->assertOk()
            ->assertJsonPath('pagination.total', 0);
    }

    public function test_comments_search_by_a_matching_field_finds_the_comment(): void
    {
        $response = $this->request('comments', ['search' => ['query' => 'Second', 'fields' => ['content']]]);

        $response->assertOk()->assertJsonPath('pagination.total', 1);
        $this->assertSame([$this->commentIds[1]], collect($response->json('data'))->pluck('id')->all());
    }

    public function test_search_by_unknown_fields_finds_nothing_in_any_source(): void
    {
        $this->createHistory(3);

        foreach (['all', 'comments', 'history'] as $type) {
            $this->request($type, ['search' => ['query' => 'x', 'fields' => ['missing', 'user.password']]])
                ->assertOk()
                ->assertJsonPath('pagination.total', 0);
        }
    }

    public function test_activity_without_search_is_unchanged(): void
    {
        $this->createHistory(3);

        $this->request('all')->assertOk()->assertJsonPath('pagination.total', 5);
    }
}
