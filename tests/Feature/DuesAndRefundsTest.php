<?php

namespace Tests\Feature;

use App\Models\BillingDocument;
use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Services\Billing\OfficeDate;
use App\Services\Billing\RefundDesk;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DuesAndRefundsTest extends TestCase
{
    use RefreshDatabase;

    private User $first;

    private User $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('payment_receipts');
        $this->first = $this->user('admin');
        $this->second = $this->user('super-admin');
    }

    private function user(string $role): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }

    /** @return array<string, mixed> */
    private function payment(BillingDocument $invoice, string $amount, array $overrides = []): array
    {
        return ['payable_type' => 'invoice', 'payable_id' => $invoice->id, 'amount' => $amount, 'currency' => 'BDT', 'method' => 'cash', 'paid_on' => now()->toDateString(), 'purpose' => 'Invoice', ...$overrides];
    }

    private function paid(BillingDocument $invoice, string $amount): PaymentRecord
    {
        $this->actingAs($this->first)->post(route('admin.payments.store'), $this->payment($invoice, $amount))->assertSessionHasNoErrors();
        $payment = PaymentRecord::query()->latest('id')->first();
        $this->actingAs($this->second)->patch(route('admin.payments.verify', $payment), ['status' => 'verified'])->assertSessionHasNoErrors();

        return $payment->fresh();
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function balance(BillingDocument $invoice): array
    {
        $balance = $invoice->fresh()->balance();

        return [(string) $balance->paid, (string) $balance->refunded, (string) $balance->due];
    }

    public function test_due_follows_verified_payments_and_paid_refunds_only(): void
    {
        $invoice = BillingDocument::factory()->total('1000.30')->create();

        $this->actingAs($this->first)->get(route('admin.payments.create', ['payable_type' => 'invoice', 'payable_id' => $invoice->id]))->assertOk()->assertSee('1000.30');
        $this->post(route('admin.payments.store'), $this->payment($invoice, '400.10'))->assertSessionHasNoErrors();
        $this->assertSame(['0.00', '0.00', '1000.30'], $this->balance($invoice), 'An unverified payment does not count.');
        $this->post(route('admin.payments.store'), $this->payment($invoice, '600.21'))->assertSessionHasErrors('amount');
        $payment = PaymentRecord::query()->sole();
        $this->actingAs($this->second)->patch(route('admin.payments.verify', $payment), ['status' => 'verified']);
        $this->assertSame(['400.10', '0.00', '600.20'], $this->balance($invoice));
        $this->assertSame($invoice->number, $payment->moneyReceipt->invoice_number);

        $this->paid($invoice, '600.20');
        $this->assertSame(['1000.30', '0.00', '0.00'], $this->balance($invoice));
        $this->actingAs($this->first)->post(route('admin.payments.store'), $this->payment($invoice, '1'))->assertSessionHasErrors('amount');
        $this->get(route('admin.billing.show', $invoice))->assertOk()->assertSee('Paid in full');
    }

    public function test_payment_must_match_an_issued_invoice_and_its_currency(): void
    {
        $draft = BillingDocument::factory()->draft()->create();
        $this->actingAs($this->first)->post(route('admin.payments.store'), $this->payment($draft, '10'))->assertForbidden();
        $cancelled = BillingDocument::factory()->create(['status' => BillingDocument::CANCELLED]);
        $this->post(route('admin.payments.store'), $this->payment($cancelled, '10'))->assertForbidden();
        $dollars = BillingDocument::factory()->create(['currency' => 'USD']);
        $this->post(route('admin.payments.store'), $this->payment($dollars, '10'))->assertSessionHasErrors('currency');
    }

    public function test_refund_needs_a_second_person_and_restores_the_due(): void
    {
        $invoice = BillingDocument::factory()->total('1000.00')->create();
        $payment = $this->paid($invoice, '1000');

        $this->actingAs($this->second)->post(route('admin.payments.refunds.store', $payment), ['amount' => '250.50', 'method' => 'bkash', 'reason' => 'Visa refused'])->assertSessionHasNoErrors();
        $refund = PaymentRefund::query()->sole();
        // A super admin follows the same rule.
        $this->patch(route('admin.refunds.review', $refund), ['decision' => 'approve'])->assertSessionHasErrors('status');
        $this->patch(route('admin.refunds.pay', $refund), ['method' => 'bkash', 'paid_on' => OfficeDate::today(), 'payment_reference' => 'TRX1'])->assertSessionHasErrors('status');

        $this->actingAs($this->first)->get(route('admin.refunds.show', $refund))->assertOk()->assertSee('Visa refused');
        $this->patch(route('admin.refunds.review', $refund), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame(['1000.00', '0.00', '0.00'], $this->balance($invoice), 'An approved refund counts only when it is paid.');
        $this->patch(route('admin.refunds.pay', $refund), ['method' => 'bkash', 'paid_on' => OfficeDate::today()])->assertSessionHasErrors('payment_reference');
        $this->patch(route('admin.refunds.pay', $refund), ['method' => 'bkash', 'paid_on' => OfficeDate::today(), 'payment_reference' => 'TRX1', 'proof' => UploadedFile::fake()->image('proof.jpg')])->assertSessionHasNoErrors();

        $this->assertSame(['1000.00', '250.50', '250.50'], $this->balance($invoice));
        $this->assertSame([PaymentRefund::PAID, 'TRX1'], [$refund->fresh()->status, $refund->fresh()->payment_reference]);
        $this->get(route('admin.refunds.proof', $refund))->assertOk()->assertDownload();
        $this->get(route('admin.refunds.show', $refund))->assertSee('is open again: BDT 250.50 is due')->assertSee(route('admin.billing.show', $invoice), false);
        foreach (['requested', 'approved', 'paid'] as $step) {
            $this->assertDatabaseHas('activity_logs', ['action' => 'refund.'.$step, 'subject_id' => $refund->id]);
        }
        $this->patch(route('admin.refunds.pay', $refund), ['method' => 'cash', 'paid_on' => OfficeDate::today()])->assertSessionHasErrors('status');
    }

    public function test_refunds_can_never_exceed_the_money_received(): void
    {
        $payment = $this->paid(BillingDocument::factory()->create(), '500');
        $ask = fn (string $amount) => $this->actingAs($this->first)->post(route('admin.payments.refunds.store', $payment), ['amount' => $amount, 'method' => 'cash', 'reason' => 'Changed plans']);

        $ask('500.01')->assertSessionHasErrors('amount');
        $ask('300')->assertSessionHasNoErrors();
        // The first request still waits, but its money is already reserved.
        $ask('200.01')->assertSessionHasErrors('amount');
        $first = PaymentRefund::query()->sole();
        $this->actingAs($this->second)->patch(route('admin.refunds.review', $first), ['decision' => 'reject'])->assertSessionHasErrors('review_note');
        $this->patch(route('admin.refunds.review', $first), ['decision' => 'reject', 'review_note' => 'Not agreed'])->assertSessionHasNoErrors();
        $this->assertSame('500.00', (string) RefundDesk::refundable($payment));
        $ask('500')->assertSessionHasNoErrors();

        $pending = PaymentRecord::query()->create(['reference' => 'P2', 'payable_type' => $payment->payable_type, 'payable_id' => $payment->payable_id, 'amount' => 50, 'currency' => 'BDT', 'method' => 'cash', 'paid_on' => now(), 'purpose' => 'x']);
        $this->post(route('admin.payments.refunds.store', $pending), ['amount' => '10', 'method' => 'cash', 'reason' => 'Changed plans'])->assertSessionHasErrors('amount');
    }

    public function test_dues_page_filters_and_exports_safely(): void
    {
        $late = BillingDocument::factory()->total('900.00')->create(['customer_name' => '=HYPERLINK("x")', 'customer_phone' => '+8801711111111', 'due_date' => OfficeDate::inDays(-40)]);
        $soon = BillingDocument::factory()->total('100.00')->create(['due_date' => OfficeDate::inDays(3)]);
        $settled = BillingDocument::factory()->total('50.00')->create(['due_date' => OfficeDate::inDays(-5)]);
        $cancelled = BillingDocument::factory()->create(['status' => BillingDocument::CANCELLED]);
        $this->paid($settled, '50');
        $this->paid($late, '100');

        $this->actingAs($this->first)->get(route('admin.dues.index'))->assertOk()
            ->assertSee($late->number)->assertSee($soon->number)->assertDontSee($settled->number)->assertDontSee($cancelled->number)
            ->assertSee('40 days late')->assertSee('BDT 900.00 (2)');
        $this->get(route('admin.dues.index', ['period' => 'overdue']))->assertSee($late->number)->assertDontSee($soon->number);
        $this->get(route('admin.dues.index', ['period' => 'week', 'lang' => 'bn']))->assertSee($soon->number)->assertDontSee($late->number)->assertSee('মোট বকেয়া');

        $csv = $this->get(route('admin.dues.export', ['lang' => 'en']))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('900.00,100.00,0.00,800.00', $csv);
        $this->assertStringNotContainsString($settled->number, $csv);
    }

    public function test_access_to_dues_and_refunds_is_limited(): void
    {
        $payment = $this->paid(BillingDocument::factory()->create(), '500');
        $this->actingAs($this->first)->post(route('admin.payments.refunds.store', $payment), ['amount' => '5', 'method' => 'cash', 'reason' => 'Changed plans']);
        $refund = PaymentRefund::query()->sole();

        $this->actingAs($this->user('content-editor'))->get(route('admin.dues.index'))->assertForbidden();
        $this->get(route('admin.refunds.index'))->assertForbidden();
        $consultant = $this->user('admission-consultant');
        $this->actingAs($consultant)->get(route('admin.refunds.show', $refund))->assertForbidden();
        $this->post(route('admin.payments.refunds.store', $payment), ['amount' => '5', 'method' => 'cash', 'reason' => 'Changed plans'])->assertForbidden();
        $this->patch(route('admin.refunds.review', $refund), ['decision' => 'approve'])->assertForbidden();
        $this->patch(route('admin.refunds.pay', $refund), ['method' => 'cash', 'paid_on' => OfficeDate::today()])->assertForbidden();

        // A consultant sees payments of an invoice they made themselves.
        $own = BillingDocument::factory()->create();
        $own->forceFill(['created_by_user_id' => $consultant->id])->save();
        $ownPayment = $this->paid($own, '10');
        $this->actingAs($consultant)->get(route('admin.payments.show', $ownPayment))->assertOk();
    }

    public function test_customer_sees_paid_and_due(): void
    {
        $customer = $this->user('customer');
        $invoice = BillingDocument::factory()->total('1000.00')->create(['customer_user_id' => $customer->id]);
        $this->paid($invoice, '400');

        $this->actingAs($customer)->get(route('billing.show', $invoice->id))->assertOk()->assertSee('BDT 600.00');
        $this->get(route('billing.index'))->assertOk()->assertSee('BDT 600.00');
    }

    public function test_status_labels_have_bengali(): void
    {
        $bengali = json_decode((string) file_get_contents(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([], array_filter([...PaymentRefund::STATUSES, ...PaymentRecord::STATUSES, ...PaymentRecord::METHODS], fn (string $label): bool => ! isset($bengali[$label])));
    }
}
