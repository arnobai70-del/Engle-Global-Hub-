<?php

namespace App\Notifications\Backup;

use Illuminate\Notifications\Messages\MailMessage;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification as BaseNotification;

/** Short alert without a stack trace, server paths or file names. */
class BackupHasFailedNotification extends BaseNotification
{
    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject('Backup failed: '.config('app.name'))
            ->line('The website backup did not finish. The older backups are unchanged.')
            ->line('Reason: '.$this->event->exception->getMessage())
            ->action('Open Backups', route('admin.backups.index'));
    }
}
