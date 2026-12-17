<?php

namespace DbBackup\Tests;

use DbBackup\Models\BackupRun;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class BackupCommandTest extends TestCase
{
    public function test_it_writes_a_gzipped_backup_and_records_it(): void
    {
        $this->fakeMysqldump();

        $this->artisan('db:backup')->assertSuccessful();

        $run = BackupRun::sole();
        $this->assertSame('success', $run->status);
        $this->assertSame('-- dump', gzdecode(File::get($this->backupDir.'/'.$run->file_name)));
        $this->assertCount(1, File::files($this->backupDir));
    }

    public function test_the_password_is_never_on_the_command_line(): void
    {
        $this->fakeMysqldump();

        $this->artisan('db:backup')->assertSuccessful();

        Process::assertRan(fn (PendingProcess $process) => $process->environment['MYSQL_PWD'] === 'secret'
            && ! str_contains(implode(' ', $process->command), 'secret'));
    }

    public function test_a_failed_dump_is_recorded_and_leaves_no_file(): void
    {
        $this->fakeMysqldump(succeeds: false);

        $this->artisan('db:backup')->assertFailed();

        $run = BackupRun::sole();
        $this->assertSame('failed', $run->status);
        $this->assertSame('Access denied', $run->error);
        $this->assertCount(0, File::files($this->backupDir));
    }

    public function test_it_refuses_other_database_drivers(): void
    {
        $this->artisan('db:backup')
            ->expectsOutputToContain('Backups only support MySQL/MariaDB.')
            ->assertFailed();
    }

    public function test_it_prunes_only_its_own_old_files(): void
    {
        $this->fakeMysqldump();
        File::ensureDirectoryExists($this->backupDir);

        $old = $this->backupDir.'/backup-20000101-000000.sql.gz';
        $other = $this->backupDir.'/notes.txt';

        foreach ([$old, $other] as $file) {
            File::put($file, 'x');
            touch($file, now()->subDays(30)->getTimestamp());
        }

        $this->artisan('db:backup')->assertSuccessful();

        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($other);
    }
}
