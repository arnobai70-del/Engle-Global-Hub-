<?php

namespace App\Notifications\Backup;

use Illuminate\Notifications\Messages\MailMessage;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification as BaseNotification;

/** Short alert without a stack trace, server paths or file names. */
class CleanupHasFailedNotification extends BaseNotification
{
    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject('Old backups could not be deleted: '.config('app.name'))
            ->line('New backups still work, but old copies were not removed, so storage use will grow.')
            ->line('Check that the storage key may delete files.')
            ->action('Open Backups', route('admin.backups.index'));
    }
}
