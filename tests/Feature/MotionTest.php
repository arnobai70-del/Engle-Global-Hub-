<?php

namespace Tests\Feature;

use App\Models\Redirect;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\SettingService;
use App\Services\SiteFacts;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Animations and effects (public/css/egh-motion.css, public/js/egh-motion.js). The movement itself is
 * checked in a browser; these tests cover what the server sends and what must work without the script.
 */
class MotionTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string}> */
    public static function publicPages(): array
    {
        return ['light page' => ['home'], 'normal page' => ['inspiration.index']];
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_load_the_animation_files_with_animations_on(string $route): void
    {
        $this->get(route($route))->assertOk()
            ->assertSeeInOrder(['css/egh-motion.css?v=', 'data-motion="on"', 'js/egh-sg-nav.js?v=', 'js/egh-motion.js?v='], false)
            ->assertSee('@view-transition', false);
    }

    public function test_an_admin_page_loads_the_animation_files_but_no_page_transition(): void
    {
        $this->actingAs($this->staff())->get(route('admin.pages.edit', 'home'))->assertOk()
            ->assertSee('css/egh-motion.css?v=', false)
            ->assertSee('js/egh-motion.js?v=', false)
            ->assertSee('Animations')
            ->assertDontSee('@view-transition', false);
    }

    public function test_animations_can_be_switched_off_for_the_whole_public_site(): void
    {
        $this->actingAs($this->staff());
        $this->patch(route('admin.pages.update', 'home'), ['action' => 'publish', 'options' => ['plane' => '1', 'animations' => '0']])->assertSessionHasNoErrors();

        foreach (['home', 'inspiration.index'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('data-motion="off"', false)->assertDontSee('@view-transition', false);
        }
        $this->get(route('home'))->assertSee('plane-climb', false);

        $this->patch(route('admin.pages.update', 'home'), ['action' => 'publish', 'options' => ['plane' => '1', 'animations' => '1']]);
        $this->get(route('home'))->assertSee('data-motion="on"', false);
    }

    public function test_the_search_icon_is_a_link_to_the_search_page(): void
    {
        $html = (string) $this->get(route('home', ['lang' => 'bn']))->getContent();

        $this->assertMatchesRegularExpression('/<a class="eh-search-open" href="'.preg_quote(route('search'), '/').'" aria-label="'.preg_quote(__('Search', [], 'bn'), '/').'">/', $html);
        $this->assertMatchesRegularExpression('/<input type="search" name="q"[^>]* hidden>/', $html);
        $this->get(route('search', ['q' => 'visa']))->assertOk();
    }

    public function test_a_heart_names_its_item_starts_unpressed_and_stays_outside_the_link(): void
    {
        TourPackage::factory()->published()->create(['title' => 'Hills "and" <b>Tea</b>', 'slug' => 'hills-tea']);

        $html = (string) $this->get(route('tour-packages.index'))->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<button[^>]*data-save.*?<\/button>/s', $html, $heart));
        $this->assertStringContainsString('aria-pressed="false"', $heart[0]);
        $this->assertStringContainsString('aria-label="Save Hills &quot;and&quot; &lt;b&gt;Tea&lt;/b&gt;"', $heart[0]);
        $this->assertStringContainsString('data-url="'.route('tour-packages.show', 'hills-tea').'"', $heart[0]);
        $this->assertStringContainsString(' hidden>', $heart[0]);
        // A button inside a link is invalid and would open the page.
        $this->assertDoesNotMatchRegularExpression('/<a\b(?:(?!<\/a>).)*data-save/s', $html);
    }

    public function test_the_saved_list_is_hidden_until_the_script_fills_it(): void
    {
        $this->get(route('home'))->assertSee('data-saved data-remove="Remove :name" hidden', false);
    }

    public function test_delete_buttons_still_ask_for_confirmation_without_the_script(): void
    {
        $redirect = Redirect::query()->create(['from_path' => '/old', 'to_url' => '/about', 'status_code' => 301, 'is_active' => true]);

        $html = (string) $this->actingAs($this->staff('admin'))->get(route('admin.seo.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<form method="POST" action="'.preg_quote(route('admin.seo.redirects.destroy', $redirect), '/').'"[^>]*onsubmit="return confirm\(/', $html);
    }

    public function test_hold_to_delete_covers_delete_forms_only_and_leaves_money_and_two_factor_forms_alone(): void
    {
        $script = (string) file_get_contents(public_path('js/egh-motion.js'));

        $this->assertStringContainsString("method.value !== 'DELETE'", $script);
        $this->assertStringContainsString('/two-factor|refund|payment|billing/', $script);
        $this->assertStringContainsString('two-factor', route('admin.users.two-factor.reset', 1));
    }

    public function test_the_real_numbers_are_in_the_page_before_any_counting(): void
    {
        app(SettingService::class)->set(SiteFacts::GROUP, 'students_guided', '1240');

        $this->assertMatchesRegularExpression('/<dd[^>]*>\s*1,?240\+?\s*<\/dd>/', (string) $this->get(route('home'))->getContent());
    }

    public function test_a_sent_form_shows_a_received_stamp_that_is_not_read_twice(): void
    {
        $this->withSession(['lead_reference' => 'EGH-1', 'enquiry_reference' => 'EGH-1'])->get(route('support'))->assertOk()
            ->assertSee('<span class="eh-stamp" aria-hidden="true">Received</span>', false)
            ->assertDontSee('Approved');
    }

    public function test_the_two_files_stay_small_and_need_no_library(): void
    {
        $css = (string) file_get_contents(public_path('css/egh-motion.css'));
        $script = (string) file_get_contents(public_path('js/egh-motion.js'));

        $this->assertLessThanOrEqual(12 * 1024, strlen((string) gzencode($css, 9)) + strlen((string) gzencode($script, 9)));
        $this->assertStringContainsString('@media (prefers-reduced-motion: no-preference)', $css);
        $this->assertStringContainsString("matchMedia('(prefers-reduced-motion: reduce)')", $script);
        $this->assertDoesNotMatchRegularExpression('/innerHTML|\bimport\b|https?:/', $script);
    }

    private function staff(string $role = 'content-editor'): User
    {
        $this->seed(RolePermissionSeeder::class);

        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }
}
