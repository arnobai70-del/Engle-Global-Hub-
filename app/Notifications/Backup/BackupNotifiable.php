<?php

namespace App\Notifications\Backup;

use App\Models\User;
use Spatie\Backup\Notifications\Notifiable;

/** Backup alerts go to BACKUP_ALERT_EMAIL, or to every super admin when it is empty. */
class BackupNotifiable extends Notifiable
{
    /** @return list<string> */
    public function routeNotificationForMail(): array
    {
        $configured = array_values((array) config('backup.notifications.mail.to'));

        return $configured !== [] ? $configured : User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super-admin'))->pluck('email')->all();
    }
}
