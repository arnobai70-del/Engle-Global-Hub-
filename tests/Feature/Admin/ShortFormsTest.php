<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentType;
use App\Models\Affiliate;
use App\Models\ContentEntry;
use App\Models\Country;
use App\Models\Destination;
use App\Models\MediaAsset;
use App\Models\Offer;
use App\Models\Student;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ShortFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    public function test_an_faq_needs_only_a_question_and_an_answer(): void
    {
        $this->actingAs($this->user('content-editor'));
        $this->get(route('admin.content.create', ['type' => 'faq']))->assertOk()
            ->assertSee('name="title"', false)->assertSee('name="body"', false)
            ->assertDontSee('name="summary"', false)->assertDontSee('name="contact_phone"', false)->assertDontSee('name="seo_title"', false);

        $this->post(route('admin.content.store'), ['type' => 'faq', 'title' => 'Is the first meeting free?', 'body' => 'Yes.', 'is_published' => '1'])
            ->assertSessionHasNoErrors();
        $faq = ContentEntry::query()->sole();
        $this->assertSame([ContentEntry::STATUS_PUBLISHED, 'is-the-first-meeting-free'], [$faq->status, $faq->slug]);
        $this->get(route('support'))->assertSee('Is the first meeting free?');

        $this->post(route('admin.content.store'), ['type' => 'faq', 'title' => 'Is the first meeting free?', 'body' => 'Again.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('content_entries', ['slug' => 'is-the-first-meeting-free-2', 'status' => ContentEntry::STATUS_DRAFT]);
    }

    public function test_publishing_from_the_form_keeps_the_text_and_lists_what_is_missing(): void
    {
        $this->actingAs($this->user('content-editor'));

        $this->post(route('admin.content.store'), ['type' => 'guide', 'title' => 'Fees', 'summary' => 'About fees.', 'is_published' => '1'])->assertSessionHasErrors('status');
        $guide = ContentEntry::query()->sole();
        $this->assertSame(ContentEntry::STATUS_DRAFT, $guide->status);
        $this->patch(route('admin.content.update', $guide), ['title' => 'Fees', 'summary' => 'About fees.', 'source_urls_text' => 'https://www.moe.gov.sg/', 'is_published' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(ContentEntry::STATUS_PUBLISHED, $guide->refresh()->status);

        foreach ([ContentType::SuccessStory, ContentType::CompanyProfile] as $type) {
            $this->post(route('admin.content.store'), ['type' => $type->value, 'title' => 'Name', 'summary' => 'Text.', 'is_published' => '1'])->assertSessionHasErrors('status');
        }
        $this->assertSame(2, ContentEntry::query()->where('status', ContentEntry::STATUS_DRAFT)->count());
    }

    public function test_drafts_need_only_the_name_and_the_system_fills_in_the_rest(): void
    {
        $this->actingAs($this->user('admin'));
        $country = Country::query()->create(['iso2' => 'BD', 'iso3' => 'BGD', 'name' => 'Bangladesh', 'phone_code' => '880', 'is_active' => true]);

        $this->post(route('admin.offers.store'), ['title' => 'Winter offer', 'sort_order' => 1, 'is_published' => '0'])->assertSessionHasNoErrors();
        $this->post(route('admin.offers.store'), ['title' => 'Second offer', 'sort_order' => 1, 'is_published' => '1'])->assertSessionHasErrors('summary');
        $this->assertSame('winter-offer', Offer::query()->sole()->slug);

        $this->post(route('admin.destinations.store'), ['name' => 'Bandarban', 'country_id' => $country->id, 'cover_image' => UploadedFile::fake()->image('hill.jpg')])->assertSessionHasNoErrors();
        $this->assertSame(['bandarban', 'Bandarban', false], array_values(Destination::query()->sole()->only(['slug', 'cover_image_alt', 'is_published'])));

        $this->post(route('admin.affiliates.store'), ['name' => 'Rahim Uddin', 'email' => 'rahim@example.test', 'status' => 'pending'])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('RAHIM-', Affiliate::query()->sole()->referral_code);
        $this->post(route('admin.students.store'), ['first_name' => 'Karim', 'last_name' => 'Ali', 'email' => 'karim@example.test', 'status' => 'active'])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('EGH-ST-', Student::query()->sole()->reference_code);
    }

    public function test_an_error_in_a_closed_group_opens_it_and_typed_text_stays(): void
    {
        $this->actingAs($this->user('admin'));
        $page = $this->from(route('admin.offers.create'))->followingRedirects()->post(route('admin.offers.store'), [
            'title' => 'Typed title', 'sort_order' => 1, 'valid_from' => '2027-02-01', 'valid_until' => '2027-01-01', 'terms' => str_repeat('a', 5001),
        ]);

        $page->assertOk()->assertSee('Not saved yet. Please correct this:')->assertSee('value="Typed title"', false);
        $this->assertMatchesRegularExpression('/<details class="admin-group"\s+open\s*>\s*<summary><strong>More options/', $page->getContent());
    }

    public function test_a_photo_from_the_library_is_copied_and_the_picker_is_guarded(): void
    {
        $this->actingAs($this->user('admin'));
        Storage::disk('public')->put('media/sea.jpg', 'x');
        $asset = MediaAsset::query()->create(['collection' => 'general', 'path' => 'media/sea.jpg', 'original_name' => 'sea.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1, 'alt_text' => 'Blue sea', 'is_published' => false, 'sort_order' => 1]);

        $this->getJson(route('admin.media.picker', ['search' => 'blue']))->assertOk()->assertJsonPath('photos.0.id', $asset->id);
        $this->getJson(route('admin.media.picker', ['search' => 'forest']))->assertOk()->assertJsonCount(0, 'photos');
        $this->post(route('admin.tour-packages.store'), ['title' => 'Sea trip', 'destination' => 'Kuakata', 'days' => 2, 'cover_image_library' => $asset->id])->assertSessionHasNoErrors();
        $package = TourPackage::query()->sole();
        $this->assertNotSame('media/sea.jpg', $package->cover_image_path);
        Storage::disk('public')->assertExists($package->cover_image_path);

        $this->actingAs($this->user('customer'))->getJson(route('admin.media.picker'))->assertForbidden();
    }

    public function test_quick_edit_changes_price_order_and_state_with_the_same_publishing_rules(): void
    {
        $this->actingAs($this->user('admin'));
        $package = TourPackage::factory()->create(['is_published' => false, 'price_adult' => null, 'summary' => 'Two days by the sea.']);

        $this->patch(route('admin.quick.update', ['tour-package', $package->id]), ['on' => 1])->assertSessionHasErrors('quick');
        $this->patch(route('admin.quick.update', ['tour-package', $package->id]), ['price' => '5500', 'order' => 7])->assertSessionHasNoErrors();
        $this->patch(route('admin.quick.update', ['tour-package', $package->id]), ['on' => 1])->assertSessionHasNoErrors();
        $package->refresh();
        $this->assertSame([true, 7, 5500.0], [$package->is_published, (int) $package->sort_order, (float) $package->price_adult]);
        $this->patch(route('admin.quick.update', ['tour-package', $package->id]), ['price' => null])->assertSessionHasErrors('quick');

        $story = ContentEntry::query()->forceCreate(['type' => 'success_story', 'slug' => 's', 'title' => 'Story', 'summary' => 'Good', 'status' => 'draft']);
        $this->patch(route('admin.quick.update', ['content', $story->id]), ['on' => 1])->assertSessionHasErrors('status');
        $this->assertSame('draft', $story->refresh()->status);
    }

    public function test_duplicate_makes_an_unpublished_copy(): void
    {
        $this->actingAs($this->user('admin'));
        Storage::disk('public')->put('destinations/a.jpg', 'x');
        $country = Country::query()->create(['iso2' => 'BD', 'iso3' => 'BGD', 'name' => 'Bangladesh', 'phone_code' => '880', 'is_active' => true]);
        $place = Destination::query()->forceCreate(['country_id' => $country->id, 'name' => 'Sylhet', 'slug' => 'sylhet', 'summary' => 'Tea.', 'is_published' => true, 'cover_image_path' => 'destinations/a.jpg']);
        $offer = Offer::query()->create(['title' => 'Offer', 'slug' => 'offer', 'summary' => 'Text', 'is_published' => true, 'sort_order' => 1]);
        $faq = ContentEntry::query()->forceCreate(['type' => 'faq', 'slug' => 'q', 'title' => 'Question', 'body' => 'Answer', 'status' => 'published']);

        $this->post(route('admin.quick.duplicate', ['destination', $place->id]))->assertRedirect();
        $copy = Destination::query()->latest('id')->first();
        $this->assertSame(['Sylhet (copy)', 'sylhet-copy', false], [$copy->name, $copy->slug, $copy->is_published]);
        $this->assertNotSame('destinations/a.jpg', $copy->cover_image_path);
        $this->post(route('admin.quick.duplicate', ['offer', $offer->id]))->assertRedirect();
        $this->assertDatabaseHas('offers', ['slug' => 'offer-copy', 'is_published' => false]);
        $this->post(route('admin.quick.duplicate', ['content', $faq->id]))->assertRedirect();
        $this->assertDatabaseHas('content_entries', ['slug' => 'question-copy', 'body' => 'Answer', 'status' => 'draft']);
        $this->post(route('admin.quick.duplicate', ['team-member', 1]))->assertNotFound();
    }

    public function test_one_section_of_the_business_facts_or_homepage_saves_without_touching_the_others(): void
    {
        $settings = app(SettingService::class);
        $settings->set('facts', 'founded_year', '2019');
        $settings->set('contact', 'phone', '+8801711111111');
        $this->actingAs($this->user('super-admin'));

        $this->patch(route('admin.facts.update'), ['_form' => 'contact', 'office_hours' => 'Sat to Thu'])->assertRedirect(route('admin.facts.edit').'#contact');
        $this->patch(route('admin.homepage.settings.update'), ['_form' => 'social', 'facebook_url' => 'https://www.facebook.com/example'])->assertSessionHasNoErrors();

        $this->assertSame(['2019', 'Sat to Thu', '+8801711111111'], [$settings->get('facts', 'founded_year'), $settings->get('facts', 'office_hours'), $settings->get('contact', 'phone')]);
    }

    public function test_a_category_needs_only_a_name(): void
    {
        $this->actingAs($this->user('super-admin'));
        $this->postJson(route('admin.master-data.categories.store'), ['name' => 'Group travel'])->assertCreated()->assertJsonPath('data.slug', 'group-travel');
    }

    public function test_quick_edit_needs_the_permission_of_the_list(): void
    {
        $offer = Offer::query()->create(['title' => 'Offer', 'slug' => 'offer', 'summary' => 'Text', 'is_published' => true, 'sort_order' => 1]);
        foreach (['finance', 'crm-staff', 'customer'] as $role) {
            $this->actingAs($this->user($role));
            $this->patch(route('admin.quick.update', ['offer', $offer->id]), ['on' => 0])->assertForbidden();
            $this->post(route('admin.quick.duplicate', ['offer', $offer->id]))->assertForbidden();
        }
        $this->actingAs($this->user('admin'))->patch(route('admin.quick.update', ['user', 1]), ['on' => 0])->assertNotFound();
        $this->assertTrue($offer->refresh()->is_published);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
