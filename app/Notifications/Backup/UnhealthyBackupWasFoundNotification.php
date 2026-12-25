<?php

namespace App\Notifications\Backup;

use Illuminate\Notifications\Messages\MailMessage;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification as BaseNotification;

/** Short alert without a stack trace, server paths or file names. */
class UnhealthyBackupWasFoundNotification extends BaseNotification
{
    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject('Backup is too old or missing: '.config('app.name'))
            ->line('The backup storage has no backup from the last 24 hours, or it cannot be reached.')
            ->line('Check the server cron, the storage account and the last run in Admin.')
            ->action('Open Backups', route('admin.backups.index'));
    }
}
