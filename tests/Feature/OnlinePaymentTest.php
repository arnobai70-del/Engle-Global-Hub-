<?php

namespace Tests\Feature;

use App\Models\BillingDocument;
use App\Models\MoneyReceipt;
use App\Models\OnlinePayment;
use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\Billing\RefundDesk;
use App\Services\Feature\FeatureManager;
use App\Services\Integrations\IntegrationRegistry;
use App\Services\Payments\OnlinePaymentDesk;
use App\Services\Payments\PaymentGateways;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Every provider answer here is faked; no real gateway was contacted.
 */
class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    private BillingDocument $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Http::preventStrayRequests();
        config([
            'payments.gateways.sslcommerz.enabled' => true,
            'payments.gateways.sslcommerz.sandbox.store_id' => 'teststore', 'payments.gateways.sslcommerz.sandbox.store_password' => 'ssl-SECRET',
            'payments.gateways.bkash.enabled' => true,
            'payments.gateways.bkash.sandbox.username' => 'u', 'payments.gateways.bkash.sandbox.password' => 'bkash-SECRET',
            'payments.gateways.bkash.sandbox.app_key' => 'k', 'payments.gateways.bkash.sandbox.app_secret' => 's',
        ]);
        $this->invoice = BillingDocument::factory()->total('1000.00')->create();
    }

    private function user(string $role): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }

    private function start(string $gateway, string $amount = 'full'): TestResponse
    {
        $page = $this->get(OnlinePaymentDesk::payUrl($this->invoice))->assertOk();
        preg_match('/action="([^"]*pay\/invoice[^"]*)"/', $page->getContent(), $match);

        return $this->post(html_entity_decode($match[1]), ['gateway' => $gateway, 'amount' => $amount]);
    }

    /** @param array<string, mixed> $validation */
    private function fakeSsl(array $validation = [], array $lookup = ['APIConnect' => 'DONE', 'element' => []]): void
    {
        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response(['status' => 'SUCCESS', 'sessionkey' => 'SESSION1', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/1']),
            '*/validationserverAPI.php*' => fn () => Http::response(['status' => 'VALID', 'tran_id' => OnlinePayment::query()->latest('id')->value('reference'), 'val_id' => 'VAL1', 'amount' => '1000.00', 'currency_type' => 'BDT', 'currency_amount' => '1000.00', 'bank_tran_id' => 'BANK1', 'card_type' => 'NAGAD-Nagad', 'risk_level' => '0', ...$validation]),
            '*/merchantTransIDvalidationAPI.php*' => Http::response($lookup),
        ]);
    }

    /** @param array<string, mixed> $execute */
    private function fakeBkash(array $execute = [], string $queryStatus = 'Initiated'): void
    {
        $body = fn (array $extra = []): array => ['paymentId' => 'PAY1', 'trxId' => 'TRX1', 'amount' => '1000.00', 'currency' => 'BDT', 'merchantInvoiceNumber' => OnlinePayment::query()->latest('id')->value('reference'), ...$extra];
        Http::fake([
            '*/auth/grant-token' => Http::response(['statusCode' => '0000', 'id_token' => 'TOKEN1', 'refresh_token' => 'REFRESH1', 'expires_in' => '3600']),
            '*/payment/create' => Http::response(['paymentId' => 'PAY1', 'bKashURL' => 'https://sandbox.payment.bkash.com/?paymentId=PAY1', 'transactionStatus' => 'Initiated']),
            '*/payment/execute' => fn () => Http::response($body(['transactionStatus' => 'Completed', ...$execute])),
            '*/query/payment' => fn () => Http::response($body(['transactionStatus' => $queryStatus])),
        ]);
    }

    private function ipn(array $fields, string $secret = 'ssl-SECRET'): TestResponse
    {
        $signed = [...$fields, 'store_passwd' => md5($secret)];
        ksort($signed);
        $sign = md5(implode('&', array_map(fn ($key, $value) => $key.'='.$value, array_keys($signed), $signed)));

        return $this->post('/api/webhooks/payments/sslcommerz', [...$fields, 'verify_key' => implode(',', array_keys($fields)), 'verify_sign' => $sign], ['Accept' => 'application/json']);
    }

    public function test_guest_pays_with_sslcommerz_and_the_due_is_settled_once(): void
    {
        $this->fakeSsl();
        $this->start('sslcommerz')->assertRedirect('https://sandbox.sslcommerz.com/pay/1');
        $payment = OnlinePayment::query()->sole();
        $this->assertSame([OnlinePayment::PENDING, 'sandbox', '1000.00'], [$payment->status, $payment->mode, $payment->amount]);
        $this->assertLessThanOrEqual(30, strlen($payment->reference));
        Http::assertSent(fn (Request $request): bool => ! str_contains($request->url(), 'api.php') || ($request['tran_id'] === $payment->reference && $request['total_amount'] === '1000.00' && $request['currency'] === 'BDT'));

        // The browser comes back by a cross-site POST without our CSRF token.
        $back = $this->post(route('api.payments.return', ['gateway' => 'sslcommerz', 'reference' => $payment->reference]).'?result=success', ['status' => 'VALID', 'val_id' => 'VAL1'])->assertStatus(303);
        $this->get($back->headers->get('Location'))->assertOk()->assertSee('Payment received')->assertSee('MR-');

        $record = PaymentRecord::query()->sole();
        $this->assertSame([PaymentRecord::STATUS_VERIFIED, 'online_sslcommerz', 'BANK1', '1000.00', $this->invoice->id], [$record->status, $record->method, $record->payer_reference, $record->amount, $record->invoice_id]);
        $this->assertNull($record->verified_by_user_id);
        $this->assertTrue($this->invoice->balance()->isSettled());

        // Repeated and late messages change nothing.
        $this->ipn(['tran_id' => $payment->reference, 'val_id' => 'VAL1', 'status' => 'VALID'])->assertOk()->assertJsonPath('message', 'Received.');
        $this->ipn(['tran_id' => $payment->reference, 'val_id' => 'VAL1', 'status' => 'VALID'])->assertOk()->assertJsonPath('message', 'Already processed.');
        $this->post(route('api.payments.return', ['gateway' => 'sslcommerz', 'reference' => $payment->reference]).'?result=cancelled', ['status' => 'CANCELLED']);
        $this->assertSame(OnlinePayment::PAID, $payment->fresh()->status);
        $this->assertSame([1, 1], [PaymentRecord::query()->count(), MoneyReceipt::query()->count()]);
        $this->get(OnlinePaymentDesk::payUrl($this->invoice))->assertOk()->assertSee('fully paid');
    }

    public function test_the_browser_alone_can_never_mark_a_payment_as_paid(): void
    {
        $this->fakeSsl(['status' => 'INVALID_TRANSACTION']);
        $this->start('sslcommerz');
        $payment = OnlinePayment::query()->sole();
        $this->get(route('api.payments.return', ['gateway' => 'sslcommerz', 'reference' => $payment->reference, 'status' => 'VALID', 'val_id' => 'FAKE']));

        $this->assertSame(OnlinePayment::PENDING, $payment->fresh()->status);
        $this->assertSame(0, PaymentRecord::query()->count());
        $this->get(OnlinePaymentDesk::resultUrl($payment))->assertOk()->assertSee('do not pay again');
        $this->get(route('api.payments.return', ['gateway' => 'bkash', 'reference' => $payment->reference]))->assertNotFound();
    }

    public function test_wrong_amount_currency_or_reference_is_held_for_review(): void
    {
        foreach ([['amount' => '10.00'], ['currency_type' => 'USD'], ['tran_id' => 'SOMEBODYELSE'], ['bank_tran_id' => '']] as $wrong) {
            Http::swap(new Factory);
            $this->fakeSsl($wrong, ['APIConnect' => 'DONE', 'element' => [['status' => 'VALID', 'val_id' => 'VAL1']]]);
            $this->start('sslcommerz');
            $payment = OnlinePayment::query()->latest('id')->first();
            $this->post(route('api.payments.return', ['gateway' => 'sslcommerz', 'reference' => $payment->reference]), ['val_id' => 'VAL1']);
            $this->assertSame([OnlinePayment::REVIEW, false], [$payment->fresh()->status, $payment->fresh()->can_accept], json_encode($wrong));
        }
        $this->assertSame(0, PaymentRecord::query()->count());
        $this->actingAs($this->user('admin'))->post(route('admin.online-payments.accept', $payment))->assertSessionHasErrors('payment');
    }

    public function test_risky_payment_waits_for_a_person(): void
    {
        $this->fakeSsl(['risk_level' => '1']);
        $this->start('sslcommerz');
        $payment = OnlinePayment::query()->sole();
        $this->ipn(['tran_id' => $payment->reference, 'val_id' => 'VAL1', 'status' => 'VALID'])->assertOk();
        $this->assertSame([OnlinePayment::REVIEW, true], [$payment->fresh()->status, $payment->fresh()->can_accept]);
        $this->assertSame(0, PaymentRecord::query()->count());

        $this->actingAs($this->user('content-editor'))->post(route('admin.online-payments.accept', $payment))->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('admin.online-payments.index'))->assertOk()->assertSee('SANDBOX')->assertSee('Accept');
        $this->post(route('admin.online-payments.accept', $payment))->assertSessionHasNoErrors();
        $this->assertTrue($this->invoice->balance()->isSettled());
    }

    public function test_ipn_with_a_bad_signature_is_refused_and_a_failed_check_is_retried(): void
    {
        $this->fakeSsl();
        $this->start('sslcommerz');
        $payment = OnlinePayment::query()->sole();
        $fields = ['tran_id' => $payment->reference, 'val_id' => 'VAL1', 'status' => 'VALID'];
        $this->ipn($fields, 'wrong')->assertStatus(400);
        $this->assertSame(0, WebhookEvent::query()->count());

        Http::swap(new Factory);
        Http::fake(['*' => fn () => throw new ConnectionException('https://x/?store_passwd=ssl-SECRET')]);
        Log::spy();
        $this->ipn($fields)->assertStatus(503);
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context = []): bool => ! str_contains($message.json_encode($context), 'SECRET'));
        $this->assertSame(OnlinePayment::PENDING, $payment->fresh()->status);

        Http::swap(new Factory);
        $this->fakeSsl();
        $this->ipn($fields)->assertOk()->assertJsonPath('message', 'Received.');
        $this->assertSame(OnlinePayment::PAID, $payment->fresh()->status);
    }

    public function test_cancel_and_failure_are_shown_and_a_late_success_still_counts(): void
    {
        $this->fakeSsl();
        $this->start('sslcommerz');
        $payment = OnlinePayment::query()->sole();
        $return = route('api.payments.return', ['gateway' => 'sslcommerz', 'reference' => $payment->reference]);
        $back = $this->post($return.'?result=cancelled', ['status' => 'CANCELLED']);
        $this->assertSame(OnlinePayment::CANCELLED, $payment->fresh()->status);
        $this->get($back->headers->get('Location'))->assertOk()->assertSee('Payment cancelled')->assertSee('Try again');
        $this->post($return.'?result=failed', ['status' => 'FAILED']);
        $this->assertSame(OnlinePayment::FAILED, $payment->fresh()->status);

        $this->ipn(['tran_id' => $payment->reference, 'val_id' => 'VAL1', 'status' => 'VALID'])->assertOk();
        $this->assertSame(OnlinePayment::PAID, $payment->fresh()->status);
    }

    public function test_customer_pays_an_allowed_part_with_bkash(): void
    {
        $this->actingAs($this->user('admin'))->patch(route('admin.billing.part-payment', $this->invoice), ['online_part_amount' => '2000'])->assertSessionHasErrors('online_part_amount');
        $this->patch(route('admin.billing.part-payment', $this->invoice), ['online_part_amount' => '400'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->fakeBkash(['amount' => '400.00']);

        $this->start('bkash', 'part')->assertRedirect('https://sandbox.payment.bkash.com/?paymentId=PAY1');
        $payment = OnlinePayment::query()->sole();
        $this->assertSame(['400.00', 'PAY1'], [$payment->amount, $payment->provider_payment_id]);
        Http::assertSent(fn (Request $request): bool => ! str_ends_with($request->url(), '/payment/create') || ($request->hasHeader('Authorization', 'TOKEN1') && $request->hasHeader('X-App-Key', 'k') && $request['amount'] === '400.00' && $request['merchantInvoiceNumber'] === $payment->reference));

        $this->get(route('api.payments.return', ['gateway' => 'bkash', 'reference' => $payment->reference, 'paymentID' => 'PAY1', 'status' => 'success', 'signature' => 'x']))->assertStatus(303);
        $this->assertSame([OnlinePayment::PAID, 'TRX1'], [$payment->fresh()->status, $payment->fresh()->provider_transaction_id]);
        $this->assertSame('600.00', (string) $this->invoice->balance()->due);
        // One sign-in is shared by every call.
        $this->assertCount(1, Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'grant-token')));
    }

    public function test_bkash_never_executes_without_a_success_callback_and_handles_already_completed(): void
    {
        $this->fakeBkash();
        $this->start('bkash');
        $payment = OnlinePayment::query()->sole();
        $return = fn (string $status) => $this->get(route('api.payments.return', ['gateway' => 'bkash', 'reference' => $payment->reference, 'status' => $status]));
        $return('cancel');
        $this->assertSame(OnlinePayment::CANCELLED, $payment->fresh()->status);
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/execute'));

        Http::swap(new Factory);
        Http::fake([
            '*/payment/execute' => Http::response(['internalCode' => 'payment_already_completed', 'externalCode' => '2062', 'errorMessageEn' => 'Done'], 400),
            '*/query/payment' => Http::response(['paymentId' => 'PAY1', 'trxId' => 'TRX9', 'transactionStatus' => 'Completed', 'amount' => '1000', 'currency' => 'BDT', 'merchantInvoice' => $payment->reference]),
        ]);
        $return('success');
        $this->assertSame(OnlinePayment::PAID, $payment->fresh()->status);
    }

    public function test_bkash_failure_message_does_not_count_as_payment(): void
    {
        $this->fakeBkash();
        $this->start('bkash');
        $payment = OnlinePayment::query()->sole();
        Http::swap(new Factory);
        Http::fake(['*/payment/execute' => Http::response(['externalCode' => '2023', 'errorMessageEn' => 'Insufficient Balance'], 400)]);
        $this->get(route('api.payments.return', ['gateway' => 'bkash', 'reference' => $payment->reference, 'status' => 'success']));

        $this->assertSame(OnlinePayment::FAILED, $payment->fresh()->status);
        $this->assertSame(0, PaymentRecord::query()->count());
    }

    public function test_scheduled_recheck_finds_missed_payments_and_expires_old_ones(): void
    {
        $this->fakeSsl([], ['APIConnect' => 'DONE', 'element' => [['status' => 'FAILED', 'val_id' => ''], ['status' => 'VALID', 'val_id' => 'VAL1']]]);
        $this->start('sslcommerz');
        $this->artisan('app:recheck-online-payments')->expectsOutputToContain('0 payment');
        $this->travel(5)->minutes();
        $this->artisan('app:recheck-online-payments')->assertSuccessful();
        $this->assertSame(OnlinePayment::PAID, OnlinePayment::query()->sole()->status);

        $other = BillingDocument::factory()->create();
        $forgotten = OnlinePayment::query()->create(['reference' => 'EGHPOLD', 'invoice_id' => $other->id, 'gateway' => 'sslcommerz', 'mode' => 'sandbox', 'amount' => '50', 'currency' => 'BDT', 'status' => OnlinePayment::PENDING]);
        Http::swap(new Factory);
        $this->fakeSsl();
        $this->travel(26)->hours();
        $this->artisan('app:recheck-online-payments')->assertSuccessful();
        $this->assertSame(OnlinePayment::EXPIRED, $forgotten->fresh()->status);
    }

    public function test_a_transaction_number_already_typed_in_by_staff_is_not_counted_twice(): void
    {
        PaymentRecord::query()->create(['reference' => 'P1', 'payable_type' => $this->invoice->getMorphClass(), 'payable_id' => $this->invoice->id, 'invoice_id' => BillingDocument::factory()->create()->id, 'amount' => 1000, 'currency' => 'BDT', 'method' => 'bkash', 'payer_reference' => 'TRX1', 'paid_on' => now(), 'purpose' => 'x']);
        $this->fakeBkash();
        $this->start('bkash');
        $payment = OnlinePayment::query()->sole();
        $this->get(route('api.payments.return', ['gateway' => 'bkash', 'reference' => $payment->reference, 'status' => 'success']));
        $this->assertSame([OnlinePayment::REVIEW, false], [$payment->fresh()->status, $payment->fresh()->can_accept]);
    }

    public function test_pay_links_are_signed_expire_and_never_open_drafts(): void
    {
        $url = OnlinePaymentDesk::payUrl($this->invoice);
        $this->get(route('pay.show', $this->invoice))->assertForbidden();
        $this->get(str_replace('invoice/'.$this->invoice->id, 'invoice/'.BillingDocument::factory()->create()->id, $url))->assertForbidden();
        $this->get($url.'&lang=bn')->assertOk()->assertSee('ইনভয়েস পরিশোধ');
        $this->get(OnlinePaymentDesk::payUrl(BillingDocument::factory()->draft()->create()))->assertNotFound();
        $this->travel(8)->days();
        $this->get($url)->assertForbidden();
    }

    public function test_sandbox_is_never_offered_on_the_live_website_and_live_keys_are_separate(): void
    {
        $this->assertCount(2, app(PaymentGateways::class)->offered());
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->assertSame([], app(PaymentGateways::class)->offered());
        $this->app->detectEnvironment(fn (): string => 'testing');

        config(['payments.gateways.bkash.mode' => 'live', 'payments.gateways.sslcommerz.mode' => 'live']);
        $this->assertSame([], app(PaymentGateways::class)->offered(), 'Sandbox keys are not used in live mode.');
        $items = collect(app(IntegrationRegistry::class)->all())->keyBy('key');
        $this->assertSame(IntegrationRegistry::STATUS_NOT_CONFIGURED, $items['bkash']['status']);
        $this->assertContains('BKASH_LIVE_BASE_URL', $items['bkash']['missing']);
        $this->get(OnlinePaymentDesk::payUrl($this->invoice))->assertOk()->assertSee('Online payment is not available');
    }

    public function test_switching_payments_off_in_feature_control_stops_new_online_payments(): void
    {
        $this->assertTrue(app(OnlinePaymentDesk::class)->canPay($this->invoice));
        $page = (string) $this->get(OnlinePaymentDesk::payUrl($this->invoice))->getContent();
        preg_match('/action="([^"]*pay\/invoice[^"]*)"/', $page, $match);

        app(FeatureManager::class)->update('payments', ['enabled' => false, 'public_visible' => false, 'authenticated_visible' => true, 'admin_visible' => true]);

        $this->get(OnlinePaymentDesk::payUrl($this->invoice))->assertOk()->assertSee('Online payment is not available');
        $this->post(html_entity_decode($match[1]), ['gateway' => 'bkash', 'amount' => 'full'])->assertSessionHasErrors('gateway');
        $this->assertDatabaseCount('online_payments', 0);
    }

    public function test_only_taka_invoices_inside_the_limits_can_be_paid_online(): void
    {
        $desk = app(OnlinePaymentDesk::class);
        $this->assertFalse($desk->canPay(BillingDocument::factory()->create(['currency' => 'USD'])));
        $this->assertFalse($desk->canPay(BillingDocument::factory()->create(['status' => BillingDocument::CANCELLED])));
        $large = BillingDocument::factory()->total('500000.01')->create();
        $this->get(OnlinePaymentDesk::payUrl($large))->assertOk()->assertSee('value="bkash"', false)->assertDontSee('value="sslcommerz"', false);
    }

    public function test_approved_refund_goes_back_through_bkash_once(): void
    {
        $this->fakeBkash();
        $this->start('bkash');
        $payment = OnlinePayment::query()->sole();
        $this->get(route('api.payments.return', ['gateway' => 'bkash', 'reference' => $payment->reference, 'status' => 'success']));
        [$first, $second] = [$this->user('admin'), $this->user('super-admin')];
        $refund = app(RefundDesk::class)->request($payment->fresh()->paymentRecord, ['amount' => '250', 'reason' => 'Cancelled trip', 'method' => 'online_bkash'], $first);

        $this->actingAs($first)->post(route('admin.refunds.provider.send', $refund))->assertSessionHasErrors('status');
        app(RefundDesk::class)->review($refund, true, null, $second);
        Http::swap(new Factory);
        Http::fake(['*/refund/payment/transaction' => Http::response(['originalTrxId' => 'TRX1', 'refundTrxId' => 'RF1', 'refundTransactionStatus' => 'Completed', 'refundAmount' => '250.00'])]);
        $this->get(route('admin.refunds.show', $refund))->assertOk()->assertSee('Refund through the provider')->assertSee('SANDBOX');
        $this->post(route('admin.refunds.provider.send', $refund))->assertSessionHasNoErrors();
        $this->post(route('admin.refunds.provider.send', $refund))->assertSessionHasErrors('status');

        $this->assertSame([PaymentRefund::PAID, 'RF1'], [$refund->fresh()->status, $refund->fresh()->payment_reference]);
        $this->assertSame('250.00', (string) $this->invoice->balance()->due);
        Http::assertSentCount(1);
    }

    public function test_unclear_or_refused_provider_refunds_are_never_sent_twice_by_accident(): void
    {
        $this->fakeSsl();
        $this->start('sslcommerz');
        $payment = OnlinePayment::query()->sole();
        $this->ipn(['tran_id' => $payment->reference, 'val_id' => 'VAL1', 'status' => 'VALID']);
        [$first, $second] = [$this->user('admin'), $this->user('admin')];
        $refund = app(RefundDesk::class)->request($payment->fresh()->paymentRecord, ['amount' => '100', 'reason' => 'Cancelled trip', 'method' => 'cash'], $first);
        app(RefundDesk::class)->review($refund, true, null, $second);
        $this->actingAs($first);

        Http::swap(new Factory);
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);
        $this->post(route('admin.refunds.provider.send', $refund))->assertSessionHasNoErrors();
        $this->assertSame(PaymentRefund::PROCESSING, $refund->fresh()->status);
        $this->post(route('admin.refunds.provider.send', $refund))->assertSessionHasErrors('status');
        $this->post(route('admin.refunds.provider.release', $refund), ['provider_note' => 'Not in the merchant panel'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentRefund::APPROVED, $refund->fresh()->status);

        // SSLCommerz only confirms that it took the request; staff finish it.
        Http::swap(new Factory);
        Http::fake(['*merchantTransIDvalidationAPI.php*' => Http::response(['APIConnect' => 'DONE', 'refund_ref_id' => 'SSLRF1', 'status' => 'processing'])]);
        $this->post(route('admin.refunds.provider.send', $refund))->assertSessionHasNoErrors();
        $this->assertSame([PaymentRefund::PROCESSING, 'SSLRF1'], [$refund->fresh()->status, $refund->fresh()->provider_refund_id]);
        $this->post(route('admin.refunds.provider.check', $refund))->assertSessionHasNoErrors();
        $this->patch(route('admin.refunds.pay', $refund), ['method' => 'online_sslcommerz', 'paid_on' => now()->toDateString(), 'payment_reference' => 'SSLRF1'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentRefund::PAID, $refund->fresh()->status);
    }

    public function test_keys_are_never_shown_and_staff_cannot_pick_an_online_method_by_hand(): void
    {
        $this->actingAs($this->user('super-admin'));
        $this->get(route('admin.integrations.index'))->assertOk()->assertSee('SSLCommerz')->assertSee('SANDBOX')->assertDontSee('ssl-SECRET')->assertDontSee('bkash-SECRET');
        $this->get(route('admin.billing.show', $this->invoice))->assertOk()->assertSee('/pay/invoice/', false);
        $this->post(route('admin.payments.store'), ['payable_type' => 'invoice', 'payable_id' => $this->invoice->id, 'amount' => '10', 'currency' => 'BDT', 'method' => 'online_bkash', 'paid_on' => now()->toDateString(), 'purpose' => 'x'])->assertSessionHasErrors('method');

        $bengali = json_decode((string) file_get_contents(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([], array_filter([...OnlinePayment::STATUSES, ...PaymentRecord::ONLINE_METHODS, ...PaymentRefund::STATUSES], fn (string $label): bool => ! isset($bengali[$label])));
    }
}
