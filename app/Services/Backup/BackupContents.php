<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Backup\Events\BackupManifestWasCreated;

/**
 * Runs just before the archive is made, also for a plain "backup:run". It stops
 * an unencrypted archive and adds the row counts a restore is compared with.
 */
class BackupContents
{
    public const INFO_FILE = 'backup-info.json';

    public const PASSWORD_LENGTH = 20;

    public function handle(BackupManifestWasCreated $event): void
    {
        if (! self::hasPassword()) {
            throw new RuntimeException('BACKUP_ARCHIVE_PASSWORD must be at least '.self::PASSWORD_LENGTH.' characters. No archive was made.');
        }

        $path = dirname($event->manifest->path()).DIRECTORY_SEPARATOR.self::INFO_FILE;
        file_put_contents($path, json_encode(['created_at' => now()->toIso8601String(), 'rows' => self::rowCounts()], JSON_THROW_ON_ERROR));
        $event->manifest->addFiles($path);
    }

    public static function hasPassword(): bool
    {
        return mb_strlen((string) config('backup.backup.password')) >= self::PASSWORD_LENGTH;
    }

    /** @return array<string, int> */
    public static function rowCounts(?string $connection = null): array
    {
        $database = DB::connection($connection);
        $counts = [];
        foreach ($database->getSchemaBuilder()->getTables($database->getDriverName() === 'sqlite' ? null : $database->getDatabaseName()) as $table) {
            $counts[$table['name']] = $database->table($table['name'])->count();
        }
        ksort($counts);

        return $counts;
    }
}
