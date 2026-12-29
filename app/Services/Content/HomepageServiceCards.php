<?php

namespace App\Services\Content;

use App\Enums\BusinessService;
use App\Models\MenuItem;
use App\Models\ServiceDestination;
use App\Models\User;
use App\Services\Feature\FeatureManager;
use App\Services\Navigation\MenuService;
use App\Services\Navigation\MenuTargets;
use Illuminate\Support\Collection;
use Throwable;

/**
 * The homepage service cards. Titles, icons and links come from Admin › Menus
 * (homepage tiles); a card's description is the one typed in admin, or the
 * built-in text for the original tiles. A card that repeats an earlier card's
 * link or title is shown only once, and admin warns about both problems. A photo
 * that staff uploaded for a card replaces its line icon.
 */
class HomepageServiceCards
{
    public function __construct(private MenuService $menus, private MenuTargets $targets, private FeatureManager $features) {}

    private function visible(string $feature): bool
    {
        $user = auth()->user();

        return $this->features->isVisibleTo($feature, $user instanceof User ? $user : null);
    }

    /**
     * @return list<array{key: ?string, title: string, url: string, icon: string, new_tab: bool, body: string, photo: ?string, photo_alt: string}>
     */
    public function cards(): array
    {
        $tiles = $this->menus->tree('home_tiles');
        $cards = $tiles !== null
            ? array_map(fn (array $tile): array => [
                'key' => $tile['key'] ?? null,
                'title' => $tile['label'],
                'url' => (string) $tile['url'],
                'icon' => $tile['icon'] ?? 'globe',
                'new_tab' => $tile['new_tab'],
                'description' => $tile['description'] ?? null,
                'photo' => $tile['photo'] ?? null,
                'photo_alt' => $tile['photo_alt'] ?? '',
            ], $tiles)
            : $this->defaultTiles();

        $seenLinks = [];
        $seenTitles = [];
        $unique = [];
        foreach ($cards as $card) {
            $link = $this->normalisedLink($card['url']);
            $title = $this->normalisedTitle($card['title']);
            if (isset($seenLinks[$link]) || isset($seenTitles[$title])) {
                continue;
            }
            $seenLinks[$link] = true;
            $seenTitles[$title] = true;
            $unique[] = [
                'key' => $card['key'],
                'title' => $card['title'],
                'url' => $card['url'],
                'icon' => $card['icon'],
                'new_tab' => $card['new_tab'],
                'body' => $card['description'] ?? $this->builtInText()[$card['key'] ?? ''] ?? '',
                'photo' => filled($card['photo'] ?? null) ? PagePhotos::uploadedUrl((string) $card['photo'], true) : null,
                'photo_alt' => $card['photo_alt'] ?? '',
            ];
        }

        // Admin › Services & Destinations: optional, automatically generated study
        // country cards. The linked page uses the existing published destination
        // when complete; otherwise it safely opens the Student Visa enquiry form.
        // Country cards are never invented for inactive or unselected countries.
        try {
            $countries = ServiceDestination::query()
                ->with('country')
                ->where('service', BusinessService::StudentVisa->value)
                ->where('is_active', true)
                ->where('show_on_homepage', true)
                ->orderBy('sort_order')->orderBy('id')->get();

            foreach ($countries as $destination) {
                $country = $destination->country;
                if ($country === null || ! $country->is_active) {
                    continue;
                }

                $url = $this->targets->studyCountryUrl($country);
                $title = __('Study options: :country', ['country' => __($country->name)]);
                $link = $this->normalisedLink($url);
                $name = $this->normalisedTitle($title);
                if (isset($seenLinks[$link]) || isset($seenTitles[$name])) {
                    continue;
                }

                $seenLinks[$link] = true;
                $seenTitles[$name] = true;
                $unique[] = [
                    'key' => 'study-country-'.strtolower($country->iso2),
                    'title' => $title,
                    'url' => $url,
                    'icon' => 'cap',
                    'new_tab' => false,
                    'body' => __('Course, admission and student visa guidance for :country. Ask us about current requirements.', ['country' => __($country->name)]),
                    'photo' => null,
                    'photo_alt' => '',
                ];
            }
        } catch (Throwable) {
            // The homepage still works during a rolling release before migration.
        }

        return $unique;
    }

    /**
     * Problems an admin should fix, per homepage tile id.
     *
     * @param  Collection<int, MenuItem>  $tiles  homepage tiles in display order
     * @return array<int, list<string>>
     */
    public function adminWarnings(Collection $tiles): array
    {
        $warnings = [];
        $seenLinks = [];
        $seenTitles = [];
        foreach ($tiles as $tile) {
            $problems = [];
            if (blank($tile->description_en) && ($this->builtInText()[(string) $tile->key] ?? '') === '') {
                $problems[] = 'No description: the card shows only its title. Add a short description.';
            }
            $link = $this->normalisedLink((string) $this->targets->url($tile->target, $tile->fragment));
            $title = $this->normalisedTitle((string) $tile->label_en);
            if ($link !== '' && isset($seenLinks[$link])) {
                $problems[] = 'Same link as "'.$seenLinks[$link].'": only the first card is shown.';
            } elseif (isset($seenTitles[$title])) {
                $problems[] = 'Same title as an earlier card: only the first card is shown.';
            }
            $seenLinks[$link] ??= (string) $tile->label_en;
            $seenTitles[$title] = true;
            if ($problems !== []) {
                $warnings[$tile->id] = $problems;
            }
        }

        return $warnings;
    }

    private function normalisedLink(string $url): string
    {
        $url = strtolower(trim($url));
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        $fragment = (string) (parse_url($url, PHP_URL_FRAGMENT) ?? '');
        $host = (string) (parse_url($url, PHP_URL_HOST) ?? '');

        return $url === '' ? '' : preg_replace('/^www\./', '', $host).'/'.trim($path, '/').($fragment !== '' ? '#'.$fragment : '');
    }

    private function normalisedTitle(string $title): string
    {
        return (string) preg_replace('/\s+/u', ' ', mb_strtolower(trim($title)));
    }

    /**
     * Built-in descriptions for the original tiles.
     *
     * @return array<string, string>
     */
    private function builtInText(): array
    {
        return [
            'tile-malaysia' => __('Course, admission and documents'),
            'tile-student-pass-my' => __('EMGS and eVAL, followed with you'),
            'tile-singapore' => __('Diplomas and degrees in Singapore'),
            'tile-visa' => __('Tourist, business and student visa'),
            'tile-flights' => __('Student fares and group booking'),
            'tile-housing' => __('Hotels, hostels and shared rooms'),
            'tile-tours' => __('Holidays at home and abroad'),
            // Keys of the first release's tiles, still present on older databases.
            'tile-study' => __('Diplomas and degrees in Singapore'),
            'tile-students-pass' => __('Singapore Student\'s Pass guidance'),
            'tile-hotels' => __('Hotels, hostels and shared rooms'),
            'tile-explore' => __('Beaches, hills and heritage'),
        ];
    }

    /**
     * Cards used before any homepage tile is created in admin.
     *
     * @return list<array{key: string, title: string, url: string, icon: string, new_tab: bool, description: null}>
     */
    private function defaultTiles(): array
    {
        $studyUrl = $this->visible('student-consultancy') ? route('consultancy.malaysia') : route('services.show', 'student-visa');

        return [
            ['key' => 'tile-malaysia', 'title' => __('Study in Malaysia'), 'url' => $studyUrl, 'icon' => 'cap', 'new_tab' => false, 'description' => null],
            ['key' => 'tile-student-pass-my', 'title' => __('Student Pass (EMGS)'), 'url' => $studyUrl.'#student-pass', 'icon' => 'id', 'new_tab' => false, 'description' => null],
            ['key' => 'tile-visa', 'title' => __('Visa services'), 'url' => route('services.show', 'tourist-visa'), 'icon' => 'passport', 'new_tab' => false, 'description' => null],
            ['key' => 'tile-flights', 'title' => __('Air tickets'), 'url' => route('services.show', 'air-ticket'), 'icon' => 'plane', 'new_tab' => false, 'description' => null],
            ['key' => 'tile-housing', 'title' => __('Housing & arrival'), 'url' => $this->visible('hotels') ? route('hotels.index') : route('travel-services.index'), 'icon' => 'bed', 'new_tab' => false, 'description' => null],
        ];
    }
}
