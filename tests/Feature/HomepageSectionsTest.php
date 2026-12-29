<?php

namespace Tests\Feature;

use App\Enums\ContentType;
use App\Models\ContentEntry;
use App\Models\Country;
use App\Models\Destination;
use App\Models\StudyDestination;
use App\Models\TranslationOverride;
use App\Models\User;
use App\Services\Content\PageCatalog;
use App\Services\Content\PageState;
use App\Services\Feature\FeatureManager;
use App\Services\SettingService;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ServiceDestinationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The sections of the approved homepage: shown, hidden while empty, and editable. */
final class HomepageSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    public function test_a_published_study_country_joins_malaysia_and_singapore_with_its_flag(): void
    {
        $this->seed([CountrySeeder::class, ServiceDestinationSeeder::class]);
        $japan = Country::query()->where('iso2', 'JP')->firstOrFail();
        $this->get(route('home'))->assertSeeInOrder(['<h3>Malaysia</h3>', '<h3>Singapore</h3>'], false)->assertDontSee('<h3>Japan</h3>', false);

        StudyDestination::factory()->forCountry($japan)->publishedAndComplete()->create(['name_bn' => 'জাপান']);

        $this->get(route('home'))
            ->assertSee('images/flags/jp.svg', false)
            ->assertSeeInOrder(['<h3>Singapore</h3>', '<h3>Japan</h3>'], false)
            ->assertSee('href="'.route('study-destinations.show', 'japan').'"', false)
            ->assertSee('3 countries');
    }

    public function test_the_hero_has_a_whatsapp_button_only_with_a_usable_number(): void
    {
        $settings = app(SettingService::class);
        $settings->set('contact', 'phone', '+880 1700-000000');
        $button = '/eh-btn-chat" href="https:\/\/wa\.me\/8801700000000[^"]*" target="_blank" rel="noopener noreferrer"/';

        $this->assertMatchesRegularExpression($button, $this->get(route('home'))->assertSee('WhatsApp Us')->getContent());

        $settings->set('contact', 'phone', 'call us');
        $this->get(route('home'))->assertOk()->assertDontSee('eh-btn-chat', false);
    }

    public function test_only_published_places_with_a_photo_are_shown(): void
    {
        $this->get(route('home'))->assertDontSee('id="explore-title"', false);

        Destination::factory()->create(['name' => 'Hidden Hill', 'cover_image_path' => 'places/hidden.webp']);
        Destination::factory()->published()->create(['name' => 'Bare Village']);
        $this->get(route('home'))->assertDontSee('id="explore-title"', false);

        $place = Destination::factory()->published()->category('beach')->create(['name' => 'Long Beach (north and south)', 'cover_image_path' => 'places/beach.webp', 'cover_image_alt' => 'Boats on the sand']);
        $this->get(route('home'))->assertSee('id="explore-title"', false)
            ->assertSee('<h3>Long Beach<small>', false)
            ->assertSee('Boats on the sand')
            ->assertSee(route('explore-bangladesh.show', $place->slug), false)
            ->assertSee(route('explore-bangladesh.index', ['category' => 'beach']), false)
            ->assertDontSee('Hidden Hill')->assertDontSee('Bare Village');
    }

    public function test_the_four_newest_published_articles_are_shown(): void
    {
        $this->article('Draft article', 0, ContentEntry::STATUS_DRAFT);
        $this->get(route('home'))->assertDontSee('id="inspired-title"', false);

        foreach (range(1, 5) as $age) {
            $this->article('Article '.$age, $age);
        }

        $this->get(route('home'))->assertSeeInOrder(['Article 1', 'Article 2', 'Article 3', 'Article 4'])
            ->assertDontSee('Article 5')->assertDontSee('Draft article');
    }

    /** @param list<string> $gone */
    #[DataProvider('switchedOffFeatures')]
    public function test_the_cards_of_a_switched_off_feature_disappear(string $feature, array $gone, string $stays): void
    {
        $page = $this->get(route('home'));
        foreach ($gone as $marker) {
            $page->assertSee($marker, false);
        }

        app(FeatureManager::class)->update($feature, ['enabled' => false, 'public_visible' => true, 'authenticated_visible' => true, 'admin_visible' => true, 'message' => null]);

        $page = $this->get(route('home'))->assertOk()->assertSee($stays, false);
        foreach ($gone as $marker) {
            $page->assertDontSee($marker, false);
        }
    }

    /** @return array<string, array{string, list<string>, string}> */
    public static function switchedOffFeatures(): array
    {
        return [
            'visa' => ['visa', ['<h3>Tourist Visa</h3>', '<h3>Business Visa</h3>', '<h3>Work Visa</h3>'], '<h3>Student Visa</h3>'],
            'hotels' => ['hotels', ['images/pages/hotel-room'], 'images/pages/beach'],
            'study' => ['student-consultancy', ['id="destinations-title"', 'id="track-title"', '<strong>Track Online</strong>'], 'id="travel-title"'],
        ];
    }

    public function test_a_signed_in_student_goes_to_their_applications(): void
    {
        $this->get(route('home'))->assertSee('Student Login');

        $student = User::factory()->create(['email_verified_at' => now()]);
        $student->assignRole('customer');
        $this->actingAs($student)->get(route('home'))->assertDontSee('Student Login')
            ->assertSee('class="eh-btn eh-btn-navy" href="'.route('student.applications.index').'"', false);
    }

    public function test_the_budget_card_lists_the_parts_until_the_costs_are_entered(): void
    {
        $this->get(route('home'))->assertSee('id="costs-title"', false)->assertDontSee('Estimated yearly costs');

        app(SettingService::class)->set('facts', 'my_cost_tuition', '18,000', 'string', true);
        $this->get(route('home'))->assertSee('Estimated yearly costs')->assertSee('MYR 18,000');
    }

    public function test_every_section_can_be_hidden(): void
    {
        $this->actingAs($this->staff());
        $blocks = array_keys(app(PageCatalog::class)->blocks('home'));
        $this->assertContains('travel', $blocks);
        $this->savePage(['order' => array_combine($blocks, range(1, count($blocks))), 'shown' => array_fill_keys($blocks, 0)])->assertSessionHasNoErrors();

        $html = (string) $this->get(route('home'))->assertOk()->assertSee('id="hero-title"', false)->getContent();
        $this->assertDoesNotMatchRegularExpression('/class="eh-(section|panel)/', $html);
    }

    public function test_a_heading_a_button_and_a_photo_are_editable_in_both_languages(): void
    {
        $this->actingAs($this->staff());
        $this->savePage([
            'texts' => [md5('Travel *Your Way*') => ['en' => 'Go *Anywhere*', 'bn' => '*যেখানে* খুশি']],
            'links' => ['plan-my-trip' => '/support', 'holiday-packages' => '/support#holiday'],
            'photo_caller' => UploadedFile::fake()->image('colleague.jpg', 700, 1000),
            'alts' => ['caller' => ['en' => 'Our colleague', 'bn' => 'আমাদের সহকর্মী']],
        ])->assertSessionHasNoErrors();

        $path = app(PageState::class)->layout('home')['images']['caller'];
        $this->get(route('home'))->assertSee('Go <span class="eh-accent">Anywhere</span>', false)
            ->assertSee('href="/support#holiday"', false)
            ->assertSee(pathinfo($path, PATHINFO_FILENAME), false)->assertSee('Our colleague');
        $this->get(route('home', ['lang' => 'bn']))->assertSee('<span class="eh-accent">যেখানে</span> খুশি', false)->assertSee('আমাদের সহকর্মী');
    }

    public function test_red_words_never_let_html_through(): void
    {
        TranslationOverride::query()->create(['locale' => 'en', 'source' => 'Our *Services*', 'source_hash' => hash('sha256', 'Our *Services*'), 'value' => '*<img src=x>* now']);

        $this->get(route('home'))->assertSee('<span class="eh-accent">&lt;img src=x&gt;</span> now', false)->assertDontSee('<img src=x>', false);
    }

    public function test_an_order_saved_before_this_design_keeps_new_sections_in_their_built_in_place(): void
    {
        $arranged = PageState::arrange(['a' => 1, 'new' => 2, 'b' => 3, 'c' => 4], ['c', 'a', 'gone', 'b']);

        $this->assertSame(['c', 'a', 'new', 'b'], array_keys($arranged));
    }

    public function test_saved_values_without_a_place_are_listed_and_survive_the_next_save(): void
    {
        app(SettingService::class)->set(PageState::GROUP, 'home', ['images' => ['faq' => 'pages/old-photo.webp'], 'links' => ['get-my-exact-estimate' => '/support']], 'json');
        TranslationOverride::query()->create(['locale' => 'en', 'source' => 'Why you can trust us', 'source_hash' => hash('sha256', 'Why you can trust us'), 'value' => 'My own old words']);

        $this->actingAs($this->staff());
        $this->get(route('admin.pages.edit', 'home'))->assertOk()
            ->assertSee('Saved earlier, not shown in the new design')
            ->assertSee('My own old words')->assertSee('old-photo', false)->assertSee('Get My Exact Estimate');

        $this->savePage([])->assertSessionHasNoErrors();
        $layout = app(PageState::class)->layout('home');
        $this->assertSame('pages/old-photo.webp', $layout['images']['faq']);
        $this->assertSame('/support', $layout['links']['get-my-exact-estimate']);
        $this->assertDatabaseHas('translation_overrides', ['value' => 'My own old words']);
    }

    public function test_staff_without_permission_cannot_change_the_homepage(): void
    {
        $this->actingAs($this->staff('finance'));

        $this->get(route('admin.pages.edit', 'home'))->assertForbidden();
        $this->savePage(['texts' => [md5('I want to') => ['en' => 'Changed']]])->assertForbidden();
        $this->get(route('home'))->assertDontSee('Changed');
    }

    private function article(string $title, int $daysOld, string $status = ContentEntry::STATUS_PUBLISHED): void
    {
        $article = new ContentEntry(['slug' => str($title)->slug()->toString(), 'title' => $title, 'summary' => 'Summary', 'body' => 'Body']);
        $article->type = ContentType::Inspiration;
        $article->status = $status;
        $article->published_at = now()->subDays($daysOld);
        $article->save();
    }

    /** @param array<string, mixed> $data */
    private function savePage(array $data): TestResponse
    {
        return $this->patch(route('admin.pages.update', 'home'), [...$data, 'action' => 'publish']);
    }

    private function staff(string $role = 'content-editor'): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }
}
