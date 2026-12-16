<?php

namespace App\Console\Commands;

use App\Contracts\ScreenshotService;
use Exception;
use Illuminate\Console\Command;
use DB;
use Illuminate\Database\Console\Seeds\SeedCommand;
use Nwidart\Modules\Commands\Database\SeedCommand as ModuleSeedCommand;
use Nwidart\Modules\Facades\Module;
use Illuminate\Support\Facades\Schema;
use Settings;
use Storage;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'cattr:reset')]
class ResetCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cattr:reset {--s|seed} {--f|force} {--i|images}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cattr flush database';

    protected array $protectedTables = ['migrations', 'jobs', 'failed_jobs'];

    /**
     * Execute the console command.
     *
     * @throws Exception
     */
    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Are you sure want to drop data for your Cattr instance?')) {
            return 0;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        $tables = Schema::getTableListing(DB::connection()->getDatabaseName(), false);
        foreach ($tables as $table) {
            if (!in_array($table, $this->protectedTables, true)) {
                DB::table($table)->truncate();
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        if ($this->option('images')) {
            // Files rather than the directory: keeps dotfiles such as the .gitignore of a source checkout
            Storage::delete(array_filter(
                Storage::allFiles(ScreenshotService::PARENT_FOLDER),
                static fn (string $path) => !str_starts_with(basename($path), '.'),
            ));
        }

        $this->call(SeedCommand::class, [
            '--class' => 'InitialSeeder',
            '--force' => true
        ]);

        if ($this->option('seed')) {
            $this->call(SeedCommand::class, [
                '--force' => true
            ]);

            $modules = array_keys(Module::getOrdered());

            if ($modules !== []) {
                // module:seed (nwidart/laravel-modules 13) seeds only the modules passed as arguments
                // and prompts for them when the list is empty, so pass every enabled module explicitly.
                $this->call(ModuleSeedCommand::class, [
                    'module' => $modules,
                    '--force' => true,
                    '--no-interaction' => true,
                ]);
            }
        }

        return 0;
    }
}
