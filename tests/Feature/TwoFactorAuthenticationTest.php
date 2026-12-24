<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function user(string $role, bool $twoFactor): User
    {
        $factory = $twoFactor ? User::factory() : User::factory()->withoutTwoFactor();
        $user = $factory->create();
        $user->assignRole($role);

        return $user;
    }

    private function codeFor(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
    }

    public function test_staff_who_handle_money_or_users_reach_only_the_setup_page_until_2fa_is_on(): void
    {
        foreach (['super-admin', 'admin', 'admission-consultant'] as $role) {
            $user = $this->user($role, twoFactor: false);
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
            $this->assertAuthenticatedAs($user);

            $this->get(route('dashboard'))->assertRedirect(route('two-factor.setup'));
            $this->get(route('admin.payments.index'))->assertRedirect(route('two-factor.setup'));
            $this->get(route('home'))->assertRedirect(route('two-factor.setup'));
            $this->getJson(route('admin.payments.index'))->assertForbidden();
            $this->get(route('two-factor.setup'))->assertRedirect(route('password.confirm'));
            $this->get(route('password.confirm'))->assertOk();
            $this->withSession(['auth.password_confirmed_at' => time()])->get(route('two-factor.setup'))->assertOk()->assertSee('required before you can continue');
            $this->post(route('logout'))->assertRedirect();
            $this->flushSession();
        }
    }

    public function test_customers_and_other_staff_are_not_forced(): void
    {
        foreach (['customer', 'content-editor', 'seo-manager'] as $role) {
            $this->actingAs($this->user($role, twoFactor: false))->get(route('dashboard'))->assertOk();
        }
    }

    public function test_a_custom_role_with_a_money_permission_is_forced(): void
    {
        $user = $this->user('content-editor', twoFactor: false);
        $this->assertFalse($user->requiresTwoFactor());
        $user->givePermissionTo('payments.verify');

        $this->assertTrue($user->fresh()->mustSetUpTwoFactor());
    }

    public function test_setup_shows_a_qr_code_and_recovery_codes_once_and_stores_the_secret_encrypted(): void
    {
        $user = $this->user('admin', twoFactor: false);
        [$token] = ApiToken::issue($user, 'old phone');
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post(route('two-factor.enable'))->assertRedirect();
        $user->refresh();
        $secret = decrypt($user->two_factor_secret);
        $this->assertNotSame($secret, $user->getRawOriginal('two_factor_secret'));
        $this->get(route('two-factor.setup'))->assertOk()->assertSee('<svg', false)->assertSee($secret);
        // Not confirmed yet, so nothing else opens.
        $this->get(route('dashboard'))->assertRedirect(route('two-factor.setup'));

        $this->from(route('two-factor.setup'))->post(route('two-factor.confirm'), ['code' => '000000'])->assertRedirect(route('two-factor.setup'));
        $this->get(route('two-factor.setup'))->assertSee('code was invalid');

        $this->from(route('two-factor.setup'))->post(route('two-factor.confirm'), ['code' => $this->codeFor($user)])->assertRedirect(route('two-factor.setup'));
        $code = $user->fresh()->recoveryCodes()[0];
        $this->get(route('two-factor.setup'))->assertOk()->assertSee($code);
        $this->get(route('two-factor.setup'))->assertOk()->assertDontSee($code);
        $this->get(route('dashboard'))->assertOk();
        $this->assertModelMissing($token);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.two_factor_enabled', 'user_id' => $user->id]);
    }

    public function test_sign_in_needs_the_code_or_a_single_use_recovery_code(): void
    {
        $user = $this->user('admin', twoFactor: true);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->get(route('two-factor.login'))->assertOk()->assertSee('Recovery code');
        $this->post(route('two-factor.login.store'), ['code' => '123456']);
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.login.store'), ['code' => $this->codeFor($user)]);
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains('recovery-code-1', $user->fresh()->recoveryCodes());
    }

    public function test_api_tokens_cannot_be_used_to_get_around_2fa(): void
    {
        $credentials = fn (User $user, array $extra = []): array => ['email' => $user->email, 'password' => 'password', 'device_name' => 'Phone', ...$extra];
        $notSetUp = $this->user('admin', twoFactor: false);
        $this->postJson('/api/v1/auth/tokens', $credentials($notSetUp))->assertUnprocessable();
        // A token issued before this rule existed stops working too.
        [, $plain] = ApiToken::issue($notSetUp, 'old');
        $this->withToken($plain)->getJson('/api/v1/me')->assertUnauthorized();

        $protected = $this->user('admin', twoFactor: true);
        $this->postJson('/api/v1/auth/tokens', $credentials($protected))->assertUnprocessable()->assertJsonValidationErrors('two_factor_code');
        $this->postJson('/api/v1/auth/tokens', $credentials($protected, ['two_factor_code' => '000000']))->assertUnprocessable();
        $code = $this->codeFor($protected);
        $this->assertTrue(app()->bound(TwoFactorAuthenticationProvider::class));
        $this->postJson('/api/v1/auth/tokens', $credentials($protected, ['two_factor_code' => $code]))->assertCreated();

        $customer = $this->user('customer', twoFactor: false);
        $this->postJson('/api/v1/auth/tokens', $credentials($customer))->assertCreated();
    }

    public function test_only_a_super_admin_can_reset_another_persons_2fa(): void
    {
        $target = $this->user('admin', twoFactor: true);
        ApiToken::issue($target, 'phone');
        $superAdmin = $this->user('super-admin', twoFactor: true);

        $this->actingAs($this->user('admin', twoFactor: true))->delete(route('admin.users.two-factor.reset', $target))->assertForbidden();
        $this->actingAs($superAdmin)->delete(route('admin.users.two-factor.reset', $superAdmin))->assertStatus(422);
        $this->assertTrue($target->fresh()->hasEnabledTwoFactorAuthentication());

        $this->actingAs($superAdmin)->get(route('admin.users.show', $target))->assertOk()->assertSee('Reset two-factor authentication');
        $this->actingAs($superAdmin)->delete(route('admin.users.two-factor.reset', $target))->assertRedirect();
        $this->assertNull($target->fresh()->two_factor_secret);
        $this->assertSame(0, ApiToken::query()->where('user_id', $target->id)->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.two_factor_reset', 'user_id' => $superAdmin->id, 'subject_id' => $target->id]);
    }

    public function test_server_command_resets_2fa_in_an_emergency(): void
    {
        $user = $this->user('super-admin', twoFactor: true);

        $this->artisan('app:reset-two-factor', ['email' => 'nobody@example.com'])->assertFailed();
        $this->artisan('app:reset-two-factor', ['email' => $user->email])->assertSuccessful();

        $this->assertNull($user->fresh()->two_factor_confirmed_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.two_factor_reset', 'user_id' => null]);
    }

    public function test_setup_page_is_available_in_bengali(): void
    {
        $this->actingAs($this->user('admin', twoFactor: false))->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('two-factor.setup', ['lang' => 'bn']))->assertOk()->assertSee('এখনই চালু করুন');
    }
}
