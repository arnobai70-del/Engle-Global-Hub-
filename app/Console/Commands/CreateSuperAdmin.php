<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

#[Signature('app:create-super-admin {--name= : Full name} {--email= : Email address used to sign in}')]
#[Description('Create the first super admin; the password is asked for and never shown')]
final class CreateSuperAdmin extends Command
{
    public function handle(ActivityRecorder $activity): int
    {
        if (! Role::query()->where('name', 'super-admin')->where('guard_name', 'web')->exists()) {
            $this->error('The super-admin role does not exist yet. Run the database seeder for this environment first (see docs/DEPLOYMENT.md).');

            return self::FAILURE;
        }
        if (User::role('super-admin')->exists() && ! $this->confirm('A super admin already exists. Create another one?')) {
            return self::FAILURE;
        }

        $data = [
            'name' => $this->option('name') ?: $this->ask('Full name'),
            'email' => strtolower(trim((string) ($this->option('email') ?: $this->ask('Email address')))),
            // The password is never accepted as an option: it would stay in the shell history.
            'password' => $this->secret('Password (at least 12 characters, letters and numbers)'),
            'password_confirmation' => $this->secret('Repeat the password'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data, $activity): void {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->email_verified_at = now();
            $user->save();
            $user->assignRole('super-admin');
            $activity->record(null, 'user.super_admin_created', $user, ['email' => $user->email, 'source' => 'server command']);
        });

        $this->info('Super admin created. Two-factor authentication is set up at the first sign-in.');

        return self::SUCCESS;
    }
}
