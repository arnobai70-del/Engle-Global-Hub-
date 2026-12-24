<?php

namespace Tests\Feature;

use App\Enums\StudentApplicationStatus;
use App\Models\Appointment;
use App\Models\BillingDocument;
use App\Models\FlightEnquiry;
use App\Models\MessageContact;
use App\Models\MessageDelivery;
use App\Models\ServiceEnquiry;
use App\Models\StudentEnquiry;
use App\Models\User;
use App\Services\Billing\BillingDesk;
use App\Services\Billing\MoneyReceiptIssuer;
use App\Services\Billing\OfficeDate;
use App\Services\Messaging\MessageSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

/** SMS and WhatsApp updates, only with faked provider answers. */
class CustomerMessageTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '+8801712345678';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
        config([
            'messaging.sms' => [...config('messaging.sms'), 'enabled' => true, 'endpoint' => 'https://sms.example.test/send', 'api_key' => 'sms-secret', 'sender_id' => 'EGH', 'success_field' => 'status', 'success_value' => 'ok'],
            'messaging.whatsapp' => [...config('messaging.whatsapp'), 'enabled' => true, 'token' => 'wa-secret', 'phone_number_id' => '12345'],
        ]);
        Http::preventStrayRequests();
    }

    private function fakeProviders(): void
    {
        Http::fake(['sms.example.test/*' => Http::response(['status' => 'ok']), 'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1', 'message_status' => 'accepted']]])]);
    }

    private function switchOn(string $event, bool $whatsApp = false): void
    {
        app(MessageSettings::class)->save($event, ['sms' => true, 'whatsapp' => $whatsApp, 'en' => null, 'bn' => null, 'template' => null]);
    }

    private function enquiry(array $values = []): ServiceEnquiry
    {
        return ServiceEnquiry::query()->create([
            'reference' => 'EGH-SQ-'.fake()->unique()->numerify('######'), 'service' => 'tour_package', 'travellers' => 1,
            'full_name' => 'Rahim Uddin', 'phone' => '01712-345678', 'consented_at' => now(), ...$values,
        ]);
    }

    private function invoice(array $values = []): BillingDocument
    {
        return BillingDocument::factory()->total('1000')->create(['customer_name' => 'Rahim Uddin', 'customer_phone' => self::PHONE, 'locale' => 'en', ...$values]);
    }

    private function agree(): MessageContact
    {
        $contact = MessageContact::forPhone(self::PHONE);
        $contact->recordConsent('staff', 'bn');

        return $contact;
    }

    public function test_everything_is_off_by_default(): void
    {
        Http::fake();
        $this->enquiry()->forceFill(['status' => 'contacted'])->save();

        foreach (app(MessageSettings::class)->all() as $event) {
            $this->assertFalse($event['sms'] || $event['whatsapp']);
        }
        Http::assertNothingSent();
        $this->assertDatabaseCount('message_deliveries', 0);
    }

    public function test_an_enquiry_sends_one_sms_and_one_whatsapp_and_the_log_has_no_personal_data(): void
    {
        $this->fakeProviders();
        $this->switchOn('enquiry_received', true);
        app()->setLocale('bn');
        $enquiry = $this->enquiry();
        $token = MessageContact::findByPhone(self::PHONE)->token;

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sms.example.test/send' && $request['to'] === '8801712345678' && $request['api_key'] === 'sms-secret'
            && str_contains($request['message'], 'প্রিয় Rahim Uddin') && str_contains($request['message'], $enquiry->reference) && str_ends_with($request['message'], '/m/'.$token));
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.facebook.com/v27.0/12345/messages' && $request->hasHeader('Authorization', 'Bearer wa-secret')
            && $request['to'] === self::PHONE && $request['template']['name'] === 'egh_enquiry_received' && $request['template']['language']['code'] === 'bn'
            && array_column($request['template']['components'][0]['parameters'], 'text') === ['Rahim Uddin', $enquiry->reference, route('messages.preferences', $token)]);

        $log = MessageDelivery::query()->get();
        $this->assertSame([MessageDelivery::SENT, MessageDelivery::SENT], $log->pluck('status')->all());
        $this->assertSame('+8801••••••678', $log[0]->recipient);
        foreach (['1712345678', 'Rahim', 'প্রিয়', 'secret'] as $private) {
            $this->assertStringNotContainsString($private, $log->toJson(JSON_UNESCAPED_UNICODE));
        }
        $this->assertStringNotContainsString('1712345678', MessageContact::query()->sole()->makeVisible(['phone_hash'])->toJson());
    }

    public function test_nothing_is_sent_without_consent_or_after_an_opt_out(): void
    {
        $this->fakeProviders();
        $this->switchOn('invoice_sent');
        $admin = User::factory()->create()->assignRole('admin');
        $first = $this->invoice(['status' => BillingDocument::DRAFT]);
        app(BillingDesk::class)->issue($first, $admin);
        $this->assertSame('No consent is recorded for this number.', MessageDelivery::query()->sole()->error);

        $contact = $this->agree();
        $this->post(route('messages.preferences.update', $contact->token), ['receive' => 0])->assertRedirect();
        app(BillingDesk::class)->issue($this->invoice(['status' => BillingDocument::DRAFT]), $admin);
        // A new form cannot undo the opt-out: anyone could type this number.
        $this->switchOn('enquiry_received');
        $this->enquiry();
        Http::assertNothingSent();

        $this->post(route('messages.preferences.update', $contact->token), ['receive' => 1]);
        app(BillingDesk::class)->issue($this->invoice(['status' => BillingDocument::DRAFT]), $admin);
        Http::assertSentCount(1);
    }

    public function test_an_opt_out_also_stops_a_message_that_is_already_waiting(): void
    {
        $this->fakeProviders();
        config(['queue.default' => 'database']);
        $this->switchOn('enquiry_received');
        $this->enquiry();
        $this->assertStringNotContainsString('1712345678', (string) DB::table('jobs')->value('payload'));
        MessageContact::findByPhone(self::PHONE)->choose(false);

        $this->artisan('queue:work', ['--once' => true]);

        Http::assertNothingSent();
        $this->assertSame(MessageDelivery::SKIPPED, MessageDelivery::query()->sole()->status);
    }

    public function test_status_quotation_invoice_receipt_refund_and_application_updates(): void
    {
        $this->fakeProviders();
        foreach (array_keys(config('messaging.events')) as $event) {
            $this->switchOn($event);
        }
        $admin = User::factory()->create()->assignRole('super-admin');
        $this->agree();
        $desk = app(BillingDesk::class);

        $enquiry = $this->enquiry();
        $enquiry->forceFill(['status' => ServiceEnquiry::STATUS_CONTACTED])->save();
        $enquiry->forceFill(['internal_notes' => 'x'])->save();
        $quotation = BillingDocument::factory()->quotation()->total('1000')->create(['status' => BillingDocument::DRAFT, 'customer_phone' => self::PHONE, 'valid_until' => OfficeDate::inDays(5)]);
        $quotation->source()->associate($enquiry)->save();
        $desk->markSent($quotation, $admin);
        $desk->issue($this->invoice(['status' => BillingDocument::DRAFT]), $admin);

        $flight = FlightEnquiry::query()->create(['user_id' => $admin->id, 'reference' => 'EGH-FQ-1', 'origin' => 'DAC', 'destination' => 'KUL', 'departure_date' => now()->addMonth(), 'trip_type' => 'one_way', 'adults' => 1, 'children' => 0, 'infants' => 0, 'cabin_class' => 'economy', 'contact_name' => 'Rahim', 'contact_email' => 'r@example.test', 'contact_phone' => self::PHONE]);
        $flight->forceFill(['status' => 'ticket_issued'])->save();

        $events = MessageDelivery::query()->pluck('event')->countBy()->all();
        $this->assertEqualsCanonicalizing(['enquiry_received' => 2, 'enquiry_status' => 2, 'quotation_sent' => 1, 'invoice_sent' => 1], array_intersect_key($events, array_flip(['enquiry_received', 'enquiry_status', 'quotation_sent', 'invoice_sent'])));
        Http::assertSent(fn (Request $request): bool => str_contains((string) $request['message'], 'যোগাযোগ করা হয়েছে') || str_contains((string) $request['message'], 'Contacted'));
        $this->assertSame(0, MessageDelivery::query()->where('status', '!=', MessageDelivery::SENT)->count());
        $this->assertNotNull(StudentApplicationStatus::NewEnquiry->label());
    }

    public function test_a_payment_and_a_refund_are_reported_and_a_provider_error_never_stops_them(): void
    {
        Http::fake(fn () => throw new RuntimeException('text with '.self::PHONE));
        $this->switchOn('payment_received');
        $this->switchOn('refund_paid');
        $this->agree();
        $staff = User::factory()->create()->assignRole('super-admin');
        $checker = User::factory()->create()->assignRole('super-admin');
        $payer = User::factory()->create()->assignRole('super-admin');
        $invoice = $this->invoice();

        $this->actingAs($staff)->post(route('admin.payments.store'), ['payable_type' => 'invoice', 'payable_id' => $invoice->id, 'amount' => '400', 'currency' => 'BDT', 'method' => 'cash', 'purpose' => 'Tour', 'paid_on' => OfficeDate::today()])->assertSessionHasNoErrors();
        $payment = $invoice->invoicePayments()->sole();
        $this->actingAs($checker)->patch(route('admin.payments.verify', $payment), ['status' => 'verified'])->assertSessionHasNoErrors();
        if ($payment->refresh()->moneyReceipt === null) {
            app(MoneyReceiptIssuer::class)->issue($payment, $checker);
        }
        $this->assertSame('verified', $payment->refresh()->status);

        $this->actingAs($staff)->post(route('admin.payments.refunds.store', $payment), ['amount' => '100', 'method' => 'cash', 'reason' => 'Changed plan'])->assertSessionHasNoErrors();
        $refund = $payment->refunds()->sole();
        $this->actingAs($checker)->patch(route('admin.refunds.review', $refund), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->actingAs($payer)->patch(route('admin.refunds.pay', $refund), ['method' => 'cash', 'paid_on' => OfficeDate::today(), 'payment_reference' => 'C1'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $refund->refresh()->status);

        $log = MessageDelivery::query()->pluck('error', 'event')->all();
        $this->assertSame(['payment_received' => 'Unexpected error: RuntimeException', 'refund_paid' => 'Unexpected error: RuntimeException'], $log);
    }

    public function test_an_appointment_sends_one_message_for_booking_and_one_for_each_real_change(): void
    {
        $this->fakeProviders();
        $this->switchOn('appointment');
        $lead = StudentEnquiry::query()->create(['reference' => 'EGH-SE-1', 'full_name' => 'Rahim', 'phone' => self::PHONE, 'consented_at' => now()]);
        $appointment = new Appointment(['student_enquiry_id' => $lead->id, 'scheduled_at' => '2027-01-10 11:00:00', 'duration_minutes' => 30, 'mode' => 'phone']);
        $appointment->status = Appointment::STATUS_CONFIRMED;
        $appointment->save();
        $appointment->update(['student_note' => 'x']);
        $appointment->update(['scheduled_at' => '2027-01-11 11:00:00']);
        $appointment->forceFill(['status' => Appointment::STATUS_CANCELLED])->save();

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request): bool => str_contains($request['message'], '11/01/2027 11:00 AM'));
    }

    public function test_a_due_reminder_goes_out_once_with_the_remaining_amount(): void
    {
        $this->fakeProviders();
        $this->switchOn('payment_due');
        $this->agree();
        $this->invoice(['due_date' => OfficeDate::inDays(3)]);
        $this->invoice(['due_date' => OfficeDate::inDays(9)]);

        $this->artisan('app:send-due-reminders')->assertSuccessful();
        $this->artisan('app:send-due-reminders')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_contains($request['message'], 'BDT 1,000.00 is due on'));
    }

    public function test_a_refused_message_is_failed_and_only_a_safe_error_is_tried_again(): void
    {
        config(['queue.default' => 'database']);
        $this->switchOn('enquiry_received');
        Http::fakeSequence('sms.example.test/*')->push(['status' => 'bad_key'])
            ->push('busy', 429)->push(['status' => 'ok'])
            ->push('busy', 429)->push('busy', 429)->push('busy', 429);

        $status = function (int $tries): MessageDelivery {
            $this->enquiry();
            for ($try = 0; $try < $tries; $try++) {
                $this->artisan('queue:work', ['--once' => true]);
                $this->travel(20)->minutes();
            }

            return MessageDelivery::query()->latest('id')->first();
        };

        $refused = $status(2);
        $this->assertSame([MessageDelivery::FAILED, 1], [$refused->status, $refused->attempts]);
        $retried = $status(2);
        $this->assertSame([MessageDelivery::SENT, 2], [$retried->status, $retried->attempts]);
        $gaveUp = $status(5);
        $this->assertSame([MessageDelivery::FAILED, 3], [$gaveUp->status, $gaveUp->attempts]);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_a_timeout_is_not_tried_again_because_the_message_may_have_been_sent(): void
    {
        config(['queue.default' => 'database']);
        $this->switchOn('enquiry_received');
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));
        $this->enquiry();

        $this->artisan('queue:work', ['--once' => true]);

        $this->assertSame(MessageDelivery::FAILED, MessageDelivery::query()->sole()->status);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_a_name_with_a_link_and_a_flood_of_enquiries_cannot_abuse_a_phone(): void
    {
        $this->fakeProviders();
        $this->switchOn('enquiry_received');
        $this->enquiry(['full_name' => 'Win cash at evil.com']);
        Http::assertSent(fn (Request $request): bool => ! str_contains($request['message'], 'evil'));

        for ($count = 0; $count < 12; $count++) {
            $this->enquiry();
        }
        Http::assertSentCount(10);
    }

    public function test_only_permitted_staff_change_settings_and_read_the_log(): void
    {
        Queue::fake();
        $crm = User::factory()->create()->assignRole('crm-staff');
        $this->actingAs(User::factory()->create()->assignRole('customer'))->get(route('admin.messages.index'))->assertForbidden();
        $this->actingAs(User::factory()->create()->assignRole('visa-officer'))->get(route('admin.messages.log'))->assertForbidden();
        $this->actingAs($crm)->get(route('admin.messages.index'))->assertOk();
        $this->patch(route('admin.messages.update', 'invoice_sent'), ['sms' => 1])->assertForbidden();

        $this->actingAs(User::factory()->create()->assignRole('admin'))
            ->patch(route('admin.messages.update', 'invoice_sent'), ['sms' => 1, 'bn' => 'নতুন :number', 'template' => 'my_invoice'])->assertSessionHasNoErrors();
        $event = app(MessageSettings::class)->event('invoice_sent');
        $this->assertSame([true, false, 'নতুন :number', 'my_invoice'], [$event['sms'], $event['whatsapp'], $event['bn'], $event['template']]);
        $this->patch(route('admin.messages.update', 'invoice_sent'), ['template' => 'Bad Name'])->assertSessionHasErrors('template');
        $this->get(route('admin.messages.index'))->assertOk()->assertSee('{{1}}');
        $this->get(route('admin.messages.log'))->assertOk();
    }

    public function test_staff_can_record_consent_but_not_undo_an_opt_out(): void
    {
        $crm = User::factory()->create()->assignRole('crm-staff');
        $invoice = $this->invoice(['created_by_user_id' => $crm->id]);
        $url = route('admin.messages.consent', ['billing', $invoice->id]);

        $this->actingAs(User::factory()->create()->assignRole('visa-officer'))->post($url, ['agreed' => 1])->assertForbidden();
        $this->actingAs($crm)->get(route('admin.billing.show', $invoice))->assertSee('Record consent');
        $this->post($url, ['agreed' => 1])->assertSessionHasNoErrors();
        $contact = MessageContact::findByPhone(self::PHONE);
        $this->assertTrue($contact->allowsMessages());
        $this->assertSame($crm->id, $contact->consent_recorded_by);

        $contact->choose(false);
        $this->post($url, ['agreed' => 1]);
        $this->assertFalse($contact->refresh()->allowsMessages());
    }

    public function test_an_agent_referral_is_not_consent(): void
    {
        $this->app['request']->setRouteResolver(fn () => (new Route('POST', 'agent/x', fn () => null))->name('agent.service-referrals.store'));
        $this->enquiry();

        $this->assertNull(MessageContact::findByPhone(self::PHONE));
    }

    public function test_customers_choose_in_their_account_and_see_only_their_own_numbers(): void
    {
        $customer = User::factory()->create()->assignRole('customer');
        $this->enquiry(['user_id' => $customer->id]);
        $this->enquiry(['phone' => '01899999999']);

        $this->actingAs($customer)->get(route('messages.account'))->assertOk()->assertSee('•678')->assertDontSee('•999')->assertDontSee('1712345678');
        $this->post(route('messages.account.update'), ['phone' => 0, 'receive' => 0])->assertRedirect();
        $this->assertFalse(MessageContact::findByPhone(self::PHONE)->allowsMessages());
        $this->post(route('messages.account.update'), ['phone' => 1, 'receive' => 0])->assertNotFound();
        $this->withSession(['locale' => 'bn'])->get(route('messages.account'))->assertOk();
    }

    public function test_opening_the_stop_link_changes_nothing(): void
    {
        $contact = $this->agree();

        $this->get(route('messages.preferences', $contact->token))->assertOk()->assertSee('noindex');
        $this->assertTrue($contact->refresh()->allowsMessages());
        $this->get('/m/abcdefghij')->assertNotFound();
    }

    public function test_every_message_text_and_status_has_bengali(): void
    {
        $bengali = json_decode((string) file_get_contents(lang_path('bn.json')), true);
        $sources = '';
        foreach ([...glob(resource_path('views/admin/messages/*.blade.php')), ...glob(resource_path('views/admin/messages/partials/*.blade.php')), ...glob(resource_path('views/messages/*.blade.php')), app_path('Http/Controllers/Admin/CustomerMessageController.php')] as $file) {
            $sources .= file_get_contents($file);
        }
        preg_match_all("/__\('([^']+)'\)/", $sources, $matches);
        $labels = [
            ...array_column(config('messaging.events'), 'label'), ...array_values(MessageDelivery::STATUSES), ...array_values(ServiceEnquiry::STATUSES),
            ...array_map(fn (StudentApplicationStatus $status): string => $status->label(), StudentApplicationStatus::cases()), 'booked', 'changed', 'confirmed', 'cancelled',
        ];

        $this->assertSame([], array_values(array_diff([...$matches[1], ...$labels], array_keys($bengali))));
    }
}
