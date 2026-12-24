<?php

namespace App\Services\Admin;

use App\Models\BillingDocument;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The admin sidebar and the quick search. Labels are translation keys: the
 * sidebar shows the chosen language, the search finds both.
 */
class AdminMenu
{
    /**
     * Section => pages. A page is [label, route, parameters, extra search words, route patterns that mark it as current].
     *
     * @var array<string, list<array{0: string, 1: string, 2?: array<string, string>, 3?: string, 4?: list<string>}>>
     */
    private const SECTIONS = [
        'Overview' => [
            ['Dashboard', 'dashboard', [], 'home start'],
            ['Approvals', 'admin.content.approvals', [], 'content approval owner review', ['admin.content.approvals*']],
            ['Reports', 'admin.reports.index', [], 'statistics figures'],
        ],
        'Customers & Enquiries' => [
            ['Service enquiries', 'admin.service-enquiries.index', [], 'visa hotel tour lead customer'],
            ['Flight enquiries', 'admin.flight-enquiries.index', [], 'ticket air fare'],
            ['Bookings', 'admin.bookings.index', [], 'flight order ticket'],
            ['Agents', 'admin.agents.index', [], 'b2b partner'],
            ['Affiliates', 'admin.affiliates.index', [], 'referral partner'],
            ['SMS and WhatsApp', 'admin.messages.index', [], 'message template'],
            ['Forums', 'admin.forums.index', [], 'community post moderation'],
            ['Rewards', 'admin.rewards.index', [], 'points loyalty'],
        ],
        'Study Abroad' => [
            ['Student enquiries', 'admin.student-enquiries.index', [], 'lead consultation'],
            ['Students', 'admin.students.index', [], 'profile'],
            ['Applications', 'admin.student-applications.index', [], 'student visa documents admission'],
            ['Appointments', 'admin.appointments.index', [], 'consultation meeting booking hours'],
            ['Institutions', 'admin.institutions.index', [], 'university college'],
            ['Courses & intakes', 'admin.courses.index', [], 'subject tuition'],
            ['Eligibility rules', 'admin.eligibility-rules.index', [], 'gpa ielts requirement'],
            ['Study destinations', 'admin.study-destinations.index', [], 'country malaysia singapore'],
            ['Upcoming success', 'admin.success-pipeline.index', [], 'offer follow-up'],
        ],
        'Travel & Tours' => [
            ['Tour packages', 'admin.tour-packages.index', [], 'price day plan'],
            ['Destinations', 'admin.destinations.index', [], 'explore bangladesh place'],
            ['Offers', 'admin.offers.index', [], 'promotion discount'],
            ['Services & countries', 'admin.service-destinations.index', [], 'visa service destination'],
        ],
        'Finance' => [
            ['Quotations', 'admin.billing.index', ['type' => 'quotations'], 'quote price offer'],
            ['Invoices', 'admin.billing.index', ['type' => 'invoices'], 'bill'],
            ['Dues', 'admin.dues.index', [], 'overdue unpaid balance'],
            ['Payments', 'admin.payments.index', [], 'receipt verify money'],
            ['Online payments', 'admin.online-payments.index', [], 'bkash sslcommerz card'],
            ['Refunds', 'admin.refunds.index', [], 'money back'],
        ],
        'Website' => [
            ['Website pages', 'admin.pages.index', [], 'edit page text photo button section about why us support privacy terms header footer', ['admin.pages.*']],
            ['Homepage', 'admin.homepage.index', [], 'hero banner slider front page logo social link phone email'],
            ['Website content', 'admin.content.index', [], 'faq article guide page section success story restaurant', ['admin.content.index', 'admin.content.create', 'admin.content.edit', 'admin.content.preview']],
            ['Media library', 'admin.media.index', [], 'photo image picture'],
            ['Menus & branding', 'admin.menus.index', [], 'header footer navigation logo'],
            ['Business facts', 'admin.facts.edit', [], 'licence address phone company'],
            ['Contact directory', 'admin.contact-directory.index', [], 'phone number whatsapp'],
            ['Team', 'admin.team-members.index', [], 'staff people'],
            ['News ticker', 'admin.news-ticker.index', [], 'headline notice'],
            ['Reviews', 'admin.reviews.index', [], 'rating testimonial'],
            ['Legal documents', 'admin.legal-documents.index', [], 'licence certificate pdf'],
            ['SEO & redirects', 'admin.seo.index', [], 'google search title description'],
            ['Translations', 'admin.translations.index', [], 'bengali english language text'],
        ],
        'System' => [
            ['Users', 'admin.users.index', [], 'account login staff password'],
            ['Roles & permissions', 'admin.roles.index', [], 'access'],
            ['Settings', 'admin.settings.manage', [], 'configuration', ['admin.settings.*']],
            ['Feature control', 'admin.features.index', [], 'on off switch'],
            ['API & integrations', 'admin.integrations.index', [], 'connection provider duffel'],
            ['Backups', 'admin.backups.index', [], 'restore copy'],
            ['Activity logs', 'admin.activity-logs.index', [], 'history audit'],
            ['System logs', 'admin.system-logs.index', [], 'error'],
            ['Launch checklist', 'admin.launch-checklist', [], 'ready website', ['admin.launch-checklist']],
            ['Lists', 'admin.master-data.manage', [], 'country city currency language category master data', ['admin.master-data.*', 'admin.currencies.*', 'admin.languages.*', 'admin.categories.*']],
        ],
    ];

    /**
     * Things to do, for the quick search and the dashboard buttons.
     *
     * @var array<string, array{0: string, 1: string, 2?: array<string, string>, 3?: string}>
     */
    private const ACTIONS = [
        'tour-package' => ['Add a tour package', 'admin.tour-packages.create'],
        'destination' => ['Add a destination', 'admin.destinations.create', [], 'place explore bangladesh'],
        'offer' => ['Add an offer', 'admin.offers.create', [], 'promotion discount'],
        'faq' => ['Add an FAQ', 'admin.content.create', ['type' => 'faq'], 'question answer'],
        'guide' => ['Add a study guide', 'admin.content.create', ['type' => 'guide'], 'article'],
        'article' => ['Add a travel article', 'admin.content.create', ['type' => 'inspiration'], 'inspiration blog'],
        'story' => ['Add a success story', 'admin.content.create', ['type' => 'success_story'], 'student'],
        'section' => ['Edit page text', 'admin.pages.index', [], 'page section about support privacy terms'],
        'team' => ['Add a team member', 'admin.team-members.create', [], 'staff'],
        'news' => ['Add a news headline', 'admin.news-ticker.create', [], 'ticker notice'],
        'photo' => ['Upload a photo', 'admin.media.store', [], 'image picture media'],
        'invoice' => ['New invoice', 'admin.billing.create', ['type' => 'invoices'], 'bill'],
        'quotation' => ['New quotation', 'admin.billing.create', ['type' => 'quotations'], 'quote price'],
        'verify' => ['Verify payments', 'admin.payments.verify', [], 'check money'],
        'overdue' => ['See overdue invoices', 'admin.dues.index', ['period' => 'overdue'], 'unpaid late'],
        'student' => ['Add a student', 'admin.students.create'],
        'institution' => ['Add an institution', 'admin.institutions.create', [], 'university college'],
        'agent' => ['Add an agent', 'admin.agents.create', [], 'partner b2b'],
        'affiliate' => ['Add an affiliate', 'admin.affiliates.create', [], 'referral'],
        'user' => ['Add a user', 'admin.users.create', [], 'staff account login'],
        'menu-item' => ['Add a menu item', 'admin.menus.create', ['location' => 'header'], 'navigation header footer'],
        'countries' => ['Countries and cities', 'admin.master-data.manage'],
        'currencies' => ['Currencies', 'admin.currencies.manage', [], 'money rate'],
        'languages' => ['Languages', 'admin.languages.manage'],
        'categories' => ['Categories', 'admin.categories.manage'],
        'two-factor' => ['Two-factor authentication', 'two-factor.setup', [], '2fa security phone'],
    ];

    /** Actions that are checked against a POST or PATCH route but open a page. */
    private const ACTION_PAGES = [
        'photo' => ['admin.media.index', []],
        'verify' => ['admin.payments.index', ['status' => 'pending_verification']],
    ];

    /** @var list<array{0: string, 1: string}> tabs of the "Lists" page */
    public const LISTS = [
        ['Countries and cities', 'admin.master-data.manage'],
        ['Currencies', 'admin.currencies.manage'],
        ['Languages', 'admin.languages.manage'],
        ['Categories', 'admin.categories.manage'],
    ];

    public function __construct(private AdminAccess $access) {}

    /**
     * Only the pages this person may open; empty sections are left out.
     *
     * @return list<array{key: string, label: string, active: bool, items: list<array{label: string, other: string, url: string, active: bool, words: string}>}>
     */
    public function for(User $user, Request $request): array
    {
        $sections = [];
        foreach (self::SECTIONS as $section => $pages) {
            $items = [];
            foreach ($pages as $page) {
                [$label, $route, $parameters, $words] = [$page[0], $page[1], $page[2] ?? [], $page[3] ?? ''];
                if ($this->access->allows($user, $route)) {
                    $items[] = [...$this->names($label), 'url' => route($route, $parameters), 'active' => $this->isCurrent($request, $route, $parameters, $page[4] ?? null), 'words' => $words];
                }
            }
            if ($items !== []) {
                $sections[] = ['key' => str($section)->slug()->toString(), 'label' => __($section), 'active' => collect($items)->contains('active', true), 'items' => $items];
            }
        }

        return $sections;
    }

    /**
     * @param  list<string>|null  $only
     * @return array<string, array{label: string, other: string, url: string, words: string}>
     */
    public function actions(User $user, ?array $only = null): array
    {
        $actions = [];
        foreach ($only ?? array_keys(self::ACTIONS) as $key) {
            $action = self::ACTIONS[$key];
            if ($this->access->allows($user, $action[1])) {
                [$route, $parameters] = self::ACTION_PAGES[$key] ?? [$action[1], $action[2] ?? []];
                $actions[$key] = [...$this->names($action[0]), 'url' => route($route, $parameters), 'words' => $action[3] ?? ''];
            }
        }

        return $actions;
    }

    /**
     * Everything the search box can offer this person.
     *
     * @param  list<array{key: string, label: string, active: bool, items: list<array{label: string, other: string, url: string, active: bool, words: string}>}>  $sections
     * @return list<array{label: string, other: string, url: string, words: string, group: string}>
     */
    public function searchable(User $user, array $sections): array
    {
        $entries = [];
        foreach ($sections as $section) {
            foreach ($section['items'] as $item) {
                $entries[] = ['label' => $item['label'], 'other' => $item['other'], 'url' => $item['url'], 'words' => $item['words'], 'group' => $section['label']];
            }
        }
        foreach ($this->actions($user) as $action) {
            $entries[] = [...$action, 'group' => __('Action')];
        }

        return $entries;
    }

    /** @return list<string> every label, for the translation test */
    public static function labels(): array
    {
        return [
            ...array_keys(self::SECTIONS),
            ...collect(self::SECTIONS)->flatten(1)->pluck(0)->all(),
            ...array_values(array_map(fn (array $action): string => $action[0], self::ACTIONS)),
            ...array_column(self::LISTS, 0),
        ];
    }

    /** @return array{label: string, other: string} the name in the chosen language and in the other one */
    private function names(string $label): array
    {
        $english = __($label, [], 'en');
        $bengali = __($label, [], 'bn');

        return app()->getLocale() === 'bn' ? ['label' => $bengali, 'other' => $english] : ['label' => $english, 'other' => $bengali];
    }

    /**
     * @param  array<string, string>  $parameters
     * @param  list<string>|null  $patterns
     */
    private function isCurrent(Request $request, string $route, array $parameters, ?array $patterns): bool
    {
        if (str_starts_with($route, 'admin.billing.')) {
            $document = $request->route('document');
            $type = $request->route('type') ?? ($document instanceof BillingDocument ? $document->type.'s' : null);

            return $request->routeIs('admin.billing.*') && $type === $parameters['type'];
        }

        return $request->routeIs(...($patterns ?? [str_contains($route, '.') ? substr($route, 0, (int) strrpos($route, '.')).'.*' : $route, $route]));
    }
}
