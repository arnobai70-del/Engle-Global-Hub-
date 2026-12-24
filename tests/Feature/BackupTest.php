<?php

namespace Tests\Feature;

use App\Jobs\RunBackup;
use App\Models\BackupRun;
use App\Models\User;
use App\Notifications\Backup\BackupHasFailedNotification;
use App\Notifications\Backup\BackupNotifiable;
use App\Notifications\Backup\UnhealthyBackupWasFoundNotification;
use App\Services\Backup\BackupCenter;
use App\Services\Integrations\IntegrationRegistry;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;
use Spatie\DbDumper\Databases\Sqlite;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'only-for-this-test-1234567890';

    private string $folder;

    /** The backup commands read their settings while the application starts. */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();
        $folder = realpath(storage_path('framework')).DIRECTORY_SEPARATOR.'testing'.DIRECTORY_SEPARATOR.'backup-source';
        config([
            'backup.backup.password' => self::PASSWORD,
            'backup.backup.source.files.include' => [$folder.DIRECTORY_SEPARATOR.'private'],
            'backup.backup.source.files.relative_path' => $folder,
            'backup.backup.source.databases' => ['sqlite'],
            'backup.backup.destination.disks' => ['backup_local'],
            // New folders each time: Windows may still be deleting the last ones.
            'filesystems.disks.backup_local.root' => storage_path('framework/testing/backup-temp/disk-'.uniqid()),
            'backup.backup.temporary_directory' => storage_path('framework/testing/backup-temp/'.uniqid()),
            'backup.monitor_backups.0.disks' => ['backup_local'],
            'backup.offsite' => false,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
        $this->folder = realpath(storage_path('framework')).DIRECTORY_SEPARATOR.'testing'.DIRECTORY_SEPARATOR.'backup-source';
        File::ensureDirectoryExists($this->folder.'/private/student-documents');
        File::put($this->folder.'/private/student-documents/passport.txt', 'private passport text');
        $this->dumpWith(fn (string $file) => File::put($file, 'create table users (id int);'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        File::deleteDirectory(storage_path('framework/testing/backup-temp'));
        parent::tearDown();
    }

    /** @param callable(string): mixed $write The real sqlite3 program is not needed for the tests. */
    private function dumpWith(callable $write): void
    {
        FakeSqliteDumper::$write = $write;
        DbDumperFactory::extend('sqlite', fn (): Sqlite => new FakeSqliteDumper);
    }

    private function user(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    public function test_a_backup_holds_the_database_and_private_files_and_every_file_is_encrypted(): void
    {
        $this->artisan('app:backup')->assertSuccessful();

        $run = BackupRun::query()->sole();
        $this->assertSame(BackupRun::SUCCEEDED, $run->status);
        $this->assertGreaterThan(0, $run->size_bytes);

        $zip = new ZipArchive;
        $zip->open(Storage::disk('backup_local')->path('eagle-global-hub/'.$run->filename));
        $names = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            $names[] = str_replace('\\', '/', $entry['name']);
            if (! str_ends_with($entry['name'], '/')) {
                $this->assertSame(ZipArchive::EM_AES_256, $entry['encryption_method'], $entry['name']);
            }
        }
        $this->assertContains('private/student-documents/passport.txt', $names);
        $this->assertContains('backup-info.json', $names);
        $this->assertNotEmpty(preg_grep('#^db-dumps/.+\.sql$#', $names));
        $this->assertFalse(@$zip->getFromIndex(0));
        $zip->setPassword(self::PASSWORD);
        $this->assertArrayHasKey('users', json_decode((string) $zip->getFromName('backup-info.json'), true)['rows']);
        $zip->close();
        $this->assertSame([], File::glob(storage_path('framework/testing/backup-temp/*/temp/db-dumps/*')), 'The plain database dump must be deleted.');
        Notification::assertNothingSent();
    }

    public function test_no_archive_is_made_without_a_long_password_even_with_the_package_command(): void
    {
        config(['backup.backup.password' => 'short']);

        $this->artisan('app:backup')->assertFailed();
        $this->artisan('backup:run')->assertFailed();

        $this->assertSame([], Storage::disk('backup_local')->allFiles());
        $this->assertStringContainsString('BACKUP_ARCHIVE_PASSWORD', (string) BackupRun::query()->sole()->error);
    }

    public function test_a_failed_backup_is_recorded_and_mailed_without_secrets(): void
    {
        $admin = $this->user('super-admin');
        $this->dumpWith(fn () => throw new RuntimeException('Access denied using '.self::PASSWORD));

        $this->artisan('app:backup')->assertFailed();

        $run = BackupRun::query()->sole();
        $this->assertSame(BackupRun::FAILED, $run->status);
        $this->assertSame('Access denied using ***', $run->error);
        Notification::assertSentTo(new BackupNotifiable, BackupHasFailedNotification::class, function (BackupHasFailedNotification $notification) use ($admin): bool {
            $mail = $notification->toMail()->render()->toHtml();

            return (new BackupNotifiable)->routeNotificationForMail() === [$admin->email]
                && str_contains($mail, 'Access denied') && ! str_contains($mail, self::PASSWORD) && ! str_contains($mail, base_path());
        });
    }

    public function test_an_old_or_missing_backup_raises_an_alert(): void
    {
        $this->artisan('backup:monitor')->assertFailed();
        Notification::assertSentTimes(UnhealthyBackupWasFoundNotification::class, 1);

        $this->artisan('app:backup')->assertSuccessful();
        $this->app->forgetScopedInstances();
        $this->artisan('backup:monitor')->assertSuccessful();

        $this->travel(2)->days();
        $this->artisan('backup:monitor')->assertFailed();
        Notification::assertSentTimes(UnhealthyBackupWasFoundNotification::class, 2);
    }

    public function test_retention_keeps_daily_weekly_and_monthly_copies(): void
    {
        $this->travelTo('2026-12-25 03:00:00');
        for ($day = 0; $day < 600; $day++) {
            Storage::disk('backup_local')->put('eagle-global-hub/'.now()->subDays($day)->format('Y-m-d-H-i-s').'.zip', 'x');
        }

        $this->artisan('backup:clean')->assertSuccessful();

        $dates = collect(Storage::disk('backup_local')->files('eagle-global-hub'))->map(fn (string $file): string => substr(basename($file), 0, 10))->sortDesc()->values();
        for ($day = 0; $day < 14; $day++) {
            $this->assertContains(now()->subDays($day)->toDateString(), $dates->all());
        }
        $this->assertGreaterThanOrEqual(14 + 8 + 12, $dates->count());
        $this->assertLessThanOrEqual(14 + 9 + 13 + 1, $dates->count());
        $this->assertLessThan('2026-01-01', $dates->last());
        $this->assertGreaterThan('2025-09-01', $dates->last());
    }

    public function test_only_a_super_admin_can_start_a_backup_and_only_one_at_a_time(): void
    {
        Queue::fake();
        $superAdmin = $this->user('super-admin');

        $this->actingAs($this->user('admin'))->get(route('admin.backups.index'))->assertOk()->assertSee('Not configured')->assertDontSee('Back up now');
        $this->post(route('admin.backups.store'))->assertForbidden();
        $this->actingAs($this->user('crm-staff'))->get(route('admin.backups.index'))->assertForbidden();
        $this->actingAs($this->user('customer'))->get(route('admin.backups.index'))->assertForbidden();

        $this->actingAs($superAdmin)->get(route('admin.backups.index'))->assertOk()->assertSee('Back up now');
        $this->post(route('admin.backups.store'))->assertSessionHasNoErrors();
        $this->post(route('admin.backups.store'))->assertSessionHasErrors('backup');

        Queue::assertPushed(RunBackup::class, 1);
        $this->assertDatabaseHas('activity_logs', ['action' => 'backup.requested', 'user_id' => $superAdmin->id]);
    }

    public function test_the_queued_backup_updates_the_history(): void
    {
        $this->actingAs($this->user('super-admin'))->post(route('admin.backups.store'))->assertSessionHasNoErrors();

        $this->assertSame(BackupRun::SUCCEEDED, BackupRun::query()->sole()->status);
        $this->get(route('admin.backups.index'))->assertSee('Succeeded')->assertSee('only on this server');
    }

    public function test_an_interrupted_run_does_not_block_the_next_one(): void
    {
        $old = BackupRun::query()->create(['status' => BackupRun::RUNNING, 'started_at' => now()->subHours(3)]);

        $this->artisan('app:backup')->assertSuccessful();

        $this->assertSame(BackupRun::FAILED, $old->refresh()->status);
    }

    public function test_the_restore_test_refuses_to_run_without_a_separate_database(): void
    {
        config(['database.connections.backup_restore.database' => null]);

        $this->artisan('app:backup-restore-test')->expectsOutputToContain('BACKUP_RESTORE_DB_DATABASE')->assertFailed();
    }

    public function test_integrations_show_what_is_missing(): void
    {
        config(['backup.enabled' => false]);
        $item = collect(app(IntegrationRegistry::class)->all())->firstWhere('key', 'backup');

        $this->assertSame(IntegrationRegistry::STATUS_NOT_CONFIGURED, $item['status']);
        $this->assertContains('BACKUP_S3_BUCKET', $item['missing']);
        $this->assertSame(['BACKUP_S3_BUCKET', 'BACKUP_S3_KEY', 'BACKUP_S3_SECRET', 'BACKUP_ENABLED'], app(BackupCenter::class)->missing());
    }

    public function test_every_backup_page_text_has_bengali(): void
    {
        $bengali = json_decode((string) file_get_contents(lang_path('bn.json')), true);
        $sources = file_get_contents(resource_path('views/admin/backups/index.blade.php')).file_get_contents(app_path('Http/Controllers/Admin/BackupController.php')).file_get_contents(app_path('Services/Backup/BackupCenter.php'));
        preg_match_all("/__\('([^']+)'\)/", $sources, $matches);

        $this->assertSame([], array_values(array_diff([...$matches[1], ...array_values(BackupRun::STATUSES)], array_keys($bengali))));
    }
}

class FakeSqliteDumper extends Sqlite
{
    /** @var callable(string): mixed */
    public static $write;

    public function dumpToFile(string $dumpFile): void
    {
        File::ensureDirectoryExists(dirname($dumpFile));
        (self::$write)($dumpFile);
    }
}
