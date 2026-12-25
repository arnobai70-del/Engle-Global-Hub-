<?php

namespace App\Services\Content;

use Illuminate\Support\Facades\Storage;

/**
 * Every photo of the public pages that Admin › Website pages can change: its built-in file,
 * its name in the form and its built-in description (alt text). A photo named "x.webp" may
 * have a smaller "x-mobile.webp" beside it, for phones and small tiles; uploads get one too.
 */
class PagePhotos
{
    /** The Creative Commons photos, whose credit must stay visible: file => [credit, source]. */
    private const CREDITS = [
        'images/polish/plane-climb.webp' => ['Plane by ThiagoPM', 'https://www.flickr.com/photos/thpm/16991677945'],
        'images/polish/study.webp' => ['Books by Jay Tamboli', 'https://www.flickr.com/photos/jaytamboli/3114225003'],
        'images/polish/student-pass.webp' => ['Pen by Nam-ho Park', 'https://www.flickr.com/photos/namho/7857993164'],
        'images/polish/visa.webp' => ['Passport stamps by Darren Foreman', 'https://www.flickr.com/photos/dsf/12692000325'],
        'images/polish/housing.webp' => ['Bedroom by Megan Robertson', 'https://www.flickr.com/photos/megrobertson/8375509472/'],
    ];

    private const TOP = 'Photo at the top';

    /**
     * page => photo => [built-in file, name in the form, built-in description]. An empty
     * description means the photo is decoration only.
     *
     * @var array<string, array<string, array{0: string, 1: string, 2: string}>>
     */
    private const PHOTOS = [
        'home' => [
            'hero' => ['images/malaysia/petronas-towers-night.webp', 'Photo in the three windows', 'Petronas Towers in Kuala Lumpur at night'],
            'hero-mobile' => ['images/malaysia/petronas-towers-night-mobile.webp', 'Photo in the windows on phones', ''],
            'feature' => ['images/malaysia/kuala-lumpur-skyline.webp', 'Background of the first service card', ''],
            'estimate' => ['images/malaysia/kuala-lumpur-day.webp', 'Photo above the cost estimate', ''],
            'faq' => ['images/malaysia/petronas-towers-night-mobile.webp', 'Photo beside the questions', ''],
        ],
        'sign-in' => ['side' => ['images/malaysia/petronas-towers-night.webp', 'Photo beside the form', '']],
        'about' => ['hero' => ['images/pages/dhaka-river.webp', self::TOP, 'Dhaka city from above']],
        'why-us' => ['hero' => ['images/malaysia/kuala-lumpur-day.webp', self::TOP, 'Kuala Lumpur city in daylight']],
        'support' => ['hero' => ['images/pages/dhaka-skyline.webp', self::TOP, 'Dhaka city skyline with green trees']],
        'b2b' => ['hero' => ['images/pages/glass-tower.webp', self::TOP, 'A tall glass building']],
        'offers' => ['hero' => ['images/pages/beach.webp', self::TOP, 'A boat beside a tropical beach']],
        'reviews' => ['hero' => ['images/pages/clouds.webp', self::TOP, 'An aircraft wing above pink clouds']],
        'rewards' => ['hero' => ['images/pages/clouds.webp', self::TOP, 'An aircraft wing above pink clouds']],
        'forums' => ['hero' => ['images/pages/desk.webp', self::TOP, 'A laptop, a notepad and a cup of coffee on a desk']],
        'articles' => ['hero' => ['images/pages/notebook.webp', self::TOP, 'A notebook and a pen on a wooden desk']],
        'map' => ['hero' => ['images/pages/map-pins.webp', self::TOP, 'Pins on a map']],
        'mobile-app' => ['hero' => ['images/pages/phone.webp', self::TOP, 'A phone in a hand']],
        'malaysia' => ['hero' => ['images/malaysia/kuala-lumpur-skyline.webp', self::TOP, 'Kuala Lumpur skyline, Malaysia']],
        'singapore' => ['hero' => ['images/singapore/marina-bay.webp', self::TOP, 'Marina Bay, Singapore']],
        'study-destination' => ['hero' => ['images/pages/graduation.webp', 'Photo for countries without their own', 'A graduation cap']],
        'guides' => ['hero' => ['images/pages/notebook.webp', self::TOP, 'A notebook and a pen on a wooden desk']],
        'institutions' => ['hero' => ['images/pages/bookshelves.webp', self::TOP, 'Bookshelves in a library']],
        'courses' => ['hero' => ['images/pages/bookshelves.webp', self::TOP, 'Bookshelves in a library']],
        'eligibility' => ['hero' => ['images/pages/graduation.webp', self::TOP, 'A graduation cap']],
        'cost-calculator' => ['hero' => ['images/pages/calculator.webp', self::TOP, 'A calculator, a pen and a notebook']],
        'book-appointment' => ['hero' => ['images/pages/calendar.webp', self::TOP, 'A calendar on a desk']],
        'travel-services' => ['hero' => ['images/pages/suitcase.webp', self::TOP, 'A blue suitcase ready for a trip']],
        'tour-packages' => ['hero' => ['images/pages/beach.webp', self::TOP, 'A boat beside a tropical beach']],
        'tour-package' => ['hero' => ['images/pages/clouds.webp', 'Photo for packages without their own', 'An aircraft wing above pink clouds']],
        'explore' => ['hero' => ['images/pages/lalbagh-fort.webp', self::TOP, 'Lalbagh Fort in Dhaka']],
        'explore-place' => ['hero' => ['images/pages/clouds.webp', 'Photo for places without their own', 'An aircraft wing above pink clouds']],
        'service-visa' => ['hero' => ['images/pages/map-pins.webp', self::TOP, 'Pins on a map']],
        'service-tourist-visa' => ['hero' => ['images/pages/suitcase.webp', self::TOP, 'A blue suitcase ready for a trip']],
        'service-business-visa' => ['hero' => ['images/pages/desk.webp', self::TOP, 'A laptop, a notepad and a cup of coffee on a desk']],
        'service-work-visa' => ['hero' => ['images/pages/glass-tower.webp', self::TOP, 'A tall glass building']],
        'service-student-visa' => ['hero' => ['images/pages/graduation.webp', self::TOP, 'A graduation cap']],
        'service-air-ticket' => ['hero' => ['images/pages/plane-wing.webp', self::TOP, 'An aircraft wing above the clouds']],
        'service-flights' => ['hero' => ['images/pages/plane-wing.webp', self::TOP, 'An aircraft wing above the clouds']],
        'service-business-class' => ['hero' => ['images/pages/business-class.webp', self::TOP, 'Business class seats in an aircraft']],
        'service-hotels' => ['hero' => ['images/pages/hotel-room.webp', self::TOP, 'A bright hotel room']],
        'service-tours' => ['hero' => ['images/pages/bandarban.webp', self::TOP, 'Green hills in Bandarban, Bangladesh']],
        'service-holiday-packages' => ['hero' => ['images/pages/beach.webp', self::TOP, 'A boat beside a tropical beach']],
        'service-group-tours' => ['hero' => ['images/pages/coxs-bazar.webp', self::TOP, "The beach at Cox's Bazar, Bangladesh"]],
        'service-private-tours' => ['hero' => ['images/pages/tea-garden.webp', self::TOP, 'A tea garden in Sylhet, Bangladesh']],
        'service-trains' => ['hero' => ['images/pages/train.webp', self::TOP, 'A passenger train in a forest in Bangladesh']],
        'service-bus' => ['hero' => ['images/pages/bus.webp', self::TOP, 'A coach at dusk']],
        'service-cars' => ['hero' => ['images/pages/car.webp', self::TOP, 'A red car on an open road']],
        'service-bike' => ['hero' => ['images/pages/motorcycle.webp', self::TOP, 'The road seen from a motorcycle']],
        'service-foreigner-support' => ['hero' => ['images/pages/lalbagh-fort.webp', self::TOP, 'Lalbagh Fort in Dhaka']],
        'service-export-import' => ['hero' => ['images/pages/container-ship.webp', self::TOP, 'A container ship entering a port']],
        'service-civil-construction' => ['hero' => ['images/pages/cranes.webp', self::TOP, 'Cranes on a building site']],
    ];

    /**
     * The built-in photo of a homepage card: part of its link => photo. The first match counts. The five
     * "polish" photos are drawn by public/css/egh-polish.css, which chooses them in the same way.
     */
    private const CARDS = [
        'air-ticket' => 'images/polish/plane-climb.webp',
        'hotels' => 'images/polish/housing.webp',
        'visa' => 'images/polish/visa.webp',
        'student-pass' => 'images/polish/student-pass.webp',
        'study-in-malaysia' => 'images/polish/study.webp',
        'study-in-singapore' => 'images/singapore/marina-bay.webp',
        'study-in' => 'images/pages/graduation.webp',
        'explore-bangladesh' => 'images/pages/lalbagh-fort.webp',
        'tour-packages' => 'images/pages/beach.webp',
        'travel-services' => 'images/pages/suitcase.webp',
        'flights' => 'images/pages/plane-wing.webp',
        'tours' => 'images/pages/bandarban.webp',
    ];

    /** Built-in photos of real places in Bangladesh, for places without a photo of their own: slug => photo. */
    private const PLACES = [
        'coxs-bazar' => 'images/pages/coxs-bazar.webp',
        'bandarban-hill-tracts' => 'images/pages/bandarban.webp',
        'sylhet' => 'images/pages/tea-garden.webp',
        'old-dhaka' => 'images/pages/lalbagh-fort.webp',
    ];

    /** A photo of exactly this place, or null: another place is never shown under its name. */
    public static function place(string $slug, bool $small = false): ?string
    {
        $file = self::PLACES[$slug] ?? null;

        return $file === null ? null : self::address(asset($small ? self::small($file) : $file));
    }

    /** @return array<string, array{label: string, default: string, alt: string}> */
    public static function forPage(string $page): array
    {
        return array_map(fn (array $photo): array => ['label' => $photo[1], 'default' => $photo[0], 'alt' => $photo[2]], self::PHOTOS[$page] ?? []);
    }

    /** @return array{label: string, default: string, alt: string}|null */
    public static function find(string $page, string $photo): ?array
    {
        return self::forPage($page)[$photo] ?? null;
    }

    /** The photo of a service, for its own page and for cards that lead there. */
    public static function ofService(string $slug): string
    {
        $slug = ['flights' => 'air-ticket', 'visa-info' => 'visa'][$slug] ?? $slug;

        return match (true) {
            isset(self::PHOTOS['service-'.$slug]) => 'service-'.$slug.'.hero',
            isset(self::PHOTOS[$slug]['hero']) => $slug.'.hero',
            $slug === 'explore-bangladesh' => 'explore.hero',
            default => 'travel-services.hero',
        };
    }

    /** @return list<string> every built-in description, for the translation check */
    public static function descriptions(): array
    {
        return array_values(array_unique(array_filter(array_merge(...array_map(fn (array $photos): array => array_column($photos, 2), array_values(self::PHOTOS))))));
    }

    /** The built-in photo of a homepage card, chosen by where the card leads. Null: the drawn icon is shown. */
    public static function cardDefault(string $url): ?string
    {
        $url = strtolower($url);
        foreach (self::CARDS as $part => $file) {
            if (str_contains($url, $part)) {
                return $file;
            }
        }
        $slug = basename((string) parse_url($url, PHP_URL_PATH));

        return self::find('service-'.$slug, 'hero')['default'] ?? null;
    }

    /** The smaller copy of a built-in photo when there is one, otherwise the photo. */
    public static function small(string $file): string
    {
        $small = self::smallName($file);

        return is_file(public_path($small)) ? $small : $file;
    }

    public static function smallName(string $file): string
    {
        return preg_replace('/\.\w+$/', '', $file).'-mobile.webp';
    }

    /** An uploaded photo, or its smaller copy when that is wanted and exists. */
    public static function uploadedUrl(string $path, bool $small = false): string
    {
        $disk = Storage::disk('public');
        $copy = self::smallName($path);

        return self::address($disk->url($small && $disk->exists($copy) ? $copy : $path));
    }

    /** A full address that is safe inside url('…') in a style attribute. */
    public static function address(string $url): string
    {
        return strtr(url($url), ["'" => '%27', '"' => '%22', '(' => '%28', ')' => '%29', '\\' => '%5C', ' ' => '%20', '<' => '%3C', '>' => '%3E', "\n" => '', "\r" => '']);
    }

    /**
     * Credits for the Creative Commons photos on the website now.
     *
     * @return list<array{text: string, url: string}>
     */
    public static function credits(): array
    {
        // The plane is part of the design (contact band, air tickets), so it is always in use.
        $used = ['images/polish/plane-climb.webp' => true];
        foreach (app(HomepageServiceCards::class)->cards() as $card) {
            if ($card['photo_default'] !== null) {
                $used[$card['photo_default']] = true;
            }
        }

        return array_map(fn (array $credit): array => ['text' => $credit[0], 'url' => $credit[1]], array_values(array_intersect_key(self::CREDITS, $used)));
    }
}
