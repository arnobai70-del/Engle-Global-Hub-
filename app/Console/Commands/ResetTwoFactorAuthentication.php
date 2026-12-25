<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Security\TwoFactorAccess;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:reset-two-factor {email : Email address of the account}')]
#[Description('Emergency: remove two-factor authentication from one account and end its sessions')]
final class ResetTwoFactorAuthentication extends Command
{
    public function handle(TwoFactorAccess $twoFactor): int
    {
        $user = User::query()->where('email', strtolower(trim((string) $this->argument('email'))))->first();
        if ($user === null) {
            $this->error('No account has this email address.');

            return self::FAILURE;
        }

        $twoFactor->reset($user, null);
        $this->info('Two-factor authentication was removed for '.$user->email.'. The person must sign in and set it up again.');

        return self::SUCCESS;
    }
}
