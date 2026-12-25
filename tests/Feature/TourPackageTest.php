<?php

namespace Tests\Feature;

use App\Models\BillingDocument;
use App\Models\ServiceEnquiry;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\Billing\OfficeDate;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TourPackageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
        Notification::fake();
    }

    private function user(string $role): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }

    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return [
            'title' => 'Test Hills Tour', 'destination' => 'Test Hills', 'days' => '3', 'price_adult' => '12500.50', 'summary' => 'Three calm days.',
            'items' => ['days' => [['title' => 'Arrival', 'description' => 'Check in.'], ['title' => 'Walk'], ['title' => '', 'description' => '']]],
            ...$overrides,
        ];
    }

    /** @return array<string, mixed> */
    private function enquiry(array $overrides = []): array
    {
        return ['full_name' => 'Karim Uddin', 'phone' => '01711111111', 'email' => 'karim@example.com', 'adults' => '2', 'children' => '1', 'consent' => '1', ...$overrides];
    }

    public function test_staff_create_a_draft_then_publish_it(): void
    {
        $this->actingAs($this->user('crm-staff'))->post(route('admin.tour-packages.store'), $this->form(['cover_image' => UploadedFile::fake()->image('cover.jpg', 800, 500)]))
            ->assertSessionHasNoErrors();
        $package = TourPackage::query()->sole();

        $this->assertSame(['test-hills-tour', 2, '12500.50', false], [$package->slug, $package->nights, $package->price_adult, $package->is_published]);
        $this->assertSame(['Arrival', 'Walk'], $package->planDays->pluck('title')->all());
        Storage::disk('public')->assertExists($package->cover_image_path);
        $this->get(route('tour-packages.show', $package->slug))->assertNotFound();
        $this->get(route('admin.tour-packages.preview', $package))->assertOk()->assertSee('Arrival')->assertSee('noindex,nofollow', false);

        $this->patch(route('admin.tour-packages.update', $package), $this->form(['title' => 'New name', 'publish' => '1']))->assertSessionHasNoErrors();
        $this->assertTrue($package->refresh()->is_published);
        $this->assertSame('test-hills-tour', $package->slug);
        $this->get(route('tour-packages.show', $package->slug))->assertOk()->assertSee('New name')->assertSee('BDT 12,500.50');
        $this->assertDatabaseHas('activity_logs', ['action' => 'tour-package.updated']);
    }

    public function test_days_are_saved_in_the_order_of_the_form_and_removed_days_go_away(): void
    {
        $this->actingAs($this->user('admin'));
        $package = TourPackage::factory()->create();
        $package->planDays()->createMany([['position' => 1, 'title' => 'A'], ['position' => 2, 'title' => 'B'], ['position' => 3, 'title' => 'C']]);

        $this->patch(route('admin.tour-packages.update', $package), $this->form(['items' => ['days' => [2 => ['title' => 'C'], 0 => ['title' => 'A']]]]))->assertSessionHasNoErrors();

        $this->assertSame([1 => 'C', 2 => 'A'], $package->planDays()->pluck('title', 'position')->all());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidForms(): array
    {
        return [
            'more plan days than package days' => [['days' => '1'], 'plan'],
            'day without a title' => [['items' => ['days' => [['description' => 'Text only']]]], 'plan.0.title'],
            'publishing without a price' => [['price_adult' => '', 'publish' => '1'], 'price_adult'],
            'publishing without a summary' => [['summary' => '', 'publish' => '1'], 'summary'],
            'price with three decimals' => [['price_adult' => '10.005'], 'price_adult'],
            'bad departure date' => [['items' => ['departures' => [['date' => 'soon']]]], 'departure_dates.0'],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidForms')]
    public function test_wrong_input_is_refused(array $overrides, string $field): void
    {
        $this->actingAs($this->user('admin'))->post(route('admin.tour-packages.store'), $this->form($overrides))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('tour_packages', 0);
    }

    public function test_photos_can_be_added_and_removed_but_only_real_pictures(): void
    {
        $this->actingAs($this->user('admin'));
        $package = TourPackage::factory()->create();
        $this->patch(route('admin.tour-packages.update', $package), $this->form(['gallery_images' => [UploadedFile::fake()->create('shell.php', 5, 'text/x-php')]]))
            ->assertSessionHasErrors('gallery_images.0');

        $this->patch(route('admin.tour-packages.update', $package), $this->form(['gallery_images' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')]]))->assertSessionHasNoErrors();
        [$first, $second] = $package->images()->get()->all();
        $this->patch(route('admin.tour-packages.update', $package), $this->form(['remove_images' => [$first->id]]))->assertSessionHasNoErrors();

        $this->assertSame([$second->id], $package->images()->pluck('id')->all());
        Storage::disk('public')->assertMissing($first->path);
        Storage::disk('public')->assertExists($second->path);
    }

    public function test_duplicate_copies_everything_as_an_independent_draft(): void
    {
        Storage::disk('public')->put('tour-packages/cover.jpg', 'cover');
        Storage::disk('public')->put('tour-packages/one.jpg', 'one');
        $package = TourPackage::factory()->published()->create(['title' => 'Test Hills Tour', 'slug' => 'test-hills-tour', 'included' => "Hotel\nBreakfast", 'price_child' => '5000.00', 'departure_dates' => ['2030-01-05']]);
        $package->forceFill(['cover_image_path' => 'tour-packages/cover.jpg'])->save();
        $package->planDays()->create(['position' => 1, 'title' => 'Arrival', 'title_bn' => 'পৌঁছানো']);
        $package->images()->create(['path' => 'tour-packages/one.jpg', 'alt_text' => 'Hills']);

        $this->actingAs($this->user('admin'))->post(route('admin.tour-packages.duplicate', $package))->assertSessionHasNoErrors();
        $copy = TourPackage::query()->whereKeyNot($package->id)->sole();

        $this->assertSame(['Test Hills Tour (copy)', 'test-hills-tour-copy', false, "Hotel\nBreakfast", '5000.00', ['2030-01-05']], [$copy->title, $copy->slug, $copy->is_published, $copy->included, $copy->price_child, $copy->departure_dates]);
        $this->assertSame(['পৌঁছানো'], $copy->planDays->pluck('title_bn')->all());

        $this->delete(route('admin.tour-packages.destroy', $package));
        Storage::disk('public')->assertMissing('tour-packages/cover.jpg');
        $this->assertSame('cover', Storage::disk('public')->get($copy->cover_image_path));
        $this->assertSame('one', Storage::disk('public')->get($copy->images->sole()->path));
    }

    public function test_only_staff_with_the_permission_get_in(): void
    {
        $package = TourPackage::factory()->create();
        $this->get(route('admin.tour-packages.index'))->assertRedirect(route('login'));
        $this->actingAs($this->user('customer'))->get(route('admin.tour-packages.index'))->assertForbidden();
        $this->actingAs($this->user('visa-officer'))->get(route('admin.tour-packages.preview', $package))->assertForbidden();

        $this->actingAs($this->user('seo-manager'))->get(route('admin.tour-packages.index'))->assertOk()->assertSee($package->title)->assertDontSee(route('admin.tour-packages.create'));
        $this->get(route('admin.tour-packages.edit', $package))->assertForbidden();
        $this->post(route('admin.tour-packages.store'), $this->form())->assertForbidden();
        $this->post(route('admin.tour-packages.duplicate', $package))->assertForbidden();
        $this->delete(route('admin.tour-packages.destroy', $package))->assertForbidden();
        $this->assertDatabaseCount('tour_packages', 1);

        $this->actingAs($this->user('content-editor'))->get(route('admin.tour-packages.edit', $package))->assertOk();
        $this->get(route('admin.tour-packages.create'))->assertOk();
    }

    public function test_filters_and_hidden_drafts(): void
    {
        TourPackage::factory()->published()->create(['title' => 'Cheap Short', 'destination' => 'Aland', 'days' => 2, 'price_adult' => '5000.00']);
        TourPackage::factory()->published()->create(['title' => 'Dear Long', 'destination' => 'Bland', 'days' => 9, 'price_adult' => '90000.00']);
        TourPackage::factory()->create(['title' => 'Secret Draft', 'destination' => 'Cland', 'slug' => 'secret-draft']);

        $this->get(route('tour-packages.index'))->assertOk()->assertSee('Cheap Short')->assertSee('Dear Long')->assertDontSee('Secret Draft')->assertDontSee('Cland');
        foreach ([['destination' => 'Aland'], ['length' => 'short'], ['max_price' => '5000']] as $filter) {
            $this->get(route('tour-packages.index', $filter))->assertOk()->assertSee('Cheap Short')->assertDontSee('Dear Long')->assertSee('noindex,follow', false);
        }
        $this->get(route('tour-packages.index', ['destination' => ['x'], 'length' => 'zzz', 'max_price' => '-1']))->assertOk()->assertSee('Dear Long');

        $this->get(route('search', ['q' => 'Secret']))->assertOk()->assertDontSee('secret-draft');
        $this->get(route('search', ['q' => 'Cheap']))->assertOk()->assertSee('Cheap Short');
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('tour-packages.index'))->assertDontSee('secret-draft');
        $this->post(route('tour-packages.enquire', 'secret-draft'), $this->enquiry())->assertNotFound();
    }

    public function test_menu_and_sitemap_hide_the_page_until_something_is_published(): void
    {
        $this->seed(MenuSeeder::class);
        $package = TourPackage::factory()->create();
        $this->get(route('home'))->assertOk()->assertDontSee(route('tour-packages.index'));
        $this->get('/sitemap.xml')->assertDontSee('tour-packages');
        $this->get(route('tour-packages.index'))->assertOk()->assertSee('Our packages are being prepared');

        $package->forceFill(['is_published' => true])->save();
        $this->get(route('home'))->assertSee(route('tour-packages.index'));
        $this->get(route('services.show', 'holiday-packages'))->assertSee('Ready-made tour packages');
    }

    public function test_a_request_keeps_the_price_of_that_moment_and_becomes_a_quotation_in_one_click(): void
    {
        $package = TourPackage::factory()->published()->create(['title' => 'Test Hills Tour', 'slug' => 'test-hills', 'price_adult' => '12500.50', 'price_child' => '8000.00']);
        $date = OfficeDate::inDays(30);
        $this->post(route('tour-packages.enquire', 'test-hills'), $this->enquiry(['travel_date' => $date, 'package_price_adult' => '1', 'price_adult' => '1']))
            ->assertRedirect(route('tour-packages.show', 'test-hills').'#book')->assertSessionHas('lead_reference');
        $enquiry = ServiceEnquiry::query()->sole();
        $package->forceFill(['price_adult' => '99999.00', 'title' => 'Renamed'])->save();

        $this->assertSame([$package->id, 'Test Hills Tour', '12500.50', '8000.00', 2, 1, 3, 'new'], [
            $enquiry->tour_package_id, $enquiry->package_title, $enquiry->package_price_adult, $enquiry->package_price_child,
            $enquiry->package_adults, $enquiry->package_children, $enquiry->travellers, $enquiry->status,
        ]);

        $this->actingAs($this->user('admin'))->get(route('admin.service-enquiries.show', $enquiry))->assertOk()->assertSee('Test Hills Tour')->assertSee('Make quotation');
        $source = ['source_type' => 'service_enquiry', 'source_id' => $enquiry->id];
        $this->post(route('admin.billing.quick', 'quotations'), $source)->assertSessionHasNoErrors();
        $this->post(route('admin.billing.quick', 'quotations'), $source);

        $quotation = BillingDocument::query()->sole();
        $this->assertSame(['33001.00', 'Karim Uddin', BillingDocument::DRAFT], [$quotation->total, $quotation->customer_name, $quotation->status]);
        $this->assertSame(['2.00', '1.00'], $quotation->lines->pluck('quantity')->all());

        $this->post(route('admin.billing.quick', 'invoices'), $source);
        $this->assertSame(1, BillingDocument::query()->where(['type' => BillingDocument::INVOICE, 'total' => '33001.00'])->count());

        $this->delete(route('admin.tour-packages.destroy', $package));
        $this->assertSame([null, 'Test Hills Tour'], [$enquiry->refresh()->tour_package_id, $enquiry->package_title]);
        $this->get(route('admin.service-enquiries.show', $enquiry))->assertOk()->assertSee('Test Hills Tour');
    }

    public function test_without_a_child_price_staff_fill_in_the_form(): void
    {
        $package = TourPackage::factory()->published()->create();
        $this->post(route('tour-packages.enquire', $package->slug), $this->enquiry())->assertSessionHasNoErrors();
        $enquiry = ServiceEnquiry::query()->sole();
        $source = ['source_type' => 'service_enquiry', 'source_id' => $enquiry->id];

        $this->actingAs($this->user('admin'))->get(route('admin.service-enquiries.show', $enquiry))->assertOk()->assertDontSee('Make quotation')->assertSee('New quotation');
        $this->post(route('admin.billing.quick', 'quotations'), $source)->assertRedirect(route('admin.billing.create', ['type' => 'quotations', ...$source]));
        $this->get(route('admin.billing.create', ['type' => 'quotations', ...$source]))->assertOk()->assertSee('10000.00');
        $this->assertDatabaseCount('billing_documents', 0);

        $this->actingAs($this->user('seo-manager'))->post(route('admin.billing.quick', 'quotations'), $source)->assertForbidden();
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidRequests(): array
    {
        return [
            'date without a departure' => [['travel_date' => '2099-01-02'], 'travel_date'],
            'too many people' => [['adults' => '4', 'children' => '2'], 'adults'],
            'no consent' => [['consent' => null], 'consent'],
            'robot' => [['website' => 'spam'], 'website'],
            'no adult' => [['adults' => '0'], 'adults'],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidRequests')]
    public function test_wrong_requests_are_refused(array $overrides, string $field): void
    {
        $package = TourPackage::factory()->published()->create(['seats' => 5, 'departure_dates' => ['2020-01-01', '2099-01-01']]);
        $this->get(route('tour-packages.show', $package->slug))->assertOk()->assertSee('1 January 2099')->assertDontSee('1 January 2020');

        $this->post(route('tour-packages.enquire', $package->slug), $this->enquiry($overrides))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('service_enquiries', 0);
    }

    public function test_bengali_visitors_see_the_bengali_text(): void
    {
        $package = TourPackage::factory()->published()->create(['title_bn' => 'পাহাড় ভ্রমণ', 'included' => 'Hotel']);
        $this->get(route('tour-packages.show', $package->slug).'?lang=bn')->assertOk()->assertSee('পাহাড় ভ্রমণ')->assertSee('3 দিন / 2 রাত')->assertSee('Hotel');
    }

    public function test_every_package_text_has_bengali(): void
    {
        $sources = '';
        foreach ([...glob(resource_path('views/admin/tour-packages/*.blade.php')), ...glob(resource_path('views/tour-packages/*.blade.php')), resource_path('views/admin/billing/partials/source-panel.blade.php'),
            app_path('Http/Controllers/Admin/TourPackageController.php'), app_path('Http/Requests/Admin/SaveTourPackageRequest.php'), app_path('Http/Requests/StoreTourPackageEnquiryRequest.php')] as $file) {
            $sources .= file_get_contents($file);
        }
        preg_match_all("/__\('([^']+)'[,)]/", $sources, $matches);
        $bengali = json_decode((string) file_get_contents(lang_path('bn.json')), true);

        $this->assertSame([], array_values(array_diff([...$matches[1], ...array_column(TourPackage::LENGTHS, 0)], array_keys($bengali))));
    }
}
