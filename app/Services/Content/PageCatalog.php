<?php

namespace App\Services\Content;

use App\Enums\ContentType;
use App\Http\Controllers\ContentPageController;
use App\Models\DestinationListing;
use App\Services\Travel\ServicePageData;
use App\Services\Travel\TravelPageContent;
use Illuminate\Support\Facades\Route;

/**
 * The public pages that Admin › Website pages can edit. Texts, sections and button
 * links are read from the page's own Blade files, so a new text in a page can be edited
 * without a change here. The photos are listed in PagePhotos.
 * Longer content has its own editor; "links" points to it.
 */
class PageCatalog
{
    private const VIEWS = 'resources/views/';

    /** Editors for content that is kept elsewhere: name => [label, route, parameters]. */
    private const EDITORS = [
        'homepage' => ['Logo, contact details and social links', 'admin.homepage.index', []],
        'menus' => ['Menus and buttons', 'admin.menus.index', []],
        'facts' => ['Business facts and numbers', 'admin.facts.edit', []],
        'faq' => ['Questions and answers', 'admin.content.index', ['type' => 'faq']],
        'team' => ['Team', 'admin.team-members.index', []],
        'media' => ['Office photos', 'admin.media.index', ['collection' => 'office']],
        'stories' => ['Success stories', 'admin.content.index', ['type' => 'success_story']],
        'legal' => ['Legal documents', 'admin.legal-documents.index', []],
        'contacts' => ['Phone numbers on the support page', 'admin.contact-directory.index', []],
        'news' => ['News ticker', 'admin.news-ticker.index', []],
        'courses' => ['Courses & intakes', 'admin.courses.index', []],
        'institutions' => ['Institutions', 'admin.institutions.index', []],
        'rules' => ['Eligibility rules', 'admin.eligibility-rules.index', []],
        'countries' => ['Study destinations', 'admin.study-destinations.index', []],
        'guides' => ['Study guides', 'admin.content.index', ['type' => 'guide']],
        'places' => ['Destinations', 'admin.destinations.index', []],
        'packages' => ['Tour packages', 'admin.tour-packages.index', []],
        'offers' => ['Offers', 'admin.offers.index', []],
        'service-countries' => ['Countries for each service', 'admin.service-destinations.index', []],
        'reviews' => ['Reviews', 'admin.reviews.index', []],
        'rewards' => ['Rewards', 'admin.rewards.index', []],
        'forums' => ['Forums', 'admin.forums.index', []],
        'articles' => ['Website content', 'admin.content.index', []],
        'hours' => ['Appointment hours', 'admin.appointments.index', []],
        'seo' => ['Search title and description', 'admin.seo.index', []],
    ];

    /**
     * key => [label, group, route or null, files, editors, page sections]
     *
     * @var array<string, array{0: string, 1: string, 2: ?string, 3: list<string>, 4?: list<string>, 5?: list<string>}>
     */
    private const PAGES = [
        'header' => ['Top of every page (header)', 'Every page', null, ['layouts/site.blade.php#header', 'partials/menus/student-visa-mega.blade.php'], ['menus', 'homepage']],
        'footer' => ['Bottom of every page (footer)', 'Every page', null, ['layouts/site.blade.php#footer', 'partials/footer-cta.blade.php', 'components/site/mobile-bar.blade.php', 'components/site/whatsapp-float.blade.php'], ['menus', 'homepage', 'facts']],
        'forms' => ['Enquiry forms', 'Every page', null, ['components/site/consultation-form.blade.php', 'components/site/quote-form.blade.php', 'partials/explore/trip-form.blade.php', 'components/site/lead-success.blade.php'], []],

        'home' => ['Homepage', 'Main pages', 'home', [
            'home.blade.php', 'home/hero.blade.php', 'home/i-want-to.blade.php', 'home/destinations.blade.php', 'home/guides.blade.php', 'home/services.blade.php',
            'home/visas.blade.php', 'home/why.blade.php', 'home/travel.blade.php', 'home/process.blade.php', 'home/track.blade.php', 'home/explore.blade.php',
            'home/business.blade.php', 'home/inspired.blade.php', 'home/proof.blade.php', 'home/questions.blade.php', 'app/Services/Content/HomepageServiceCards.php',
        ], ['homepage', 'menus', 'countries', 'places', 'articles', 'faq', 'team', 'stories', 'facts', 'news'], ['how-it-works']],
        'about' => ['About us', 'Main pages', 'about', ['public/about.blade.php', 'partials/trust/credentials.blade.php', 'app/Services/SiteFacts.php'], ['facts', 'team', 'media', 'legal', 'seo'], ['about-intro', 'about-values', 'mission', 'vision', 'why-different']],
        'why-us' => ['Why us', 'Main pages', 'why-us', ['public/why-us.blade.php', 'app/Services/Content/WhyUsContent.php'], ['faq', 'stories', 'facts', 'seo'], ['why-us', 'why-us-promises', 'why-us-steps']],
        'support' => ['Support and contact', 'Main pages', 'support', ['public/support.blade.php'], ['contacts', 'faq', 'homepage', 'facts', 'seo'], ['support-intro']],
        'b2b' => ['Partners (B2B)', 'Main pages', 'b2b.info', ['public/b2b.blade.php'], ['seo']],
        'offers' => ['Offers', 'Main pages', 'offers.index', ['offers/index.blade.php'], ['offers', 'seo']],
        'reviews' => ['Customer reviews', 'Main pages', 'reviews.index', ['reviews/index.blade.php'], ['reviews', 'seo']],
        'rewards' => ['Rewards', 'Main pages', 'rewards.index', ['rewards/index.blade.php'], ['rewards', 'seo']],
        'forums' => ['Forums', 'Main pages', 'forums.index', ['forums/index.blade.php', 'forums/category.blade.php', 'forums/thread.blade.php', 'app/Http/Controllers/ForumController.php'], ['forums', 'seo']],
        'articles' => ['Articles, stories and restaurants', 'Main pages', 'success-stories.index', ['content/index.blade.php', 'content/show.blade.php', 'app/Http/Controllers/ContentPageController.php'], ['articles', 'seo']],
        'sign-in' => ['Sign in and register', 'Main pages', 'login', ['auth/login.blade.php', 'auth/register.blade.php'], []],
        'search' => ['Search', 'Main pages', 'search', ['search/index.blade.php', 'app/Http/Controllers/SearchController.php'], []],
        'map' => ['Map', 'Main pages', 'map', ['features/map.blade.php'], ['articles', 'seo']],
        'mobile-app' => ['Mobile app', 'Main pages', 'mobile-app', ['features/mobile-app.blade.php'], ['homepage', 'seo']],

        'malaysia' => ['Study in Malaysia', 'Study pages', 'consultancy.malaysia', ['consultancy/malaysia.blade.php', 'app/Http/Controllers/Consultancy/MalaysiaStudyController.php'], ['facts', 'courses', 'institutions', 'guides', 'seo']],
        'singapore' => ['Study in Singapore', 'Study pages', 'consultancy.singapore', ['consultancy/singapore.blade.php', 'app/Http/Controllers/Consultancy/SingaporeStudyController.php'], ['facts', 'courses', 'institutions', 'guides', 'seo']],
        'study-destination' => ['Other study countries (shared headings)', 'Study pages', 'study-destinations.show', ['consultancy/destination.blade.php', 'consultancy/partials/source.blade.php'], ['countries', 'guides']],
        'guides' => ['Study guides', 'Study pages', 'consultancy.malaysia.guides.index', ['consultancy/guides.blade.php', 'app/Http/Controllers/Consultancy/SingaporeGuideIndexController.php'], ['guides', 'seo']],
        'institutions' => ['Institutions', 'Study pages', 'consultancy.malaysia.institutions.index', ['consultancy/institutions.blade.php'], ['institutions', 'seo']],
        'courses' => ['Course finder', 'Study pages', 'consultancy.malaysia.courses', ['consultancy/courses.blade.php', 'partials/tools/hero.blade.php', 'app/Http/Controllers/Consultancy/CourseFinderController.php'], ['courses', 'seo']],
        'eligibility' => ['Eligibility check', 'Study pages', 'consultancy.malaysia.eligibility', ['consultancy/eligibility.blade.php', 'partials/tools/hero.blade.php'], ['rules', 'seo']],
        'cost-calculator' => ['Cost calculator', 'Study pages', 'consultancy.malaysia.cost-calculator', ['consultancy/cost-calculator.blade.php', 'partials/tools/hero.blade.php'], ['facts', 'seo']],
        'book-appointment' => ['Book an appointment', 'Study pages', 'appointments.book', ['consultancy/book-appointment.blade.php'], ['hours', 'seo']],

        'travel-services' => ['All travel services', 'Travel and service pages', 'travel-services.index', ['travel/index.blade.php', 'app/Http/Controllers/TravelServicesController.php'], ['seo']],
        'tour-packages' => ['Tour packages', 'Travel and service pages', 'tour-packages.index', ['tour-packages/index.blade.php'], ['packages', 'seo']],
        'tour-package' => ['One tour package (shared headings)', 'Travel and service pages', 'tour-packages.show', ['tour-packages/show.blade.php'], ['packages']],
        'explore' => ['Explore Bangladesh', 'Travel and service pages', 'explore-bangladesh.index', ['explore/index.blade.php'], ['places', 'seo'], ['explore-essentials']],
        'explore-place' => ['One place in Bangladesh (shared headings)', 'Travel and service pages', 'explore-bangladesh.show', ['explore/show.blade.php'], ['places']],
        'service' => ['All service pages (shared headings)', 'Travel and service pages', 'services.show', ['services/template.blade.php'], ['facts', 'service-countries', 'packages']],
        'enquiry' => ['Service enquiry form', 'Travel and service pages', 'service-enquiries.create', ['service-enquiries/create.blade.php'], []],

        'legal-documents' => ['Company credentials', 'Legal pages', 'legal-documents.index', ['public/legal-documents.blade.php'], ['legal', 'seo']],
        'privacy' => ['Privacy policy', 'Legal pages', 'privacy', ['public/privacy.blade.php'], ['seo'], ['privacy-policy']],
        'terms' => ['Terms and conditions', 'Legal pages', 'terms', ['public/terms.blade.php'], ['seo'], ['terms']],
    ];

    /** Pages for one service with their own online search, shown while a provider is live. */
    private const SEARCH_VIEWS = ['hotels' => ['hotels/index.blade.php'], 'tours' => ['tours/index.blade.php'], 'visa' => ['visa/index.blade.php']];

    /** Extras that can be switched off: page => key => name. */
    private const OPTIONS = ['home' => ['plane' => 'Flying plane', 'animations' => 'Animations']];

    private const SEARCH_LABEL = 'Online search page (shown while a provider is connected)';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $pages = null;

    /** @var array<string, array{groups: list<array{label: string, texts: list<string>}>, blocks: array<string, string>, links: array<string, string>}> */
    private array $read = [];

    public function __construct(private ServicePageData $services, private TravelPageContent $travel) {}

    /** @return array<string, array{label: string, group: string, route: ?string, params: array<string, string>, files: list<string>, editors: list<string>, sections: list<string>, service: ?string}> */
    public function pages(): array
    {
        if ($this->pages !== null) {
            return $this->pages;
        }

        $pages = [];
        foreach (self::PAGES as $key => $page) {
            $pages[$key] = ['label' => $page[0], 'group' => $page[1], 'route' => $page[2], 'params' => [], 'files' => $page[3], 'editors' => $page[4] ?? [], 'sections' => $page[5] ?? [], 'service' => null];
        }
        foreach ($this->services->slugs() as $slug) {
            $route = $this->services->routeName($slug);
            $pages['service-'.$slug] = [
                'label' => (string) $this->services->title($slug), 'group' => 'Travel and service pages',
                'route' => $route ?? 'services.show', 'params' => $route === null ? ['slug' => $slug] : [],
                'files' => self::SEARCH_VIEWS[$slug] ?? [], 'editors' => ['facts', 'service-countries', 'seo'], 'sections' => [], 'service' => $slug,
            ];
        }

        return $this->pages = $pages;
    }

    /** @return array<string, mixed>|null */
    public function find(string $page): ?array
    {
        return $this->pages()[$page] ?? null;
    }

    /** The page itself, when it can be opened without choosing a record first. */
    public function url(string $page): ?string
    {
        $entry = $this->find($page);
        if ($entry === null || ! Route::has((string) $entry['route'])) {
            return $entry !== null && $entry['route'] === null ? route('home') : null;
        }
        $needed = Route::getRoutes()->getByName($entry['route'])?->parameterNames() ?? [];

        return array_diff($needed, array_keys($entry['params'])) === [] ? route($entry['route'], $entry['params']) : null;
    }

    /** The page sends visitors to the homepage until its first item is published. */
    public function isWaitingForContent(string $page): bool
    {
        $name = (string) ($this->find($page)['route'] ?? '');
        $route = Route::getRoutes()->getByName($name);

        return $route !== null && in_array('has-content', $route->gatherMiddleware(), true)
            && ! app(PublicPageAvailability::class)->isAvailable($name);
    }

    /** @return list<array{label: string, texts: list<string>}> */
    public function groups(string $page): array
    {
        return $this->read($page)['groups'];
    }

    /** @return list<string> */
    public function sources(string $page): array
    {
        return array_merge(...array_column($this->groups($page), 'texts'), ...[[]]);
    }

    /** @return array<string, string> key => label */
    public function blocks(string $page): array
    {
        return $this->read($page)['blocks'];
    }

    /** @return array<string, array{label: string, default: string, alt: string}> */
    public function images(string $page): array
    {
        return PagePhotos::forPage($page);
    }

    /** @return array<string, string> key => name */
    public function options(string $page): array
    {
        return self::OPTIONS[$page] ?? [];
    }

    /** @return array<string, string> key => text of the button */
    public function links(string $page): array
    {
        return $this->read($page)['links'];
    }

    /** @return list<array{label: string, route: string, params: array<string, string>}> */
    public function editors(string $page): array
    {
        $entry = $this->find($page) ?? ['editors' => [], 'sections' => []];
        $sections = array_map(fn (string $slug): array => [
            'label' => ContentType::pageSections()[$slug] ?? $slug, 'route' => 'admin.content.section', 'params' => ['slug' => $slug],
        ], $entry['sections']);

        return [...$sections, ...array_map(fn (string $name): array => array_combine(['label', 'route', 'params'], self::EDITORS[$name]), $entry['editors'])];
    }

    /** Which other pages show the same text, so that nobody changes them by accident. */
    public function alsoOn(string $page, string $source): int
    {
        static $uses = null;
        if ($uses === null) {
            $uses = [];
            foreach (array_keys($this->pages()) as $key) {
                foreach ($this->sources($key) as $text) {
                    $uses[$text] = ($uses[$text] ?? 0) + 1;
                }
            }
        }

        return ($uses[$source] ?? 1) - 1;
    }

    /** @return array{groups: list<array{label: string, texts: list<string>}>, blocks: array<string, string>, links: array<string, string>} */
    private function read(string $page): array
    {
        if (isset($this->read[$page])) {
            return $this->read[$page];
        }
        $entry = $this->find($page) ?? ['files' => [], 'service' => null];
        $found = ['groups' => [], 'blocks' => [], 'links' => []];
        $groups = $entry['service'] === null ? [] : $this->services->sources($entry['service']);
        if (isset(self::SEARCH_VIEWS[$entry['service']])) {
            $groups[self::SEARCH_LABEL] = array_values($this->travel->defaults()[$entry['service']] ?? []);
        }
        if ($page === 'articles') {
            $groups['Headings of the list pages'] = ContentPageController::listingTexts();
        }
        if ($page === 'explore-place') {
            $groups['Headings of the lists'] = array_values(DestinationListing::TYPES);
        }
        foreach ($entry['files'] as $index => $file) {
            $this->readFile($file, $this->firstLabel($entry, $file, $index), $groups, $found);
        }

        $seen = [];
        foreach ($groups as $label => $texts) {
            $texts = array_values(array_filter(array_unique($texts), static function (string $text) use (&$seen): bool {
                $new = trim($text) !== '' && ! isset($seen[$text]);
                $seen[$text] = true;

                return $new;
            }));
            if ($texts !== []) {
                $found['groups'][] = ['label' => $label, 'texts' => $texts];
            }
        }

        return $this->read[$page] = $found;
    }

    /** @param array<string, mixed> $entry */
    private function firstLabel(array $entry, string $file, int $index): string
    {
        return match (true) {
            $entry['service'] !== null => self::SEARCH_LABEL,
            str_contains($file, 'consultation-form') => 'Consultation form',
            str_contains($file, 'quote-form') => 'Quote form',
            str_contains($file, 'trip-form') => 'Trip form',
            str_contains($file, 'lead-success') => 'Message after sending',
            str_contains($file, 'student-visa-mega') => 'Student Visa menu',
            str_contains($file, 'footer-cta') => 'Coloured band above the footer',
            str_contains($file, 'mobile-bar'), str_contains($file, 'whatsapp-float') => 'Buttons on phones',
            $index === 0, str_contains($file, 'home/hero') => 'Top of the page and lists',
            default => 'Other texts',
        };
    }

    /**
     * @param  array<string, list<string>>  $groups
     * @param  array<string, mixed>  $found
     */
    private function readFile(string $file, string $label, array &$groups, array &$found): void
    {
        [$path, $part] = array_pad(explode('#', $file, 2), 2, null);
        $code = (string) @file_get_contents(base_path(str_starts_with($path, 'app/') ? $path : self::VIEWS.$path));
        if ($part !== null) {
            // The shared layout: everything above the page belongs to the header, the rest to the footer.
            [$header, $footer] = array_pad(explode('<footer', $code, 2), 2, '');
            $code = $part === 'header' ? $header : $footer;
        }

        $text = "'((?:[^'\\\\]|\\\\.)*)'";
        preg_match_all("/@pageblock\(\s*'[\w-]+\.([\w-]+)',\s*{$text}\)|(@endpageblock)|@pagelink\(\s*'[\w-]+\.([\w-]+)'.*?,\s*{$text}\)\"|\b(?:__|trans_choice)\(\s*{$text}/s", $code, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        $current = $label;
        foreach ($matches as $match) {
            $match = array_pad($match, 7, null);
            if ($match[1] !== null) {
                $current = $found['blocks'][$match[1]] = $this->plain($match[2]);
            } elseif ($match[3] !== null) {
                $current = $label;
            } elseif ($match[4] !== null) {
                $found['links'][$match[4]] = $this->plain($match[5]);
            } elseif ($match[6] !== null) {
                $groups[$current][] = $this->plain($match[6]);
            }
        }
    }

    /** The text inside a single-quoted PHP string. */
    private function plain(string $quoted): string
    {
        return strtr($quoted, ["\\'" => "'", '\\\\' => '\\']);
    }
}
