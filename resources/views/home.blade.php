@extends('layouts.site')

@section('title', data_get($homeContent, 'seo.title', 'Study in Malaysia from Bangladesh | Eagle Global Hub'))
@section('meta_description', data_get($homeContent, 'seo.description'))
@section('canonical', data_get($homeContent, 'seo.canonical') ?: url()->current())
@section('robots', data_get($homeContent, 'seo.robots', 'index,follow'))
@section('og_title', data_get($homeContent, 'seo.og_title'))
@section('og_description', data_get($homeContent, 'seo.og_description'))
@section('og_image', data_get($homeContent, 'seo.og_image'))
@section('twitter_card', data_get($homeContent, 'seo.twitter_card', 'summary_large_image'))
@section('body_class', 'sg-home-body sg-body-v2 eh-body')

@php
    $settings = data_get($homeContent, 'settings', []);
    $facts = app(\App\Services\SiteFacts::class);
    $pageContent = app(\App\Services\Content\PageContent::class);
    $siteContact = $siteContact ?? [];
    $whatsappUrl = $facts->whatsappUrl(__('Hello Eagle Global Hub, I would like a free consultation.'));

    // News ticker (Admin › News ticker): null unless it is switched on and a headline is showing now.
    $newsTicker = app(\App\Services\NewsTicker::class)->forHomepage();
    // Hero numbers ("Our numbers", Admin › Business facts): shown only when the owner has entered them.
    $stats = $facts->numbers();

    // The flying plane can be switched off in Admin › Website pages › Homepage.
    $plane = app(\App\Services\Content\PageState::class)->isOn('home.plane');

    // Service cards from Admin › Menus (homepage tiles); repeated links or titles are shown once.
    $services = app(\App\Services\Content\HomepageServiceCards::class)->cards();

    // How it works: editable as the page section "how-it-works" ("- Title: text | time" per line).
    $steps = collect($pageContent->points('how-it-works'))->map(function (array $step): array {
        [$text, $time] = array_pad(array_map('trim', explode('|', $step['text'], 2)), 2, '');

        return ['title' => $step['title'], 'text' => $text, 'time' => $time];
    })->all() ?: [
        ['title' => __('Consultation'), 'text' => __('Your goals, budget and eligibility'), 'time' => ''],
        ['title' => __('Course Shortlist'), 'text' => __('With a written cost estimate'), 'time' => ''],
        ['title' => __('Offer Letter'), 'text' => __('We send your application'), 'time' => ''],
        ['title' => __('Student Pass'), 'text' => __('EMGS application, tracked'), 'time' => ''],
        ['title' => __('Fly & Settle'), 'text' => __('Ticket, housing and screening'), 'time' => ''],
    ];

    // Yearly costs in Malaysia (MYR), entered in Admin › Business facts.
    $costs = $facts->rows([
        'my_cost_tuition' => __('Tuition (diploma, private)'),
        'my_cost_housing' => __('Housing (shared room)'),
        'my_cost_food' => __('Food & transport'),
        'my_cost_visa' => __('Student Pass, insurance & medical'),
    ], 'MYR ');
    if ($facts->get('our_fee')) {
        $costs[] = ['label' => __('Our service fee'), 'value' => (preg_match('/^[\d.,\s–-]+$/u', $facts->get('our_fee')) === 1 ? 'BDT ' : '').$facts->get('our_fee')];
    }
    $costTotal = $facts->get('my_cost_total');

    $stories = $pageContent->published(\App\Enums\ContentType::SuccessStory)->take(3);
    if ($stories instanceof \Illuminate\Database\Eloquent\Collection) {
        $stories->load('cover');
    }
    $googleRating = $facts->googleRating();
    // Only real team photos are shown; without any, the team section is hidden.
    $team = rescue(fn () => \App\Models\TeamMember::query()->published()->whereNotNull('photo_path')->where('photo_path', '!=', '')->limit(4)->get(), collect(), false);
    $partners = rescue(fn () => \App\Models\Institution::query()->publiclyListed()->whereNotNull('logo_media_id')->with('logo:id,path,alt_text,width,height')->limit(18)->get(['id', 'name', 'website_url', 'logo_media_id'])->filter(fn ($partner) => $partner->logo !== null), collect(), false);

    // Study countries, places in Bangladesh and articles: only what is published now.
    $sections = app(\App\Services\Content\HomepageSections::class);
    $countries = $sections->countries();
    $places = $sections->places();
    $placeCategories = $sections->placeCategories();
    $articles = $sections->articles();
    $pageAvailable = static fn (string $route): bool => app(\App\Services\Content\PublicPageAvailability::class)->isAvailable($route);
    $countriesUrl = $countries !== [] && app(\App\Services\Content\PageState::class)->shows('home.destinations') ? '#study-destinations' : route('services.show', 'student-visa');
    $faqs = $pageContent->published(\App\Enums\ContentType::Faq)->take(5);
    $address = data_get($siteContact, 'address');
    $directionsUrl = filled($address) ? 'https://www.google.com/maps/search/?api=1&query='.urlencode((string) $address) : null;
    $schema = app(\App\Services\SiteSchema::class);
    $schemaContact = ['name' => $siteName ?? 'Eagle Global Hub LTD', 'logo' => $siteLogo ?? null, 'email' => data_get($siteContact, 'email'), 'phone' => data_get($siteContact, 'phone_e164'), 'address' => $address];
@endphp

@push('head')
    <link rel="preload" as="image" href="@pageimage('home.person', true)" type="image/webp" media="(max-width: 760px)" fetchpriority="high">
    <link rel="preload" as="image" href="@pageimage('home.person')" type="image/webp" media="(min-width: 761px)" fetchpriority="high">
    {!! $schema->script([$schema->localBusiness($schemaContact), $schema->faqPage($faqs)]) !!}
@endpush

@section('content')
<main class="eh-home">
    @include('home.hero')
    {{-- Each part is a section that staff can hide and move (Admin › Website pages › Homepage). --}}
    <div class="eh-shell eh-sections">
        @include('home.i-want-to')
        @include('home.destinations')
        @include('home.guides')
        @include('home.services')
        @include('home.visas')
        @include('home.why')
        @include('home.travel')
        @include('home.process')
        @include('home.track')
        @include('home.explore')
        @include('home.business')
        @include('home.inspired')
        @include('home.proof')
        @include('home.questions')
        @pageblocks('home')
    </div>
</main>
@endsection
