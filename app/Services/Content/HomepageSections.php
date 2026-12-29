<?php

namespace App\Services\Content;

use App\Enums\ContentType;
use App\Http\Requests\Consultancy\StoreStudentEnquiryRequest;
use App\Models\ContentEntry;
use App\Models\Country;
use App\Models\Destination;
use App\Models\User;
use App\Services\Consultancy\StudyCountries;
use App\Services\Feature\FeatureManager;
use Illuminate\Support\Collection;

/**
 * The lists on the homepage that follow the dashboard: study countries, places in
 * Bangladesh and articles. Each list holds only what visitors can open now, so its
 * section hides itself while the list is empty.
 */
class HomepageSections
{
    private const PLACES = 6;

    private const ARTICLES = 4;

    /** Place categories with a link under the photos: category => icon. */
    private const CATEGORY_ICONS = ['historical' => 'landmark', 'beach' => 'waves', 'hills' => 'mountain-peak', 'nature' => 'trees'];

    public function __construct(private StudyCountries $studyCountries, private FeatureManager $features, private PageState $state) {}

    /** How many cards stand side by side on a wide screen, so that no row is left nearly empty. */
    public static function columns(int $cards): int
    {
        return match (true) {
            $cards <= 7 => max(1, $cards),
            $cards === 8 => 4,
            $cards <= 10 => 5,
            $cards <= 12 => 6,
            default => 7,
        };
    }

    /**
     * Malaysia, Singapore and then every published study destination, in the order of
     * Admin › Services & Destinations.
     *
     * @return list<array{name: string, url: string, photo: string, alt: string, position: ?string, flag: ?string}>
     */
    public function countries(): array
    {
        $user = auth()->user();
        if (! $this->features->isVisibleTo('student-consultancy', $user instanceof User ? $user : null)) {
            return [];
        }

        $cards = [
            'MY' => $this->mainCountry('MY', 'Malaysia', 'study-malaysia', 'consultancy.malaysia'),
            'SG' => $this->mainCountry('SG', 'Singapore', 'study-singapore', 'consultancy.singapore'),
        ];
        foreach ($this->studyCountries->publicDestinations() as $code => $destination) {
            $image = $destination->heroImage;
            $builtIn = PagePhotos::country($code);
            $cards[$code] = [
                'name' => $destination->name(),
                'url' => route('study-destinations.show', $destination->slug),
                'photo' => match (true) {
                    $image !== null => PagePhotos::uploadedUrl($image->path, true),
                    $builtIn !== null => $builtIn['url'],
                    default => $this->state->image('study-destination.hero', true),
                },
                'alt' => $image !== null ? (string) $destination->localized('hero_alt') : '',
                'position' => $image === null ? $builtIn['position'] ?? null : null,
                'flag' => $this->flag($code),
            ];
        }
        $order = rescue(fn (): array => StoreStudentEnquiryRequest::destinations()->map(fn (Country $country): string => (string) $country->iso2)->all(), [], false);

        return array_values(array_replace(array_intersect_key(array_flip(['MY', 'SG', ...$order]), $cards), $cards));
    }

    /**
     * Published places in Bangladesh that have a photo, featured places first. A note in
     * brackets at the end of a name is left for the place's own page.
     *
     * @return Collection<int, array{name: string, url: string, category: ?string, photo: string, photo_small: string, alt: string}>
     */
    public function places(): Collection
    {
        return rescue(fn (): Collection => Destination::query()->orderByDesc('is_featured')->published()->inBangladesh()->get()
            ->filter(fn (Destination $place): bool => filled($place->cover_image_path) || PagePhotos::place($place->slug) !== null)
            ->take(self::PLACES)
            ->map(fn (Destination $place): array => [
                'name' => (string) preg_replace('/\s*\(.*\)\s*$/u', '', (string) $place->localized('name')),
                'url' => route('explore-bangladesh.show', $place->slug),
                'category' => $place->categoryLabel(),
                'photo' => filled($place->cover_image_path) ? PagePhotos::uploadedUrl($place->cover_image_path) : (string) PagePhotos::place($place->slug),
                'photo_small' => filled($place->cover_image_path) ? PagePhotos::uploadedUrl($place->cover_image_path, true) : (string) PagePhotos::place($place->slug, true),
                'alt' => filled($place->cover_image_path) ? (string) $place->cover_image_alt : '',
            ])->values(), collect(), false);
    }

    /** @return array<string, array{0: string, 1: string}> category => [icon, name], only categories with a published place */
    public function placeCategories(): array
    {
        $used = rescue(fn (): array => Destination::query()->where('is_published', true)->inBangladesh()->distinct()->pluck('category')->all(), [], false);

        return array_map(
            fn (string $category): array => [self::CATEGORY_ICONS[$category], __(Destination::CATEGORIES[$category])],
            array_combine($keys = array_values(array_intersect(array_keys(self::CATEGORY_ICONS), $used)), $keys),
        );
    }

    /** @return Collection<int, array{title: string, url: string, photo: string, alt: string}> the newest published articles */
    public function articles(): Collection
    {
        return rescue(fn (): Collection => ContentEntry::query()->with('cover')
            ->where('type', ContentType::Inspiration->value)->where('status', ContentEntry::STATUS_PUBLISHED)
            ->orderByDesc('published_at')->orderByDesc('id')->limit(self::ARTICLES)->get()
            ->map(fn (ContentEntry $article): array => [
                'title' => (string) $article->localized('title'),
                'url' => route('inspiration.show', $article->slug),
                'photo' => $article->cover !== null ? PagePhotos::uploadedUrl($article->cover->path, true) : $this->state->image('articles.hero', true),
                'alt' => (string) $article->cover?->alt_text,
            ]), collect(), false);
    }

    /** @return array{name: string, url: string, photo: string, alt: string, position: ?string, flag: ?string} */
    private function mainCountry(string $code, string $name, string $photo, string $route): array
    {
        return [
            'name' => __($name),
            'url' => route($route),
            'photo' => $this->state->image('home.'.$photo, true),
            'alt' => $this->state->alt('home.'.$photo),
            'position' => $this->state->hasOwnImage('home.'.$photo) ? null : PagePhotos::country($code)['position'] ?? null,
            'flag' => $this->flag($code),
        ];
    }

    private function flag(string $code): ?string
    {
        $file = 'images/flags/'.strtolower($code).'.svg';

        return is_file(public_path($file)) ? asset($file) : null;
    }
}
