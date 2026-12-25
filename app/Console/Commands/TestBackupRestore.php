<?php

namespace App\Console\Commands;

use App\Services\Backup\RestoreTest;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('app:backup-restore-test {--file= : A local archive; the newest backup when empty} {--keep : Keep the restored tables for a closer look}')]
#[Description('Restore a backup into a separate empty database and compare it. The live site is not touched')]
final class TestBackupRestore extends Command
{
    public function handle(RestoreTest $restore): int
    {
        $started = microtime(true);

        try {
            $result = $restore->run($this->option('file') ?: null, (bool) $this->option('keep'));
        } catch (Throwable $exception) {
            $this->error('Restore test failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $summary = "{$result['files']} files readable, {$result['tables']} tables and {$result['rows']} rows restored in ".round(microtime(true) - $started).' s.';
        $this->info("Restore test passed for {$result['filename']}: {$summary}");
        foreach ($result['differences'] as $difference) {
            $this->warn('Row count changed while the backup ran: '.$difference);
        }
        $this->line($this->option('keep') ? 'The restored tables were kept. They contain personal data: delete them when you are done.' : 'The restored tables were deleted again.');
        $restore->record($result['filename'], true, $summary);

        return self::SUCCESS;
    }
}
