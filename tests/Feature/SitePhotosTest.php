<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\User;
use App\Services\Content\PageCatalog;
use App\Services\Content\PagePhotos;
use App\Services\Content\PageState;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class SitePhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    public function test_every_built_in_photo_exists_and_its_texts_have_bengali(): void
    {
        $bengali = json_decode((string) file_get_contents(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);
        $catalog = app(PageCatalog::class);
        $texts = PagePhotos::descriptions();
        foreach (array_keys($catalog->pages()) as $page) {
            foreach ($catalog->images($page) as $photo) {
                $this->assertFileExists(public_path($photo['default']));
                $texts[] = $photo['label'];
            }
            array_push($texts, ...array_values($catalog->options($page)));
        }

        $this->assertSame([], array_values(array_diff(array_unique($texts), array_keys($bengali))));
    }

    public function test_a_changed_photo_shows_as_webp_with_a_phone_copy_and_an_empty_field_returns_the_default(): void
    {
        $this->actingAs($this->staff());
        $this->savePage('home', ['photo_hero' => UploadedFile::fake()->image('tower.png', 2400, 1200)])->assertSessionHasNoErrors();

        $path = app(PageState::class)->layout('home')['images']['hero'];
        $this->assertStringEndsWith('.webp', $path);
        $this->assertSame([1920, 960], array_slice((array) getimagesize(Storage::disk('public')->path($path)), 0, 2));
        $this->assertSame(828, getimagesize(Storage::disk('public')->path(PagePhotos::smallName($path)))[0]);
        $this->assertCount(2, Storage::disk('public')->allFiles('pages'), 'the uploaded file itself is not kept');
        $this->get(route('home'))->assertOk()
            ->assertSee("--v2-hero-image: url('".PagePhotos::uploadedUrl($path)."'); --v2-hero-image-mobile: url('".PagePhotos::uploadedUrl($path, true)."')", false);

        $this->savePage('home', [])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSee(basename($path), false);

        $this->savePage('home', ['remove_photo_hero' => '1'])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertDontSee(basename($path), false)
            ->assertSee("--v2-hero-image: url('".asset('images/malaysia/petronas-towers-night.webp')."')", false);
    }

    public function test_phones_can_have_their_own_photo_in_the_windows(): void
    {
        $this->actingAs($this->staff());
        $this->savePage('home', ['photo_hero-mobile' => UploadedFile::fake()->image('phone.jpg', 600, 900)])->assertSessionHasNoErrors();

        $path = app(PageState::class)->layout('home')['images']['hero-mobile'];
        $this->get(route('home'))
            ->assertSee("--v2-hero-image: url('".asset('images/malaysia/petronas-towers-night.webp')."')", false)
            ->assertSee("--v2-hero-image-mobile: url('".PagePhotos::uploadedUrl($path)."')", false);
    }

    #[DataProvider('refusedFiles')]
    public function test_files_that_are_not_an_allowed_photo_are_refused(string $name, string $content): void
    {
        $this->actingAs($this->staff());
        $source = (string) tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($source, $content);
        $file = new UploadedFile($source, $name, test: true);

        $this->savePage('about', ['photo_hero' => $file])->assertSessionHasErrors('photo_hero');
        $this->actingAs($this->staff('admin'))->post(route('admin.menus.store'), $this->form(['photo' => $file]))->assertSessionHasErrors('photo');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** @return array<string, array{string, string}> */
    public static function refusedFiles(): array
    {
        return [
            'code named as a photo' => ['photo.jpg', '<?php echo 1;'],
            'drawing with code' => ['photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            'animation' => ['photo.gif', (string) base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')],
        ];
    }

    public function test_a_photo_that_is_too_large_is_refused(): void
    {
        $this->actingAs($this->staff());
        $this->savePage('about', ['photo_hero' => UploadedFile::fake()->image('large.jpg')->size(4097)])->assertSessionHasErrors('photo_hero');
    }

    public function test_staff_without_permission_cannot_change_a_photo(): void
    {
        $item = MenuItem::query()->create($this->tile());
        $photo = UploadedFile::fake()->image('photo.jpg');

        $this->actingAs($this->staff('finance'));
        $this->savePage('about', ['photo_hero' => $photo])->assertForbidden();
        $this->patch(route('admin.menus.update', $item), $this->form(['photo' => $photo]))->assertForbidden();
        $this->assertNull($item->refresh()->photo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_the_description_of_a_photo_follows_the_language_and_is_escaped(): void
    {
        $this->get(route('about'))->assertSee('Dhaka city from above');
        $this->actingAs($this->staff());
        $this->savePage('about', ['photo_hero' => UploadedFile::fake()->image('new.jpg')])->assertSessionHasNoErrors();
        $this->get(route('about'))->assertDontSee('Dhaka city from above');

        $this->savePage('about', ['alts' => ['hero' => ['en' => 'The "river" port', 'bn' => 'নদী বন্দর']]])->assertSessionHasNoErrors();
        $this->get(route('about'))->assertSee('The "river" port')->assertDontSee('The "river" port', false);
        $this->get(route('about', ['lang' => 'bn']))->assertSee('নদী বন্দর');
    }

    public function test_the_flying_plane_can_be_switched_off(): void
    {
        $this->get(route('home'))->assertDontSee('no-plane', false);
        $this->actingAs($this->staff());
        $this->savePage('home', ['options' => ['plane' => '0']])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSee('no-plane', false);
        $this->savePage('home', ['options' => ['plane' => '1']]);
        $this->get(route('home'))->assertDontSee('no-plane', false);
    }

    public function test_a_service_card_has_its_own_photo_and_the_credit_follows_it(): void
    {
        $this->actingAs($this->staff('admin'));
        $this->post(route('admin.menus.store'), $this->form())->assertSessionHasNoErrors();
        $item = MenuItem::query()->where('location', 'home_tiles')->sole();
        $this->get(route('about'))->assertSee('Bedroom by Megan Robertson')->assertSee('https://www.flickr.com/photos/megrobertson/8375509472/', false);

        $this->patch(route('admin.menus.update', $item), $this->form(['photo' => UploadedFile::fake()->image('room.jpg', 1000, 700), 'photo_alt_en' => 'Our hostel room']))->assertSessionHasNoErrors();
        $path = (string) $item->refresh()->photo_path;
        $this->get(route('home'))->assertSee('class="v2-service-card has-photo"', false)
            ->assertSee("--pl-card-photo: url('".PagePhotos::uploadedUrl($path, true)."')", false)
            ->assertSee('Our hostel room');
        $this->get(route('about'))->assertDontSee('Bedroom by Megan Robertson')->assertSee('Plane by ThiagoPM');

        $this->patch(route('admin.menus.update', $item), $this->form(['remove_photo' => '1']))->assertSessionHasNoErrors();
        $this->assertNull($item->refresh()->photo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get(route('home'))->assertSee('Bedroom by Megan Robertson')->assertDontSee('--pl-card-photo', false);
    }

    #[DataProvider('cardCounts')]
    public function test_the_card_layout_fits_the_number_of_cards(int $count, int $columns): void
    {
        foreach (array_slice(['about', 'support', 'why-us', 'consultancy.malaysia', 'consultancy.singapore', 'hotels.index', 'work-visa.index'], 0, $count) as $order => $route) {
            MenuItem::query()->create($this->tile(['label_en' => 'Card '.$order, 'target' => 'route:'.$route, 'sort_order' => $order]));
        }

        $this->get(route('home'))->assertOk()->assertSee('class="v2-services v2-services-'.$columns.'" data-cards="'.$count.'"', false);
    }

    /** @return array<string, array{int, int}> */
    public static function cardCounts(): array
    {
        return ['three' => [3, 3], 'four' => [4, 4], 'six' => [6, 3], 'seven' => [7, 4]];
    }

    public function test_an_address_cannot_leave_the_style_attribute(): void
    {
        $address = PagePhotos::address("https://example.test/a'); color: red; (\"<b>\\.webp");

        $this->assertDoesNotMatchRegularExpression('/[\'"()<>\\\\ ]/', $address);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function tile(array $data = []): array
    {
        return ['location' => 'home_tiles', 'label_en' => 'Housing', 'target' => 'route:hotels.index', 'icon' => 'bed', 'visibility' => 'all', 'is_active' => 1, 'sort_order' => 1, ...$data];
    }

    /**
     * The same card as the form sends it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function form(array $data = []): array
    {
        return $this->tile(['link_type' => 'route', 'route_target' => 'route:hotels.index', ...$data]);
    }

    /** @param array<string, mixed> $data */
    private function savePage(string $page, array $data): TestResponse
    {
        return $this->patch(route('admin.pages.update', $page), [...$data, 'action' => 'publish']);
    }

    private function staff(string $role = 'content-editor'): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
    }
}
