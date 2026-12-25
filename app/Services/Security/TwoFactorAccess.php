<?php

namespace App\Services\Security;

use App\Models\ApiToken;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

/**
 * Resets a person's two-factor authentication after a lost phone. Every open
 * session and API token of that person ends, because the reset lowers the
 * account to password-only until 2FA is set up again.
 */
class TwoFactorAccess
{
    public function __construct(
        private DisableTwoFactorAuthentication $disable,
        private ActivityRecorder $activity,
    ) {}

    public function reset(User $target, ?User $actor): void
    {
        DB::transaction(function () use ($target, $actor): void {
            ($this->disable)($target);
            $target->forceFill(['remember_token' => Str::random(60)])->save();
            ApiToken::query()->where('user_id', $target->getKey())->delete();

            if (config('session.driver') === 'database' && Schema::hasTable((string) config('session.table', 'sessions'))) {
                DB::table((string) config('session.table', 'sessions'))->where('user_id', $target->getKey())->delete();
            }

            $this->activity->record($actor, 'user.two_factor_reset', $target, [
                'email' => $target->email,
                'source' => $actor === null ? 'server command' : 'admin panel',
            ]);
        });
    }
}
