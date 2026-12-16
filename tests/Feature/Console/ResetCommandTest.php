<?php

namespace Tests\Feature\Console;

use App\Contracts\ScreenshotService;
use Illuminate\Database\Console\Seeds\SeedCommand;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Nwidart\Modules\Commands\Database\SeedCommand as ModuleSeedCommand;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Facades\Module;
use Tests\TestCase;

/**
 * cattr:reset truncates every table (TRUNCATE commits implicitly in MySQL), so running it for real
 * would wipe the shared test database. The table listing is stubbed to return nothing and db:seed
 * and module:seed are replaced with recorders so only the command flow is exercised.
 * The enabled module list is explicitly controlled by each test.
 */
class ResetCommandTest extends TestCase
{
    private SeedCommand $seedCommand;
    private ModuleSeedCommand $moduleSeedCommand;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::partialMock()->shouldReceive('getTableListing')->andReturn([]);

        $this->seedCommand = new class ($this->app['db']) extends SeedCommand {
            public array $calls = [];

            public function handle(): int
            {
                $this->calls[] = $this->input->getArgument('class') ?? $this->option('class');

                return self::SUCCESS;
            }
        };
        $this->app->instance(SeedCommand::class, $this->seedCommand);

        $this->moduleSeedCommand = new class extends ModuleSeedCommand {
            public array $calls = [];

            public function handle(): int
            {
                $this->calls[] = [
                    'module' => $this->argument('module'),
                    'force' => $this->option('force'),
                ];

                return self::SUCCESS;
            }
        };
        $this->app->instance(ModuleSeedCommand::class, $this->moduleSeedCommand);
    }

    private function mockModules(array $modules, bool $expected = true): void
    {
        $original = Module::getFacadeRoot();

        $repository = $this->createMock(RepositoryInterface::class);
        $repository->expects($expected ? $this->once() : $this->never())
            ->method('getOrdered')
            ->willReturn($modules);

        Module::swap($repository);

        $this->beforeApplicationDestroyed(static function () use ($original): void {
            Module::swap($original);
        });
    }

    public function test_reset_with_seed_runs_db_and_module_seeders(): void
    {
        $this->mockModules([
            'FirstModule' => null,
            'SecondModule' => null,
        ]);

        $this->artisan('cattr:reset', ['--force' => true, '--seed' => true])->assertSuccessful();

        $this->assertSame(['InitialSeeder', 'Database\\Seeders\\DatabaseSeeder'], $this->seedCommand->calls);
        $this->assertSame([
            ['module' => ['FirstModule', 'SecondModule'], 'force' => true],
        ], $this->moduleSeedCommand->calls);
    }

    public function test_reset_with_seed_and_no_enabled_modules_skips_module_seeders(): void
    {
        $this->mockModules([]);

        $this->artisan('cattr:reset', ['--force' => true, '--seed' => true])->assertSuccessful();

        $this->assertSame(['InitialSeeder', 'Database\\Seeders\\DatabaseSeeder'], $this->seedCommand->calls);
        $this->assertSame([], $this->moduleSeedCommand->calls);
    }

    public function test_reset_without_seed_runs_only_initial_seeder(): void
    {
         $this->mockModules([], false);

        $this->artisan('cattr:reset', ['--force' => true])->assertSuccessful();

        $this->assertSame(['InitialSeeder'], $this->seedCommand->calls);
        $this->assertSame([], $this->moduleSeedCommand->calls);
    }

    public function test_reset_with_images_deletes_screenshots(): void
    {
        Storage::fake();
        Storage::put(ScreenshotService::PARENT_FOLDER . 'a.jpg', 'x');
        Storage::put(ScreenshotService::PARENT_FOLDER . ScreenshotService::THUMBS_FOLDER . 'a.jpg', 'x');
        Storage::put(ScreenshotService::PARENT_FOLDER . '.gitignore', '*');
        Storage::put('attachments/b.txt', 'x');

        $this->artisan('cattr:reset', ['--force' => true, '--images' => true])->assertSuccessful();

        Storage::assertMissing(ScreenshotService::PARENT_FOLDER . 'a.jpg');
        Storage::assertMissing(ScreenshotService::PARENT_FOLDER . ScreenshotService::THUMBS_FOLDER . 'a.jpg');
        Storage::assertExists(ScreenshotService::PARENT_FOLDER . '.gitignore');
        Storage::assertExists('attachments/b.txt');
    }
}
