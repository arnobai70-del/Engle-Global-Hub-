<?php

namespace Tests\Feature;

use App\Models\BillingDocument;
use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Services\Billing\RefundLimit;
use App\Services\SettingService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class]);
    }

    private function user(string $role): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }

    private function refund(string $amount, User $requester, string $currency = 'BDT', ?PaymentRecord $payment = null): PaymentRefund
    {
        $invoice = BillingDocument::factory()->create();
        $payment ??= PaymentRecord::query()->create([
            'reference' => 'P-'.fake()->unique()->numerify('######'), 'payable_type' => $invoice->getMorphClass(), 'payable_id' => $invoice->id, 'invoice_id' => $invoice->id,
            'amount' => '900000', 'currency' => $currency, 'method' => 'cash', 'paid_on' => now(), 'purpose' => 'Invoice',
        ]);

        return PaymentRefund::query()->create([
            'reference' => 'RF-'.fake()->unique()->numerify('######'), 'payment_record_id' => $payment->id, 'amount' => $amount, 'currency' => $currency,
            'reason' => 'Visa refused', 'method' => 'cash', 'status' => PaymentRefund::REQUESTED, 'requested_by_user_id' => $requester->id,
        ]);
    }

    public function test_finance_sees_all_money_pages_and_nothing_else(): void
    {
        $finance = $this->user('finance');
        $this->assertTrue($finance->isBackOffice());
        $this->assertTrue($finance->requiresTwoFactor());
        $invoice = BillingDocument::factory()->create();
        $refund = $this->refund('10', $this->user('admin'));

        $this->actingAs($finance);
        foreach ([route('dashboard'), route('admin.billing.index', 'invoices'), route('admin.billing.show', $invoice), route('admin.dues.index'), route('admin.payments.index'), route('admin.payments.show', $refund->payment), route('admin.online-payments.index'), route('admin.refunds.show', $refund)] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['admin.users.index', 'admin.student-applications.index', 'admin.service-enquiries.index', 'admin.content.index', 'admin.settings.manage', 'admin.bookings.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_finance_cannot_verify_a_payment_they_recorded_or_approve_a_refund_they_asked_for(): void
    {
        $finance = $this->user('finance');
        $invoice = BillingDocument::factory()->total('1000.00')->create();
        $this->actingAs($finance)->post(route('admin.payments.store'), ['payable_type' => 'invoice', 'payable_id' => $invoice->id, 'amount' => '100', 'currency' => 'BDT', 'method' => 'cash', 'paid_on' => now()->toDateString(), 'purpose' => 'Invoice'])->assertSessionHasNoErrors();
        $payment = PaymentRecord::query()->sole();
        $this->patch(route('admin.payments.verify', $payment), ['status' => 'verified'])->assertSessionHasErrors('status');
        $this->actingAs($this->user('finance'))->patch(route('admin.payments.verify', $payment), ['status' => 'verified'])->assertSessionHasNoErrors();

        $refund = $this->refund('10', $finance);
        $this->actingAs($finance)->patch(route('admin.refunds.review', $refund), ['decision' => 'approve'])->assertSessionHasErrors('status');
        $this->assertSame(PaymentRefund::REQUESTED, $refund->fresh()->status);
    }

    public function test_only_a_super_admin_approves_a_refund_above_the_limit(): void
    {
        $asker = $this->user('finance');
        $limit = $this->refund('50000', $asker);
        $large = $this->refund('50000.01', $asker);

        foreach (['finance', 'admin'] as $role) {
            $this->actingAs($this->user($role))->get(route('admin.refunds.show', $large))->assertOk()->assertSee('Only a super admin can approve')->assertDontSee('value="approve"', false);
            $this->patch(route('admin.refunds.review', $large), ['decision' => 'approve'])->assertSessionHasErrors('status');
        }
        $this->patch(route('admin.refunds.review', $limit), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->actingAs($this->user('super-admin'))->patch(route('admin.refunds.review', $large), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentRefund::APPROVED, $large->fresh()->status);
    }

    public function test_a_large_refund_cannot_be_split_and_other_currencies_need_a_super_admin(): void
    {
        $asker = $this->user('finance');
        $first = $this->refund('30000', $asker);
        $second = $this->refund('30000', $asker, payment: $first->payment);
        $dollars = $this->refund('5', $asker, 'USD');

        $this->actingAs($this->user('admin'));
        foreach ([$first, $second, $dollars] as $refund) {
            $this->patch(route('admin.refunds.review', $refund), ['decision' => 'approve'])->assertSessionHasErrors('status');
        }
        // Anybody with the permission may still reject, which frees the rest.
        $this->patch(route('admin.refunds.review', $second), ['decision' => 'reject', 'review_note' => 'Asked twice'])->assertSessionHasNoErrors();
        $this->patch(route('admin.refunds.review', $first), ['decision' => 'approve'])->assertSessionHasNoErrors();
    }

    public function test_only_a_super_admin_changes_the_limit_and_a_broken_value_is_strict(): void
    {
        $url = route('admin.settings.update', [RefundLimit::GROUP, RefundLimit::KEY]);
        $admin = $this->user('admin');
        $admin->givePermissionTo('settings.manage');
        $this->actingAs($admin)->patchJson($url, ['value' => 1, 'type' => 'integer', 'is_public' => false])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->actingAs($this->user('super-admin'));
        $this->patchJson($url, ['value' => -5, 'type' => 'integer', 'is_public' => false])->assertUnprocessable();
        $this->patchJson($url, ['value' => 1000, 'type' => 'integer', 'is_public' => false])->assertOk();
        $this->assertSame('1000.00', (string) app(RefundLimit::class)->amount());
        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.finance_changed']);
        $this->get(route('admin.refunds.index'))->assertOk()->assertSee('BDT 1,000.00');

        app(SettingService::class)->set(RefundLimit::GROUP, RefundLimit::KEY, 'lots');
        $this->assertSame('0.00', (string) app(RefundLimit::class)->amount());
    }

    public function test_a_person_can_hold_several_roles_but_an_admin_cannot_hand_out_super_admin(): void
    {
        $target = $this->user('crm-staff');
        $data = ['name' => $target->name, 'email' => $target->email, 'role' => 'crm-staff'];
        $this->actingAs($this->user('admin'))->patch(route('admin.users.update', $target), [...$data, 'extra_roles' => ['super-admin']])->assertForbidden();
        $this->patch(route('admin.users.update', $target), [...$data, 'extra_roles' => ['finance', 'crm-staff']])->assertSessionHasNoErrors();

        $this->assertSame(['crm-staff', 'finance'], $target->fresh()->backOfficeRoles());
        $this->get(route('admin.users.edit', $target))->assertOk()->assertSee('extra_roles[]', false);
    }
}
