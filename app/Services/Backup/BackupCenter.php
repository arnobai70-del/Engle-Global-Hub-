<?php

namespace App\Services\Backup;

use App\Jobs\RunBackup;
use App\Models\BackupRun;
use App\Models\User;
use App\Services\ActivityRecorder;
use Exception;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Backup\Config\Config;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Tasks\Backup\BackupJob;
use Spatie\Backup\Tasks\Backup\BackupJobFactory;
use Throwable;

/**
 * The only entry point for making a backup: the daily schedule, "app:backup" and
 * the admin button all come here. The archive is made by spatie/laravel-backup.
 */
class BackupCenter
{
    /** A run that has not finished after this long was interrupted. */
    private const STALE_HOURS = 2;

    public function __construct(private ActivityRecorder $activity) {}

    public function isOffsite(): bool
    {
        return (bool) config('backup.offsite');
    }

    /** @return list<string> Names of the .env values that are still missing. */
    public function missing(): array
    {
        return array_values(array_filter([
            BackupContents::hasPassword() ? null : 'BACKUP_ARCHIVE_PASSWORD',
            ...($this->isOffsite() ? [] : ['BACKUP_S3_BUCKET', 'BACKUP_S3_KEY', 'BACKUP_S3_SECRET']),
            config('backup.enabled') ? null : 'BACKUP_ENABLED',
        ]));
    }

    public function lastSuccess(): ?BackupRun
    {
        return BackupRun::query()->where('status', BackupRun::SUCCEEDED)->latest('finished_at')->first();
    }

    public function isFresh(?BackupRun $run): bool
    {
        return $run?->finished_at !== null && $run->finished_at->gt(now()->subHours(26));
    }

    public function current(): ?BackupRun
    {
        return BackupRun::query()->whereIn('status', [BackupRun::QUEUED, BackupRun::RUNNING])->where('created_at', '>', now()->subHours(self::STALE_HOURS))->latest('id')->first();
    }

    /** "Back up now": queues one backup, unless one is already waiting or running. */
    public function request(User $actor): BackupRun
    {
        if (! BackupContents::hasPassword()) {
            throw ValidationException::withMessages(['backup' => __('Set BACKUP_ARCHIVE_PASSWORD on the server first. A backup is never made without encryption.')]);
        }

        $run = Cache::lock('egh-backup-request', 10)->block(5, function () use ($actor): BackupRun {
            if ($this->current() !== null) {
                throw ValidationException::withMessages(['backup' => __('A backup is already waiting or running.')]);
            }

            return BackupRun::query()->create(['status' => BackupRun::QUEUED, 'requested_by' => $actor->getKey()]);
        });
        $this->activity->record($actor, 'backup.requested', $run);
        RunBackup::dispatch($run);

        return $run;
    }

    public function run(?BackupRun $run = null): BackupRun
    {
        $run ??= BackupRun::query()->create(['status' => BackupRun::QUEUED]);
        BackupRun::query()->where('status', BackupRun::RUNNING)->where('started_at', '<', now()->subHours(self::STALE_HOURS))
            ->update(['status' => BackupRun::FAILED, 'finished_at' => now(), 'error' => 'Interrupted: the process stopped before it finished.']);

        $lock = Cache::lock('egh-backup', self::STALE_HOURS * 3600);
        if (! $lock->get()) {
            $run->update(['status' => BackupRun::FAILED, 'finished_at' => now(), 'error' => 'Another backup is already running.']);

            return $run;
        }

        $made = $this->make($run, $lock);
        if ($made) {
            $this->clean();
        }

        return $run;
    }

    private function make(BackupRun $run, Lock $lock): bool
    {
        $disk = (string) config('backup.backup.destination.disks.0');
        $name = (string) config('backup.backup.name');
        $filename = now()->format(BackupJob::FILENAME_FORMAT);
        $run->update(['status' => BackupRun::RUNNING, 'disk' => $disk, 'filename' => $filename, 'started_at' => now()]);
        // The temporary database dump must not be readable by other server users.
        $umask = umask(0077);

        try {
            set_time_limit(0);
            if (! BackupContents::hasPassword()) {
                throw new RuntimeException('BACKUP_ARCHIVE_PASSWORD must be at least '.BackupContents::PASSWORD_LENGTH.' characters. No archive was made.');
            }
            BackupJobFactory::createFromConfig(app(Config::class))->setFilename($filename)->disableSignals()->run();
            $size = Storage::disk($disk)->size($name.'/'.$filename);
            $run->update(['status' => BackupRun::SUCCEEDED, 'finished_at' => now(), 'size_bytes' => $size, 'error' => null]);

            return true;
        } catch (Throwable $exception) {
            $message = $this->safeMessage($exception);
            $run->update(['status' => BackupRun::FAILED, 'finished_at' => now(), 'error' => $message]);
            $this->alert(new BackupHasFailed(new Exception($message), $disk, $name));

            return false;
        } finally {
            umask($umask);
            $lock->release();
        }
    }

    /** Applies the retention. A problem here is mailed, but the new backup stays valid. */
    private function clean(): void
    {
        try {
            Artisan::call('backup:clean');
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** A mail server problem must not hide the failed run. */
    private function alert(BackupHasFailed $event): void
    {
        try {
            event($event);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function safeMessage(Throwable $exception): string
    {
        $secrets = array_filter([
            config('backup.backup.password'), config('filesystems.disks.backup_offsite.key'), config('filesystems.disks.backup_offsite.secret'),
            config('database.connections.'.config('database.default').'.password'),
        ], fn (mixed $value): bool => is_string($value) && $value !== '');

        // First line only, without the server path a library may add.
        $message = (string) preg_replace('/ in \S+\.php:\d+$/', '', trim((string) strtok($exception->getMessage(), "\n")));

        return Str::limit(str_replace($secrets, '***', $message), 450);
    }
}
