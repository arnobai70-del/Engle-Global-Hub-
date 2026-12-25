<?php

namespace App\Console\Commands;

use App\Models\BackupRun;
use App\Services\Backup\BackupCenter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Number;

#[Signature('app:backup')]
#[Description('Make one encrypted backup of the database and files, then apply the retention')]
final class RunBackupNow extends Command
{
    public function handle(BackupCenter $backups): int
    {
        $run = $backups->run();
        if ($run->status !== BackupRun::SUCCEEDED) {
            $this->error('Backup failed: '.$run->error);

            return self::FAILURE;
        }
        $this->info("Backup {$run->filename} saved on {$run->disk} (".Number::fileSize((int) $run->size_bytes, 1).').');
        if (! $backups->isOffsite()) {
            $this->warn('This copy is on the same server. Set the BACKUP_S3_* values for a copy outside the server.');
        }

        return self::SUCCESS;
    }
}
