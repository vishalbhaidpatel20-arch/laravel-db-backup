<?php

namespace DbBackup\Tests;

use DbBackup\Jobs\RunBackup;
use DbBackup\Models\BackupRun;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;

class DashboardTest extends TestCase
{
    public function test_the_dashboard_is_closed_outside_local(): void
    {
        $this->get('/db-backup')->assertForbidden();
    }

    public function test_an_allowed_visitor_sees_the_dashboard(): void
    {
        $this->allow();

        $this->get('/db-backup')->assertOk();
    }

    public function test_back_up_now_queues_one_backup_at_a_time(): void
    {
        $this->allow();
        Queue::fake();

        $this->post('/db-backup')->assertSessionHas('db-backup.status');
        $this->post('/db-backup')->assertSessionHas('db-backup.error');

        Queue::assertPushed(RunBackup::class, 1);
        $this->assertSame(1, BackupRun::count());
    }

    public function test_a_file_name_outside_the_backup_pattern_is_not_downloadable(): void
    {
        $this->allow();
        $run = BackupRun::create(['status' => 'success', 'file_name' => '../.env', 'triggered_by' => 'test']);

        $this->get("/db-backup/{$run->id}/download")->assertNotFound();
    }

    private function allow(): void
    {
        Gate::define('viewDbBackup', fn ($user = null) => true);
    }
}
