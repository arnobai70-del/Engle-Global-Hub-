<?php

use App\Notifications\Backup\BackupHasFailedNotification;
use App\Notifications\Backup\BackupNotifiable;
use App\Notifications\Backup\CleanupHasFailedNotification;
use App\Notifications\Backup\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;

/*
 * Daily encrypted backup. Procedure and restore steps: docs/BACKUP_RESTORE.md.
 * Run it with "php artisan app:backup", which also keeps the history shown in
 * Admin › Backups.
 */

$offsite = env('BACKUP_S3_BUCKET') && env('BACKUP_S3_KEY') && env('BACKUP_S3_SECRET');

// The off-server copy comes first, so a failure there is never hidden by a local success.
$disks = $offsite ? array_merge(['backup_offsite'], env('BACKUP_KEEP_LOCAL_COPY', false) ? ['backup_local'] : []) : ['backup_local'];

return [

    // The daily schedule. "Back up now" and "app:backup" work without it.
    'enabled' => (bool) env('BACKUP_ENABLED', false),

    'offsite' => (bool) $offsite,

    'backup' => [
        // Folder name inside the backup storage.
        'name' => 'eagle-global-hub',

        'source' => [
            'files' => [
                'include' => [
                    // Student documents, payment receipts, refund proofs, legal documents, PDFs.
                    storage_path('app').DIRECTORY_SEPARATOR.'private',
                    // Uploaded public media.
                    storage_path('app').DIRECTORY_SEPARATOR.'public',
                ],
                'exclude' => [],
                'follow_links' => false,
                'ignore_unreadable_directories' => false,
                // Names in the archive start at "private/" and "public/".
                'relative_path' => storage_path('app'),
            ],

            'databases' => [env('DB_CONNECTION', 'mysql')],
        ],

        'database_dump_compressor' => null,
        'database_dump_file_timestamp_format' => null,
        'database_dump_filename_base' => 'database',
        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 6,
            'filename_prefix' => '',
            'disks' => $disks,
            'continue_on_failure' => false,
        ],

        // Holds the unencrypted database dump for the minutes a backup takes, then it is deleted.
        'temporary_directory' => storage_path('app/backup-temp'),

        // At least 20 characters. App\Services\Backup\BackupContents refuses to make an archive without it.
        'password' => env('BACKUP_ARCHIVE_PASSWORD'),
        'encryption' => 'aes256',

        'verify_backup' => true,
        'tries' => 1,
        'retry_delay' => 0,
    ],

    'notifications' => [
        // Only problems are mailed.
        'notifications' => [
            BackupHasFailedNotification::class => ['mail'],
            UnhealthyBackupWasFoundNotification::class => ['mail'],
            CleanupHasFailedNotification::class => ['mail'],
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],

        'notifiable' => BackupNotifiable::class,

        'mail' => [
            // Empty: every super admin receives the alert.
            'to' => array_values(array_filter(array_map('trim', explode(',', (string) env('BACKUP_ALERT_EMAIL', ''))))),
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS') ?: 'hello@example.com',
                'name' => env('MAIL_FROM_NAME') ?: 'Eagle Global Hub',
            ],
        ],

        'slack' => ['webhook_url' => '', 'channel' => null, 'username' => null, 'icon' => null],
        'discord' => ['webhook_url' => '', 'username' => '', 'avatar_url' => ''],
        'webhook' => ['url' => ''],
    ],

    'log_channel' => null,

    'monitor_backups' => [
        [
            'name' => 'eagle-global-hub',
            'disks' => $disks,
            'health_checks' => [MaximumAgeInDays::class => 1],
        ],
    ],

    'cleanup' => [
        'strategy' => DefaultStrategy::class,

        // 14 daily, 8 weekly and 12 monthly copies. The newest copy is never deleted.
        'default_strategy' => [
            'keep_all_backups_for_days' => 1,
            'keep_daily_backups_for_days' => max(0, (int) env('BACKUP_KEEP_DAILY', 14) - 1),
            'keep_weekly_backups_for_weeks' => (int) env('BACKUP_KEEP_WEEKLY', 8),
            'keep_monthly_backups_for_months' => (int) env('BACKUP_KEEP_MONTHLY', 12),
            'keep_yearly_backups_for_years' => 0,
            'delete_oldest_backups_when_using_more_megabytes_than' => null,
        ],

        'tries' => 1,
        'retry_delay' => 0,
    ],
];
