<?php

namespace Tests\Feature\Admin;

use App\Models\PageRevision;
use App\Models\TranslationOverride;
use App\Models\User;
use App\Services\Content\PageCatalog;
use App\Services\Content\PageState;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class WebsitePagesTest extends TestCase
{
    use RefreshDatabase;

    private const TITLE = 'Study in Malaysia, with a team that walks every step with you.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    public function test_every_page_of_the_catalogue_can_be_opened_and_has_something_to_edit(): void
    {
        $catalog = app(PageCatalog::class);
        $this->actingAs($this->editor());

        $this->get(route('admin.pages.index'))->assertOk()->assertSee(route('admin.pages.edit', 'home'), false);
        foreach (array_keys($catalog->pages()) as $page) {
            $this->assertNotSame([], [...$catalog->sources($page), ...$catalog->images($page)], $page);
            $this->get(route('admin.pages.edit', $page))->assertOk();
        }
        $this->get(route('admin.pages.edit', 'nothing'))->assertNotFound();
    }

    public function test_a_draft_is_seen_only_in_the_staff_preview_and_publishing_changes_the_page(): void
    {
        $this->actingAs($this->editor());
        $this->save('home', ['texts' => $this->text(self::TITLE, 'A better headline', 'নতুন শিরোনাম')], 'preview')
            ->assertRedirect(route('home').'?page_preview=home');

        $this->get(route('home', ['page_preview' => 'home']))->assertSee('A better headline')->assertDontSee(self::TITLE)->assertHeader('X-Robots-Tag', 'noindex');
        $this->get(route('home'))->assertSee(self::TITLE)->assertDontSee('A better headline');
        $this->actingAs(User::factory()->create())->get(route('home', ['page_preview' => 'home']))->assertSee(self::TITLE)->assertDontSee('A better headline');

        $this->actingAs($this->editor());
        $this->save('home', ['texts' => $this->text(self::TITLE, 'A better headline', 'নতুন শিরোনাম')], 'publish')->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSee('A better headline');
        $this->get(route('home', ['lang' => 'bn']))->assertSee('নতুন শিরোনাম');
        $this->assertFalse(PageRevision::query()->where('status', PageRevision::DRAFT)->exists());
    }

    public function test_an_empty_or_unchanged_field_keeps_the_built_in_text(): void
    {
        $this->actingAs($this->editor());
        $this->save('home', ['texts' => $this->text(self::TITLE, self::TITLE, '')], 'publish')->assertSessionHasNoErrors();

        $this->assertSame(0, TranslationOverride::query()->count());
        $this->get(route('home'))->assertSee(self::TITLE);

        $this->save('home', ['texts' => $this->text(self::TITLE, 'Other', '')], 'publish');
        $this->save('home', ['texts' => $this->text(self::TITLE, '', '')], 'publish');
        $this->get(route('home'))->assertSee(self::TITLE);
    }

    public function test_an_earlier_version_can_be_put_back(): void
    {
        $this->actingAs($this->editor());
        $this->save('home', ['texts' => $this->text(self::TITLE, 'Version one', '')], 'publish');
        $this->save('home', ['texts' => $this->text(self::TITLE, 'Version two', ''), 'order' => ['costs' => 1], 'shown' => []], 'publish');

        [$original, $first] = PageRevision::query()->orderBy('id')->get()->all();
        $this->post(route('admin.pages.restore', ['home', $first]))->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSee('Version one')->assertSee('id="costs-title"', false);
        $this->post(route('admin.pages.restore', ['home', $original]));
        $this->get(route('home'))->assertSee(self::TITLE);
        $this->post(route('admin.pages.restore', ['about', $original]))->assertNotFound();
    }

    public function test_sections_can_be_hidden_and_moved(): void
    {
        $this->actingAs($this->editor());
        $blocks = array_keys(app(PageCatalog::class)->blocks('home'));
        $order = array_combine($blocks, range(1, count($blocks)));
        $this->save('home', ['order' => ['visit' => 0] + $order, 'shown' => ['costs' => 0] + array_fill_keys($blocks, 1)], 'publish')->assertSessionHasNoErrors();

        $this->get(route('home'))->assertDontSee('id="costs-title"', false)
            ->assertSeeInOrder(['id="hero-title"', 'id="visit-title"', 'id="how-title"'], false);
    }

    public function test_photos_and_button_links_can_be_replaced(): void
    {
        $this->actingAs($this->editor());
        $this->save('why-us', ['photo_hero' => UploadedFile::fake()->image('office.jpg', 1200, 600), 'links' => ['contact-us' => '/study-in-malaysia#apply']], 'publish')->assertSessionHasNoErrors();

        $path = app(PageState::class)->layout('why-us')['images']['hero'];
        Storage::disk('public')->assertExists($path);
        $this->get(route('why-us'))->assertSee($path, false)->assertSee('href="/study-in-malaysia#apply"', false)->assertDontSee('kuala-lumpur-day.webp', false);
    }

    #[DataProvider('unsafeLinks')]
    public function test_unsafe_links_are_refused(string $link): void
    {
        $this->actingAs($this->editor());
        $this->save('why-us', ['links' => ['contact-us' => $link]], 'publish')->assertSessionHasErrors('links.contact-us');
    }

    /** @return array<string, array{string}> */
    public static function unsafeLinks(): array
    {
        return ['script' => ['javascript:alert(1)'], 'other site without https' => ['//evil.example'], 'http' => ['http://evil.example'], 'quote' => ['/a" onclick="x'], 'backslash' => ['/\\evil.example']];
    }

    public function test_html_is_removed_and_values_must_stay_in_the_text(): void
    {
        $this->actingAs($this->editor());
        $this->save('home', ['texts' => $this->text(self::TITLE, '<script>alert(1)</script>Hello <b>you</b>', '')], 'publish');
        $this->get(route('home'))->assertSee('alert(1)Hello you')->assertDontSee('<script>alert(1)', false);

        $this->save('home', ['texts' => $this->text('Call :phone', 'Call us', '')], 'publish')->assertSessionHasErrors('texts.'.md5('Call :phone').'.en');
    }

    public function test_only_people_who_may_manage_content_can_edit_and_see_the_link(): void
    {
        $this->get(route('about'))->assertDontSee('sg-edit-bar', false);
        $this->actingAs($this->editor())->get(route('about'))->assertSee(route('admin.pages.edit', 'about'), false);

        $this->actingAs($this->editor('seo-manager'));
        $this->get(route('about'))->assertDontSee('sg-edit-bar', false);
        $this->get(route('admin.pages.index'))->assertOk()->assertDontSee(route('admin.pages.edit', 'about'), false);
        $this->get(route('admin.pages.edit', 'about'))->assertForbidden();
        $this->save('about', [], 'publish')->assertForbidden();

        $this->actingAs($this->editor('finance'))->get(route('admin.pages.index'))->assertForbidden();
    }

    /** @return array<string, array<string, string>> */
    private function text(string $source, string $english, string $bengali): array
    {
        return [md5($source) => ['en' => $english, 'bn' => $bengali]];
    }

    /** @param array<string, mixed> $data */
    private function save(string $page, array $data, string $action): TestResponse
    {
        return $this->patch(route('admin.pages.update', $page), [...$data, 'action' => $action]);
    }

    private function editor(string $role = 'content-editor'): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }
}
