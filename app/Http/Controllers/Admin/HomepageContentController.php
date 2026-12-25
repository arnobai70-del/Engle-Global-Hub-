<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHomepageSettingsRequest;
use App\Http\Requests\Admin\UpsertHomepageBlockRequest;
use App\Models\HomepageBlock;
use App\Models\NewsletterSubscriber;
use App\Services\Content\FormPhoto;
use App\Services\HomepageContentService;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HomepageContentController extends Controller
{
    /** The blocks the website shows. Blocks of the earlier homepage design stay in the database, unused. */
    private const SECTIONS = ['footer_link' => 'Additional footer links'];

    /** Form field => setting key, per settings group. */
    private const FIELDS = [
        'general' => ['site_name' => 'site_name', 'site_tagline' => 'site_tagline', 'footer_description' => 'footer_description'],
        'contact' => ['phone' => 'phone', 'email' => 'email', 'address' => 'address', 'hours' => 'hours'],
        'social' => ['facebook_url' => 'facebook_url', 'instagram_url' => 'instagram_url', 'linkedin_url' => 'linkedin_url', 'youtube_url' => 'youtube_url', 'tiktok_url' => 'tiktok_url'],
        'homepage' => [
            'destination_autoplay_interval' => 'destination_autoplay_interval',
            'hero_eyebrow' => 'hero_eyebrow', 'hero_title' => 'hero_title', 'hero_accent' => 'hero_accent', 'hero_subtitle' => 'hero_subtitle', 'hero_side_text' => 'hero_side_text',
            'services_title' => 'services_title', 'services_subtitle' => 'services_subtitle', 'destinations_title' => 'destinations_title', 'destinations_subtitle' => 'destinations_subtitle',
            'benefits_title' => 'benefits_title', 'benefits_subtitle' => 'benefits_subtitle', 'testimonials_title' => 'testimonials_title', 'testimonials_subtitle' => 'testimonials_subtitle',
            'newsletter_title' => 'newsletter_title', 'newsletter_subtitle' => 'newsletter_subtitle', 'journey_title' => 'journey_title', 'journey_copy' => 'journey_copy',
        ],
        'app' => ['app_title' => 'app_title', 'app_subtitle' => 'app_subtitle', 'google_play_url' => 'google_play_url', 'app_store_url' => 'app_store_url'],
        'seo' => [
            'seo_title' => 'home_meta_title', 'seo_description' => 'home_meta_description', 'canonical_url' => 'home_canonical_url', 'og_title' => 'home_og_title',
            'og_description' => 'home_og_description', 'robots' => 'home_robots', 'twitter_card' => 'home_twitter_card',
        ],
    ];

    public function __construct(private readonly SettingService $settings, private readonly FormPhoto $photos) {}

    public function index(HomepageContentService $content): View
    {
        return view('admin.homepage.index', [
            'sections' => self::SECTIONS,
            'blocks' => HomepageBlock::query()->whereIn('section', array_keys(self::SECTIONS))->orderBy('section')->orderBy('sort_order')->orderBy('id')->get()->groupBy('section'),
            'general' => $this->settings->group('general'),
            'contact' => $this->settings->group('contact'),
            'social' => $this->settings->group('social'),
            'homepage' => $this->settings->group('homepage'),
            'appSettings' => $this->settings->group('app'),
            'seo' => $this->settings->group('seo'),
            'seoDefaults' => $content->home()['seo'],
            'newsletterCount' => NewsletterSubscriber::query()->count(),
            'recentSubscribers' => NewsletterSubscriber::query()->latest('subscribed_at')->limit(10)->get(),
        ]);
    }

    public function updateSettings(UpdateHomepageSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // The page saves section by section, so only the fields that were sent may change.
        foreach (self::FIELDS as $group => $fields) {
            foreach ($fields as $field => $key) {
                if (array_key_exists($field, $data)) {
                    $this->settings->set($group, $key, $data[$field] === null ? null : (string) $data[$field], 'string', true);
                }
            }
        }
        // The same two texts can be set under SEO & redirects, which would hide the ones saved here.
        foreach (['seo_title' => 'home.title', 'seo_description' => 'home.description'] as $field => $override) {
            if (array_key_exists($field, $data)) {
                $this->settings->set('seo', $override, '', 'string', true);
            }
        }
        foreach (['hero', 'flight_search', 'assurances', 'promotions', 'services', 'destinations', 'service_panels', 'benefits', 'testimonials', 'app', 'newsletter'] as $section) {
            $key = 'show_'.$section;
            if ($request->exists($key)) {
                $this->settings->set('homepage', $key, $request->boolean($key) ? '1' : '0', 'string', true);
            }
        }

        $fileSettings = [
            'logo' => ['general', 'logo_path', 'homepage/site'],
            'hero_image' => ['homepage', 'hero_image', 'homepage/hero'],
            'og_image' => ['seo', 'home_og_image', 'homepage/seo'],
            'journey_background' => ['homepage', 'journey_background', 'homepage/journey'],
        ];

        foreach ($fileSettings as $field => [$group, $key, $directory]) {
            $newPath = $this->photos->path($request, $field, $directory);
            if ($newPath === null) {
                continue;
            }
            $oldPath = $this->settings->get($group, $key);
            $this->settings->set($group, $key, $newPath, 'string', true);
            $this->deleteManagedFile(is_string($oldPath) ? $oldPath : null);
        }

        return back()->with('status', 'Homepage and site content updated.');
    }

    public function store(UpsertHomepageBlockRequest $request): RedirectResponse
    {
        HomepageBlock::query()->create($this->blockPayload($request, $request->validated()));

        return back()->with('status', 'Homepage block created.');
    }

    public function update(UpsertHomepageBlockRequest $request, HomepageBlock $homepageBlock): RedirectResponse
    {
        $oldImage = $homepageBlock->image_path;
        $payload = $this->blockPayload($request, $request->validated(), $homepageBlock);
        $homepageBlock->update($payload);
        if (($payload['image_path'] ?? $oldImage) !== $oldImage) {
            $this->deleteManagedFile($oldImage);
        }

        return back()->with('status', 'Homepage block updated.');
    }

    public function destroy(HomepageBlock $homepageBlock): RedirectResponse
    {
        $image = $homepageBlock->image_path;
        $homepageBlock->delete();
        $this->deleteManagedFile($image);

        return back()->with('status', 'Homepage block deleted.');
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function blockPayload(UpsertHomepageBlockRequest $request, array $data, ?HomepageBlock $existing = null): array
    {
        $imagePath = $existing?->image_path;
        $newPhoto = $this->photos->path($request, 'image', 'homepage/blocks');
        if ($newPhoto !== null) {
            $imagePath = $newPhoto;
        } elseif (! empty($data['image_url'])) {
            $imagePath = $data['image_url'];
        }

        $key = $data['key'] ?? null;
        if (($key === null || $key === '') && ! empty($data['title'])) {
            $key = Str::slug($data['title']).'-'.Str::lower(Str::random(5));
        }

        return [
            'section' => $data['section'], 'key' => $key,
            'title' => $data['title'] ?? null, 'subtitle' => $data['subtitle'] ?? null,
            'body' => $data['body'] ?? null, 'image_path' => $imagePath,
            'image_alt' => $data['image_alt'] ?? ($imagePath !== null ? ($data['title'] ?? null) : null), 'icon' => $data['icon'] ?? null,
            'url' => $data['url'] ?? null, 'cta_label' => $data['cta_label'] ?? null,
            'meta' => ! empty($data['meta']) ? json_decode($data['meta'], true, 512, JSON_THROW_ON_ERROR) : null,
            'sort_order' => (int) $data['sort_order'], 'is_active' => $request->boolean('is_active'),
        ];
    }

    private function deleteManagedFile(?string $path): void
    {
        if (! $path || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }
        if (Str::startsWith($path, 'homepage/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
