<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\LaunchChecklist;
use Database\Seeders\LoginAccountSeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_and_admin_can_sign_in_with_the_starter_passwords(): void
    {
        $this->seed([RolePermissionSeeder::class, LoginAccountSeeder::class]);

        $this->assertTrue(User::query()->where('email', 'superadmin@eagleglobalhub.test')->sole()->hasRole('super-admin'));
        $this->assertTrue(User::query()->where('email', 'admin@eagleglobalhub.test')->sole()->hasRole('admin'));

        $this->post('/login', ['email' => 'superadmin@eagleglobalhub.test', 'password' => 'superadmin']);
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@eagleglobalhub.test', 'password' => 'admin']);
        $this->assertAuthenticated();
    }

    public function test_reseeding_keeps_a_changed_password_and_adds_no_duplicates(): void
    {
        $this->seed([RolePermissionSeeder::class, LoginAccountSeeder::class]);
        User::query()->where('email', 'admin@eagleglobalhub.test')->update(['password' => Hash::make('changed-password')]);

        $this->seed(LoginAccountSeeder::class);

        $admins = User::query()->whereIn('email', ['superadmin@eagleglobalhub.test', 'admin@eagleglobalhub.test'])->get();
        $this->assertCount(2, $admins);
        $this->assertTrue(Hash::check('changed-password', $admins->firstWhere('email', 'admin@eagleglobalhub.test')->password));
    }

    public function test_starter_accounts_are_never_created_outside_local_and_testing(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->app->detectEnvironment(fn (): string => 'production');

        (new LoginAccountSeeder)->run();
        (new ProductionSeeder)->setContainer($this->app)->run();

        $this->assertSame(0, User::query()->count());
    }

    public function test_the_full_seeder_adds_no_account_on_a_live_server(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, User::query()->count());
    }

    public function test_launch_checklist_warns_while_a_starter_password_is_still_in_use(): void
    {
        $this->seed([RolePermissionSeeder::class, LoginAccountSeeder::class]);
        $row = fn (): array => collect(app(LaunchChecklist::class)->sections())->firstWhere('key', 'system')['items'];

        $starter = collect($row())->firstWhere('label', 'Starter accounts');
        $this->assertSame(LaunchChecklist::RED, $starter['status']);
        $this->assertStringContainsString('superadmin@eagleglobalhub.test', $starter['detail']);
        $this->assertSame(LaunchChecklist::AMBER, collect($row())->firstWhere('label', 'Two-factor authentication')['status']);

        User::query()->update(['password' => Hash::make('a-long-private-password')]);
        $this->assertSame(LaunchChecklist::GREEN, collect($row())->firstWhere('label', 'Starter accounts')['status']);
    }

    public function test_first_super_admin_is_created_from_the_server_with_a_typed_password(): void
    {
        $this->artisan('app:create-super-admin')->assertFailed();
        $this->seed(RolePermissionSeeder::class);

        $ask = fn (string $password) => $this->artisan('app:create-super-admin', ['--name' => 'Owner', '--email' => 'Owner@Example.com'])
            ->expectsQuestion('Password (at least 12 characters, letters and numbers)', $password)
            ->expectsQuestion('Repeat the password', $password);
        $ask('short')->assertFailed();
        $ask('long-enough-2026')->assertSuccessful();

        $owner = User::query()->where('email', 'owner@example.com')->sole();
        $this->assertTrue($owner->hasRole('super-admin'));
        $this->assertTrue(Hash::check('long-enough-2026', $owner->password));
        $this->assertTrue($owner->mustSetUpTwoFactor());

        $this->artisan('app:create-super-admin')->expectsConfirmation('A super admin already exists. Create another one?', 'no')->assertFailed();
    }
}
