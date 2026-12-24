<?php

use App\Models\ApiToken;
use App\Models\MessageDelivery;
use App\Services\Admin\LaunchChecklist;
use App\Services\Consultancy\BookingSlots;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Office time: a quotation is valid until the end of its last day in Dhaka.
Schedule::command('app:expire-quotations')->dailyAt('00:10')->timezone(BookingSlots::OFFICE_TIMEZONE)->withoutOverlapping();

// Daytime in Dhaka. Sends nothing until an administrator switches the event on.
Schedule::command('app:send-due-reminders')->dailyAt('10:30')->timezone(BookingSlots::OFFICE_TIMEZONE)->withoutOverlapping();

Schedule::command('app:recheck-online-payments')->everyFiveMinutes()->withoutOverlapping(30);

// Daily encrypted backup and the check that a recent one exists (docs/BACKUP_RESTORE.md).
Schedule::command('app:backup')->dailyAt('02:30')->timezone(BookingSlots::OFFICE_TIMEZONE)
    ->when(fn (): bool => (bool) config('backup.enabled'))->withoutOverlapping(180)->runInBackground();
Schedule::command('backup:monitor')->dailyAt('09:00')->timezone(BookingSlots::OFFICE_TIMEZONE)
    ->when(fn (): bool => (bool) config('backup.enabled'))->withoutOverlapping();

/*
 * Housekeeping. Requires the server cron entry:
 * * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
 */
Schedule::call(fn () => ApiToken::query()->where('expires_at', '<', now())->delete())
    ->daily()->name('purge-expired-api-tokens')->withoutOverlapping();

Schedule::call(fn () => MessageDelivery::query()->where('created_at', '<', now()->subDays((int) config('messaging.keep_log_days')))->delete())
    ->daily()->name('purge-old-message-log')->withoutOverlapping();

Schedule::command('queue:prune-failed --hours=720')->weekly();

Schedule::command('auth:clear-resets')->daily();

// Heartbeat for Admin › Website launch checklist, which warns when the scheduler stops running.
Schedule::call(fn () => Cache::forever(LaunchChecklist::SCHEDULER_HEARTBEAT, now()->getTimestamp()))
    ->everyMinute()->name('scheduler-heartbeat');
