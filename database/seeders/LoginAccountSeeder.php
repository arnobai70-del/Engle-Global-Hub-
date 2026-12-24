<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the starter staff logins for local development and tests only:
 * - superadmin@eagleglobalhub.test / superadmin (super-admin)
 * - admin@eagleglobalhub.test / admin (admin)
 *
 * An account is only created when its email is missing, so a password changed
 * later is never reset back to the starter one. These passwords are public in
 * the repository, so nothing is created in any other environment: use
 * php artisan app:create-super-admin there.
 */
class LoginAccountSeeder extends Seeder
{
    /** @var list<array{name: string, email: string, password: string, role: string}> */
    public const ACCOUNTS = [
        ['name' => 'Super Admin', 'email' => 'superadmin@eagleglobalhub.test', 'password' => 'superadmin', 'role' => 'super-admin'],
        ['name' => 'Admin', 'email' => 'admin@eagleglobalhub.test', 'password' => 'admin', 'role' => 'admin'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Starter logins are not created here. Use: php artisan app:create-super-admin');

            return;
        }

        foreach (self::ACCOUNTS as $account) {
            $user = User::query()->firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'email_verified_at' => now(),
                ]
            );

            if (! $user->hasRole($account['role'])) {
                $user->assignRole($account['role']);
            }
        }
    }
}
