<?php

namespace Tests\Feature;

use App\Enums\BusinessService;
use App\Models\BillingDocument;
use App\Models\Country;
use App\Models\FlightEnquiry;
use App\Models\MoneyReceipt;
use App\Models\PaymentRecord;
use App\Models\ServiceEnquiry;
use App\Models\Student;
use App\Models\User;
use App\Notifications\BillingDocumentSent;
use App\Services\Billing\BillingDesk;
use App\Services\Billing\BillingPdf;
use App\Services\Billing\DocumentNumbers;
use App\Services\Billing\OfficeDate;
use App\Services\Consultancy\StudentApplicationWorkflow;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class BillingDocumentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake(BillingPdf::DISK);
        $this->admin = $this->user('admin');
    }

    private function user(string $role): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }

    private function enquiry(array $attributes = []): ServiceEnquiry
    {
        return ServiceEnquiry::query()->create([
            'reference' => 'EGH-SQ-'.fake()->unique()->numerify('########'), 'service' => BusinessService::TouristVisa, 'route_or_destination' => 'Thailand',
            'travellers' => 2, 'full_name' => 'Karim Uddin', 'email' => 'karim@example.com', 'phone' => '01711111111', 'consented_at' => now(), ...$attributes,
        ]);
    }

    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return [
            'customer_name' => 'Karim Uddin', 'customer_phone' => '01711111111', 'customer_email' => 'karim@example.com',
            'items' => ['lines' => [
                ['description' => 'Visa service', 'quantity' => '3', 'unit_price' => '33.33'],
                ['description' => 'Translation', 'quantity' => '', 'unit_price' => '0.10'],
                ['description' => '', 'quantity' => '1', 'unit_price' => ''],
            ]],
            ...$overrides,
        ];
    }

    public function test_quotation_flow_from_enquiry_to_issued_invoice(): void
    {
        $customer = $this->user('customer');
        $enquiry = $this->enquiry(['user_id' => $customer->id]);
        $source = ['source_type' => 'service_enquiry', 'source_id' => $enquiry->id];

        $this->actingAs($this->admin)->get(route('admin.service-enquiries.show', $enquiry))->assertOk()->assertSee('New quotation');
        $this->get(route('admin.billing.create', ['type' => 'quotations', ...$source]))->assertOk()
            ->assertSee('Karim Uddin')->assertSee('karim@example.com')->assertSee('Tourist Visa – Thailand – '.$enquiry->reference);

        $this->post(route('admin.billing.store', 'quotations'), [...$this->form(['discount' => '10', 'service_charge' => '5.50', 'vat_rate' => '7.5', 'valid_until' => OfficeDate::inDays(3)]), ...$source])->assertRedirect();
        $quotation = BillingDocument::query()->sole();
        $this->assertSame('QT-'.substr(OfficeDate::today(), 0, 4).'-0001', $quotation->number);
        // 99.99 + 0.10 - 10 + 5.50 = 95.59; 7.5% VAT = 7.17
        $this->assertSame(['100.09', '7.17', '102.76'], [$quotation->subtotal, $quotation->vat_amount, $quotation->total]);
        $this->assertSame($customer->id, $quotation->customer_user_id);
        $this->assertCount(2, $quotation->lines);

        $this->post(route('admin.billing.send', $quotation))->assertSessionHasNoErrors();
        $this->assertSame(ServiceEnquiry::STATUS_QUOTATION_SENT, $enquiry->fresh()->status);
        $this->patch(route('admin.billing.update', $quotation), $this->form())->assertSessionHasErrors('document');

        $this->post(route('admin.billing.convert', $quotation))->assertSessionHasNoErrors();
        $this->post(route('admin.billing.convert', $quotation))->assertSessionHasNoErrors();
        $invoice = BillingDocument::query()->invoices()->sole();
        $this->assertSame(BillingDocument::ACCEPTED, $quotation->fresh()->status);
        $this->assertNull($invoice->number);
        $this->assertSame(['102.76', 'Karim Uddin'], [$invoice->total, $invoice->customer_name]);
        $this->assertTrue($invoice->source->is($enquiry));

        $this->post(route('admin.billing.issue', $invoice))->assertSessionHasNoErrors();
        $this->assertSame('INV-'.substr(OfficeDate::today(), 0, 4).'-0001', $invoice->fresh()->number);
        $this->get(route('admin.billing.show', $invoice))->assertOk()->assertSee('BDT 102.76');
        $this->get(route('admin.billing.index', 'invoices'))->assertOk()->assertSee($invoice->fresh()->number);
        $this->assertDatabaseHas('activity_logs', ['action' => 'invoice.issued', 'subject_id' => $invoice->id]);
    }

    public function test_an_issued_invoice_cannot_change_and_is_corrected_by_reissuing(): void
    {
        $desk = app(BillingDesk::class);
        $invoice = $desk->create(BillingDocument::INVOICE, ['customer_name' => 'Walk In', 'customer_phone' => '017', 'due_date' => '2026-01-10', 'lines' => [['description' => 'Fee', 'quantity' => '1', 'unit_price' => '500']]], null, $this->admin);
        $desk->issue($invoice, $this->admin);
        $payment = PaymentRecord::query()->forceCreate(['reference' => 'P1', 'payable_type' => $invoice->getMorphClass(), 'payable_id' => $invoice->id, 'invoice_id' => $invoice->id, 'amount' => 200, 'currency' => 'BDT', 'method' => 'cash', 'paid_on' => '2026-01-02', 'purpose' => 'Fee', 'status' => 'verified']);

        $this->actingAs($this->admin)->patch(route('admin.billing.update', $invoice), $this->form())->assertSessionHasErrors('document');
        $this->get(route('admin.billing.edit', $invoice))->assertRedirect(route('admin.billing.show', $invoice));
        $this->assertSame('500.00', $invoice->fresh()->total);
        $this->post(route('admin.billing.issue', $invoice))->assertSessionHasErrors('document');

        $this->post(route('admin.billing.cancel', $invoice), ['reissue' => 1])->assertSessionHasErrors('cancel_reason');
        $this->post(route('admin.billing.cancel', $invoice), ['reissue' => 1, 'cancel_reason' => 'Wrong amount typed'])->assertRedirect();
        $copy = BillingDocument::query()->where('replaces_id', $invoice->id)->sole();
        $this->assertSame([BillingDocument::CANCELLED, 'Wrong amount typed'], [$invoice->fresh()->status, $invoice->fresh()->cancel_reason]);
        $this->assertSame([BillingDocument::DRAFT, null, '500.00'], [$copy->status, $copy->number, $copy->total]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'invoice.cancelled', 'subject_id' => $invoice->id]);

        $this->post(route('admin.billing.issue', $copy))->assertSessionHasNoErrors();
        $this->assertNotSame($invoice->fresh()->number, $copy->fresh()->number);
        $this->assertSame($copy->id, $payment->fresh()->invoice_id);
    }

    public function test_numbers_are_continuous_and_a_failed_save_gives_the_number_back(): void
    {
        $numbers = app(DocumentNumbers::class);
        $year = substr(OfficeDate::today(), 0, 4);
        $this->assertSame("INV-$year-0001", DB::transaction(fn () => $numbers->next('INV')));
        try {
            DB::transaction(function () use ($numbers): void {
                $numbers->next('INV');
                throw new LogicException('save failed');
            });
        } catch (LogicException) {
        }
        $this->assertSame("INV-$year-0002", DB::transaction(fn () => $numbers->next('INV')));
        $this->assertSame("QT-$year-0001", DB::transaction(fn () => $numbers->next('QT')));

        $this->travelTo('2027-12-31 18:30:00');
        $this->assertSame('INV-2028-0001', DB::transaction(fn () => $numbers->next('INV')), 'The year follows the office clock in Dhaka.');
    }

    public function test_invalid_money_and_empty_documents_are_refused(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.billing.store', 'invoices'), $this->form(['discount' => '500']))->assertSessionHasErrors('discount');
        $this->post(route('admin.billing.store', 'invoices'), $this->form(['items' => ['lines' => []]]))->assertSessionHasErrors('lines');
        $this->post(route('admin.billing.store', 'invoices'), $this->form(['items' => ['lines' => [['description' => 'x', 'unit_price' => '-5']]]]))->assertSessionHasErrors('lines.0.unit_price');
        $this->post(route('admin.billing.store', 'invoices'), $this->form(['items' => ['lines' => [['description' => 'x', 'unit_price' => '1.234']]]]))->assertSessionHasErrors('lines.0.unit_price');
        $this->assertSame(0, BillingDocument::query()->count());
    }

    public function test_sent_quotations_expire_and_cannot_be_accepted_or_invoiced(): void
    {
        $old = BillingDocument::factory()->quotation()->create(['valid_until' => OfficeDate::inDays(-1)]);
        $current = BillingDocument::factory()->quotation()->create(['valid_until' => OfficeDate::today()]);

        $this->actingAs($this->admin)->post(route('admin.billing.convert', $old))->assertSessionHasErrors('document');
        $this->artisan('app:expire-quotations')->assertSuccessful();
        $this->assertSame(BillingDocument::EXPIRED, $old->fresh()->status);
        $this->assertSame(BillingDocument::SENT, $current->fresh()->status);
    }

    public function test_documents_can_be_made_for_applications_and_flight_enquiries(): void
    {
        $this->seed(CountrySeeder::class);
        $student = Student::query()->create(['first_name' => 'Rima', 'last_name' => 'Akter', 'email' => 'rima@example.com', 'reference_code' => 'EGH-ST-1', 'status' => 'active']);
        $application = app(StudentApplicationWorkflow::class)->open($student, ['destination_country_id' => (int) Country::query()->value('id')], $this->admin);
        $flight = FlightEnquiry::query()->forceCreate(['reference' => 'EGH-FQ-1', 'origin' => 'DAC', 'destination' => 'KUL', 'departure_date' => '2027-01-10', 'trip_type' => 'one_way', 'adults' => 1, 'children' => 0, 'infants' => 0, 'cabin_class' => 'economy', 'contact_name' => 'Jamal', 'contact_email' => 'jamal@example.com', 'contact_phone' => '018', 'quoted_total_bdt' => '45000.00', 'user_id' => $this->user('customer')->id]);

        $this->actingAs($this->admin)->get(route('admin.billing.create', ['type' => 'invoices', 'source_type' => 'student_application', 'source_id' => $application->id]))->assertOk()->assertSee('Rima Akter')->assertSee($application->reference);
        $this->get(route('admin.billing.create', ['type' => 'invoices', 'source_type' => 'flight_enquiry', 'source_id' => $flight->id]))->assertOk()->assertSee('Jamal')->assertSee('45000.00');
        $this->get(route('admin.student-applications.show', $application))->assertOk()->assertSee('Quotations and invoices');
        $this->get(route('admin.flight-enquiries.show', $flight))->assertOk()->assertSee('Quotations and invoices');
    }

    public function test_only_staff_with_access_see_a_document(): void
    {
        $own = BillingDocument::factory()->create();
        $consultant = $this->user('admission-consultant');

        $this->get(route('admin.billing.index', 'invoices'))->assertRedirect(route('login'));
        foreach (['content-editor', 'customer', 'visa-officer'] as $role) {
            $this->actingAs($this->user($role))->get(route('admin.billing.index', 'invoices'))->assertForbidden();
        }
        $this->actingAs($consultant)->get(route('admin.billing.index', 'invoices'))->assertOk()->assertDontSee($own->number);
        $this->get(route('admin.billing.show', $own))->assertForbidden();
        $this->get(route('admin.billing.pdf', $own))->assertForbidden();
        $this->post(route('admin.billing.email', $own))->assertForbidden();
        $this->post(route('admin.billing.store', 'invoices'), $this->form())->assertRedirect();
        $made = BillingDocument::query()->latest('id')->first();
        $this->get(route('admin.billing.show', $made))->assertOk();
        $this->post(route('admin.billing.cancel', $made), ['cancel_reason' => 'Not allowed'])->assertForbidden();
        // Service enquiries are outside a consultant's job.
        $this->post(route('admin.billing.store', 'invoices'), [...$this->form(), 'source_type' => 'service_enquiry', 'source_id' => $this->enquiry()->id])->assertForbidden();
    }

    public function test_customers_see_only_their_own_documents_and_never_drafts(): void
    {
        $customer = $this->user('customer');
        $mine = BillingDocument::factory()->quotation()->create(['customer_user_id' => $customer->id]);
        $byEmail = BillingDocument::factory()->create(['customer_email' => strtolower($customer->email)]);
        $draft = BillingDocument::factory()->draft()->create(['customer_user_id' => $customer->id, 'customer_name' => 'Secret draft']);
        $other = BillingDocument::factory()->create();

        $this->get(route('billing.index'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('billing.index'))->assertOk()->assertSee($mine->number)->assertSee($byEmail->number)->assertDontSee($other->number);
        $this->get(route('billing.show', $mine->id))->assertOk()->assertSee('Accept this quotation');
        $this->assertStringStartsWith('%PDF', $this->get(route('billing.pdf', $mine->id))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent());
        foreach ([$draft, $other] as $hidden) {
            $this->get(route('billing.show', $hidden->id))->assertNotFound();
            $this->get(route('billing.pdf', $hidden->id))->assertNotFound();
        }
        $this->post(route('billing.accept', $mine->id))->assertSessionHasNoErrors();
        $this->assertSame(BillingDocument::ACCEPTED, $mine->fresh()->status);
        $this->get(route('billing.index', ['lang' => 'bn']))->assertOk()->assertSee('আমার বিল');
    }

    public function test_pdf_is_kept_privately_and_emailed_in_the_document_language(): void
    {
        Notification::fake();
        $invoice = BillingDocument::factory()->create(['customer_email' => 'buyer@example.com', 'locale' => 'bn', 'customer_name' => 'রিমা আক্তার']);

        $first = $this->actingAs($this->admin)->get(route('admin.billing.pdf', ['document' => $invoice, 'download' => 1]))->assertOk();
        $this->assertStringContainsString('attachment; filename="'.$invoice->number.'.pdf"', (string) $first->headers->get('Content-Disposition'));
        $path = $invoice->fresh()->pdf_path;
        Storage::disk(BillingPdf::DISK)->assertExists($path);
        $this->assertSame($first->getContent(), $this->get(route('admin.billing.pdf', $invoice))->getContent(), 'The same file is served again.');
        $this->assertStringStartsWith(str_replace('\\', '/', storage_path('app/private')), str_replace('\\', '/', (string) config('filesystems.disks.billing_documents.root')));

        $this->post(route('admin.billing.email', $invoice))->assertSessionHasNoErrors();
        Notification::assertSentOnDemand(BillingDocumentSent::class, function (BillingDocumentSent $notification, array $channels, object $notifiable) use ($invoice): bool {
            app()->setLocale('bn');
            $mail = $notification->toMail($notifiable);
            app()->setLocale('en');

            return $notification->locale === 'bn' && str_contains($mail->subject, 'ইনভয়েস '.$invoice->number)
                && $mail->rawAttachments[0]['name'] === $invoice->number.'.pdf' && str_starts_with($mail->rawAttachments[0]['data'], '%PDF');
        });
    }

    public function test_verified_payment_gets_one_money_receipt(): void
    {
        $enquiry = $this->enquiry(['user_id' => ($customer = $this->user('customer'))->id]);
        $invoice = BillingDocument::factory()->create(['customer_user_id' => $customer->id]);
        $payment = PaymentRecord::query()->create(['reference' => 'EGH-PAY-1', 'payable_type' => $enquiry->getMorphClass(), 'payable_id' => $enquiry->id, 'amount' => '1500.00', 'currency' => 'BDT', 'method' => 'cash', 'paid_on' => '2026-12-01', 'purpose' => 'Visa fee', 'recorded_by_user_id' => $this->user('admin')->id, 'invoice_id' => $invoice->id]);

        $this->actingAs($this->admin)->get(route('admin.payments.money-receipt.show', $payment))->assertNotFound();
        $this->post(route('admin.payments.money-receipt.store', $payment))->assertSessionHasErrors('status');
        $this->patch(route('admin.payments.verify', $payment), ['status' => 'verified'])->assertSessionHasNoErrors();
        $receipt = MoneyReceipt::query()->sole();
        $this->assertSame(['MR-'.substr(OfficeDate::today(), 0, 4).'-0001', '1500.00', $invoice->number], [$receipt->number, $receipt->amount, $receipt->invoice_number]);
        $this->post(route('admin.payments.money-receipt.store', $payment))->assertSessionHasNoErrors();
        $this->assertSame(1, MoneyReceipt::query()->count());

        $this->get(route('admin.payments.show', $payment))->assertOk()->assertSee($receipt->number);
        $this->assertStringStartsWith('%PDF', $this->get(route('admin.payments.money-receipt.show', $payment))->assertOk()->getContent());
        $this->actingAs($customer)->get(route('billing.show', $invoice->id))->assertOk()->assertSee($receipt->number);
        $this->get(route('billing.receipt', ['document' => $invoice->id, 'payment' => $payment->id]))->assertOk();
        $this->actingAs($this->user('customer'))->get(route('billing.receipt', ['document' => $invoice->id, 'payment' => $payment->id]))->assertNotFound();
    }

    public function test_every_finance_page_text_has_bengali(): void
    {
        $bengali = json_decode((string) file_get_contents(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);
        $files = [...glob(resource_path('views/admin/{billing,dues,refunds,online-payments}/*.blade.php'), GLOB_BRACE), ...glob(resource_path('views/admin/billing/partials/*.blade.php')), ...glob(app_path('Services/Billing/*.php')), app_path('Http/Controllers/Admin/BillingDocumentController.php'), app_path('Notifications/BillingDocumentSent.php'), ...glob(app_path('Services/Payments/*.php')), app_path('Http/Controllers/Admin/OnlinePaymentController.php'), app_path('Http/Controllers/Admin/RefundController.php'), app_path('Http/Controllers/Admin/DuesController.php')];
        $missing = [];
        foreach ($files as $file) {
            preg_match_all('/__\(\'((?:[^\'\\\\]|\\\\.)*)\'/', (string) file_get_contents($file), $matches);
            $missing = [...$missing, ...array_filter($matches[1], fn (string $key): bool => ! isset($bengali[stripslashes($key)]))];
        }

        $this->assertSame([], [...$missing, ...array_filter(BillingDocument::STATUSES, fn (string $label): bool => ! isset($bengali[$label]))]);
    }

    public function test_staff_pages_show_the_office_clock(): void
    {
        $this->assertSame('25 Dec 2026 01:58', OfficeDate::time(Carbon::parse('2026-12-24 19:58', 'UTC')));
    }
}
