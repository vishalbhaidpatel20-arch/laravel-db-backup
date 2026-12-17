<?php

namespace DbBackup\Tests;

use DbBackup\DbBackupServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'db-backup-tests-'.uniqid();
        config(['db-backup.path' => $this->backupDir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupDir);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [DbBackupServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
    }

    /**
     * The history stays in the SQLite test database (already connected), while the package
     * is told the app runs on MySQL. mysqldump itself is faked.
     */
    protected function fakeMysqldump(bool $succeeds = true): void
    {
        DB::connection()->getPdo();

        config(['database.connections.testing' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'username' => 'root',
            'password' => 'secret',
            'database' => 'app',
        ]]);

        Process::fake(function (PendingProcess $process) use ($succeeds) {
            if (! $succeeds) {
                return Process::result(errorOutput: 'Access denied', exitCode: 2);
            }

            foreach ($process->command as $argument) {
                if (str_starts_with($argument, '--result-file=')) {
                    File::put(substr($argument, strlen('--result-file=')), '-- dump');
                }
            }

            return Process::result();
        });
    }
}
