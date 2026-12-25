<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingsSeeder::class,
            HomepageSettingsSeeder::class,
            HomepageContentSeeder::class,
            CountrySeeder::class,
            CitySeeder::class,
            ServiceDestinationSeeder::class,
            TeamMemberSeeder::class,
            BangladeshDestinationSeeder::class,
            CompanyContentSettingsSeeder::class,
            SeoSettingsSeeder::class,
            SingaporeGuideSeeder::class,
            ContentDraftSeeder::class,
            StarterContentSeeder::class,
            MalaysiaGuidesSeeder::class,
            MenuSeeder::class,
            ExploreBangladeshMenuSeeder::class,
            MenuTidySeeder::class,
            LoginAccountSeeder::class,
        ]);

        // Live servers use ProductionSeeder; nobody may sign in there with a test account.
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make((string) env('LOCAL_TEST_USER_PASSWORD', bin2hex(random_bytes(16)))),
                'email_verified_at' => now(),
            ]
        );

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }
        $user->syncRoles(['customer']);
    }
}
