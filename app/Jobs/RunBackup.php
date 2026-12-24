<?php

namespace App\Jobs;

use App\Models\BackupRun;
use App\Services\Backup\BackupCenter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunBackup implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(public BackupRun $run) {}

    public function handle(BackupCenter $backups): void
    {
        if ($this->run->status === BackupRun::QUEUED) {
            $backups->run($this->run);
        }
    }
}
