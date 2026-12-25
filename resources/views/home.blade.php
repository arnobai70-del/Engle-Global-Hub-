@extends('layouts.site')

@section('title', data_get($homeContent, 'seo.title', 'Study in Malaysia from Bangladesh | Eagle Global Hub'))
@section('meta_description', data_get($homeContent, 'seo.description'))
@section('canonical', data_get($homeContent, 'seo.canonical') ?: url()->current())
@section('robots', data_get($homeContent, 'seo.robots', 'index,follow'))
@section('og_title', data_get($homeContent, 'seo.og_title'))
@section('og_description', data_get($homeContent, 'seo.og_description'))
@section('og_image', data_get($homeContent, 'seo.og_image'))
@section('twitter_card', data_get($homeContent, 'seo.twitter_card', 'summary_large_image'))
@section('body_class', 'sg-home-body sg-body-v2')

@php
    $settings = data_get($homeContent, 'settings', []);
    $facts = app(\App\Services\SiteFacts::class);
    $pageContent = app(\App\Services\Content\PageContent::class);
    $siteContact = $siteContact ?? [];
    $whatsappUrl = $facts->whatsappUrl(__('Hello Eagle Global Hub, I would like a free consultation.'));

    // News ticker (Admin › News ticker): null unless it is switched on and a headline is showing now.
    $newsTicker = app(\App\Services\NewsTicker::class)->forHomepage();
    $pageAssetVersion = static fn (string $file): string => ($modifiedAt = @filemtime(public_path($file))) ? '?v='.$modifiedAt : '';

    // Hero numbers ("Our numbers", Admin › Business facts): shown only when the owner has entered them.
    $stats = $facts->numbers();

    // The flying plane can be switched off in Admin › Website pages › Homepage.
    $plane = app(\App\Services\Content\PageState::class)->isOn('home.plane');

    $trust = array_values(array_filter([
        $facts->get('trade_licence_no') ? ['icon' => 'shield', 'text' => __('Registered company · Trade licence :number', ['number' => $facts->get('trade_licence_no')])] : null,
        filled(data_get($siteContact, 'address')) ? ['icon' => 'pin', 'text' => __('Walk-in office in Gulshan, Dhaka')] : null,
        ['icon' => 'doc', 'text' => __('Written fee quote before you pay')],
        ['icon' => 'chat', 'text' => __('Bangla & English support')],
    ]));

    // Service cards from Admin › Menus (homepage tiles); repeated links or titles are shown once.
    $services = app(\App\Services\Content\HomepageServiceCards::class)->cards();

    // How it works: editable as the page section "how-it-works" ("- Title: text | time" per line).
    // Default timings are our own process or EMGS's published figures; admission time is set by each institution.
    $steps = collect($pageContent->points('how-it-works'))->map(function (array $step): array {
        [$text, $time] = array_pad(array_map('trim', explode('|', $step['text'], 2)), 2, '');

        return ['title' => $step['title'], 'text' => $text, 'time' => $time];
    })->all() ?: [
        ['title' => __('Free consultation'), 'text' => __('Goals, budget and eligibility check.'), 'time' => __('Day 1')],
        ['title' => __('Course shortlist'), 'text' => __('Malaysian universities, intakes and written cost estimate.'), 'time' => __('Week 1')],
        ['title' => __('Offer letter'), 'text' => __('Admission application and documents to your institution.'), 'time' => ''],
        ['title' => __('Student Pass & eVAL'), 'text' => __('EMGS application prepared and tracked.'), 'time' => __('14 working days (EMGS charter)')],
        ['title' => __('Fly & settle'), 'text' => __('Ticket, housing and the medical screening after arrival.'), 'time' => __('Screening within 7 working days')],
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
    $faqs = $pageContent->published(\App\Enums\ContentType::Faq)->take(5);
    $address = data_get($siteContact, 'address');
    $directionsUrl = filled($address) ? 'https://www.google.com/maps/search/?api=1&query='.urlencode((string) $address) : null;
    $schema = app(\App\Services\SiteSchema::class);
    $schemaContact = ['name' => $siteName ?? 'Eagle Global Hub LTD', 'logo' => $siteLogo ?? null, 'email' => data_get($siteContact, 'email'), 'phone' => data_get($siteContact, 'phone_e164'), 'address' => $address];
@endphp

@push('head')
    <link rel="preload" as="image" href="@pageimage('home.hero', true)" type="image/webp" media="(max-width: 760px)" fetchpriority="high">
    <link rel="preload" as="image" href="@pageimage('home.hero')" type="image/webp" media="(min-width: 761px)" fetchpriority="high">
    {!! $schema->script([$schema->localBusiness($schemaContact), $schema->faqPage($faqs)]) !!}
@endpush

@section('content')
{{-- Photos below the first screen load when the visitor comes near them (js/egh-sg-nav.js). Without scripts they load at once. --}}
<script>document.documentElement.classList.add('pl-lazy')</script>
<main class="v2-home" style="--pl-feature-photo: url('@pageimage('home.feature')'); --pl-feature-photo-small: url('@pageimage('home.feature', true)'); --pl-estimate-photo: url('@pageimage('home.estimate')'); --pl-estimate-photo-small: url('@pageimage('home.estimate', true)'); --pl-faq-photo: url('@pageimage('home.faq')')">
    <section class="v2-hero v2-hero-photo @if($newsTicker) has-news-ticker @endif @if(! $plane) no-plane @endif" style="--v2-hero-image: url('@pageimage('home.hero')'); --v2-hero-image-mobile: url('@pageimage('home.hero', true)')" aria-labelledby="hero-title">
        @if($newsTicker)
            @include('partials.news-ticker', ['ticker' => $newsTicker])
        @endif
        <div class="v2-shell v2-hero-grid">
            <x-site.photo-alt photo="home.hero" />
            <div class="v2-hero-copy">
                <h1 id="hero-title">{{ __('Study in Malaysia, with a team that walks every step with you.') }}</h1>
                <p>{{ __('University and college choice, admission documents, your EMGS Student Pass, air ticket and housing — one office in Gulshan, one consultant from start to arrival. Singapore too.') }}</p>
                <div class="v2-actions">
                    <a class="v2-btn v2-btn-red" href="@pagelink('home.book-a-free-consultation', '#consultation-form', 'Book a free consultation')">{{ __('Book a free consultation') }}</a>
                    @if($whatsappUrl)<a class="v2-btn v2-btn-ghost-light" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="M4 20l1.3-3.8A8 8 0 1 1 8 19.2z"/></svg>{{ __('Chat on WhatsApp') }}</a>@endif
                </div>
                @if($stats !== [])
                <dl class="v2-stats">
                    @foreach($stats as $stat)<div><dt>{{ $stat['label'] }}</dt><dd>{{ $stat['value'] }}</dd></div>@endforeach
                </dl>
                @endif
            </div>
            <x-site.consultation-form source="home" anchor="consultation-form" />
        </div>
    </section>

    @pageblock('home.trust', 'Trust strip')
    <section class="v2-trust" aria-label="{{ __('Why you can trust us') }}">
        <ul class="v2-shell">
            @foreach($trust as $item)<li><x-site.art :name="$item['icon']" />{{ $item['text'] }}</li>@endforeach
        </ul>
    </section>
    @endpageblock

    @include('partials.trust.partners')

    @if(! in_array(strtolower(trim((string) data_get($settings, 'show_services', '1'))), ['0', 'false', 'off', 'no'], true))
    @pageblock('home.services', 'Study abroad, visas and travel from one team')
    <section class="v2-section" aria-labelledby="services-title" data-lazy-photos>
        <div class="v2-shell">
            <x-site.photo-alt photo="home.feature" />
            <div class="v2-head">
                <div><span class="v2-eyebrow">{{ __('What we do') }}</span><h2 id="services-title" class="v2-h2">{{ __('Study abroad, visas and travel from one team') }}</h2></div>
                <a class="v2-link" href="@pagelink('home.all-services', route('travel-services.index'), 'All services')">{{ __('All services') }} →</a>
            </div>
            @php($serviceColumns = count($services) % 4 === 0 || count($services) === 7 ? 4 : 3)
            <div class="v2-services v2-services-{{ $serviceColumns }}" data-cards="{{ count($services) }}">
                @foreach($services as $service)
                    @php([$serviceBody, $serviceCta] = [$service['body'], $service['cta']])
                    <a @class(['v2-service-card', 'has-photo' => $service['has_photo']]) @if($service['has_photo']) style="--pl-card-photo: url('{{ $service['photo'] }}')" @endif href="{{ $service['url'] }}" @if($service['new_tab']) target="_blank" rel="noopener noreferrer" @endif>
                        <span class="v2-service-top"><x-site.art :name="$service['icon']" /><span class="v2-service-no" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span></span>
                        @if($service['photo_alt'] !== '')<span class="sg-visually-hidden" role="img" aria-label="{{ $service['photo_alt'] }}"></span>@endif
                        <h3>{{ $service['title'] }}</h3>
                        @if($serviceBody !== '')<p>{{ $serviceBody }}</p>@endif
                        <span class="v2-service-cta">{{ $serviceCta }} →</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endpageblock
    @endif

    @pageblock('home.how-it-works', 'From first call to landing in Malaysia')
    <section @class(['v2-section', 'v2-section-navy', 'no-plane' => ! $plane]) id="how-it-works" aria-labelledby="how-title">
        <div class="v2-shell">
            <div class="v2-head-center"><span class="v2-eyebrow">{{ __('How it works') }}</span><h2 id="how-title" class="v2-h2">{{ __('From first call to landing in Malaysia') }}</h2></div>
            <ol class="v2-timeline">
                @foreach($steps as $step)
                    <li><span class="v2-step-no" aria-hidden="true">{{ $loop->iteration }}</span><strong>{{ $step['title'] }}</strong>@if($step['text'] !== '')<p>{{ $step['text'] }}</p>@endif @if($step['time'] !== '')<small>{{ $step['time'] }}</small>@endif</li>
                @endforeach
            </ol>
            <p class="v2-disclaimer">{{ __('Admission is decided by each institution. The Student Pass is approved by Malaysia\'s Immigration Department through EMGS. We prepare and guide — we never promise approval.') }}</p>
        </div>
    </section>
    @endpageblock

    @pageblock('home.costs', 'Know the budget before you start')
    <section class="v2-section v2-section-white" aria-labelledby="costs-title" data-lazy-photos>
        <div class="v2-shell v2-split">
            <div>
                <span class="v2-eyebrow">{{ __('Clear costs') }}</span>
                <h2 id="costs-title" class="v2-h2">{{ __('Know the budget before you start') }}</h2>
                <p class="v2-lead">{{ $costs !== [] ? __('A rough yearly estimate in Malaysian ringgit for a diploma student. Your consultant gives a written quote for your exact course.') : __('Costs depend on the course and institution. Your consultant gives you a written estimate for tuition, living costs and our fee before you pay anything.') }}</p>
                <a class="v2-link" href="@pagelink('home.get-my-exact-estimate', '#consultation-form', 'Get my exact estimate')">{{ __('Get my exact estimate') }} →</a>
            </div>
            @if($costs !== [])
            <table class="v2-costs">
                <caption class="sg-visually-hidden">{{ __('Estimated yearly costs') }}</caption>
                <tbody>
                    @foreach($costs as $row)<tr><th scope="row">{{ $row['label'] }}</th><td>{{ $row['value'] }}</td></tr>@endforeach
                </tbody>
                @if($costTotal)<tfoot><tr><th scope="row">{{ __('Estimated total / year') }}</th><td>{{ preg_match('/^[\d.,\s–-]+$/u', $costTotal) === 1 ? 'MYR ' : '' }}{{ $costTotal }}</td></tr></tfoot>@endif
            </table>
            @else
            <div class="v2-estimate">
                <x-site.photo-alt photo="home.estimate" />
                <strong>{{ __('Tuition · Housing · Living costs · Student Pass · Our fee') }}</strong>
                <p>{{ __('All five in one written estimate for your course, free and before you decide.') }}</p>
                <a class="v2-btn v2-btn-red" href="@pagelink('home.ask-for-my-estimate', '#consultation-form', 'Ask for my estimate')">{{ __('Ask for my estimate') }}</a>
            </div>
            @endif
        </div>
    </section>
    @endpageblock

    @if($stories->isNotEmpty() || $googleRating)
    @pageblock('home.stories', 'Success stories')
    <section class="v2-section" aria-labelledby="stories-title">
        <div class="v2-shell">
            <span class="v2-eyebrow">{{ __('Success stories') }}</span>
            <h2 id="stories-title" class="v2-h2">{{ __('Students who made it') }}</h2>
            @include('partials.trust.stories', ['stories' => $stories])
            @if($googleRating)
                <p class="v2-rating"><strong>{{ __('Google rating :rating ★', ['rating' => $googleRating['rating']]) }}</strong> · {{ __('from :count reviews', ['count' => $googleRating['count']]) }} · <a href="{{ $googleRating['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Read on Google') }}</a></p>
            @endif
        </div>
    </section>
    @endpageblock
    @endif

    @if($team->isNotEmpty() || $faqs->isNotEmpty())
    @pageblock('home.team-faq', 'Team and questions')
    <section class="v2-section v2-section-white" aria-label="{{ __('Team and questions') }}" data-lazy-photos>
        <div class="v2-shell {{ $team->isNotEmpty() && $faqs->isNotEmpty() ? 'v2-split v2-split-top' : '' }}">
            @if($team->isNotEmpty())
            <div>
                <span class="v2-eyebrow">{{ __('Meet your consultants') }}</span>
                <h2 class="v2-h2">{{ __('Real people, real office') }}</h2>
                <ul class="v2-team">
                    @foreach($team as $member)
                        <li>
                            @if($member->photo_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($member->photo_path) }}" alt="{{ $member->name }}" loading="lazy" decoding="async">@else<span class="v2-team-initial" aria-hidden="true">{{ mb_substr($member->name, 0, 1) }}</span>@endif
                            <strong>{{ $member->name }}</strong><span>{{ $member->role_title }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            @endif
            @if($faqs->isNotEmpty())
            <div>
                <x-site.photo-alt photo="home.faq" />
                <span class="v2-eyebrow">{{ __('FAQ') }}</span>
                <h2 class="v2-h2">{{ __('Common questions') }}</h2>
                <div class="sg-faq">
                    @foreach($faqs as $faq)
                        <details @if($loop->first) open @endif><summary>{{ $faq->localized('title') }}</summary><div class="sg-faq-answer"><x-content-body :text="$faq->localized('body')" /></div></details>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </section>
    @endpageblock
    @endif

    @pageblock('home.visit', 'Visit us or call today')
    <section class="v2-section" aria-labelledby="visit-title">
        <div class="v2-shell">
            <div class="v2-contact-band">
                <div>
                    <h2 id="visit-title">{{ __('Visit us or call today') }}</h2>
                    @if(filled($address))<p>{{ $address }}</p>@endif
                    @if($facts->get('office_hours'))<p>{{ $facts->get('office_hours') }}</p>@endif
                    <div class="v2-actions">
                        @if($facts->phone())<a class="v2-btn v2-btn-white" href="{{ $facts->telUrl() }}">{{ __('Call :phone', ['phone' => $facts->phoneDisplay()]) }}</a>@endif
                        @if($whatsappUrl)<a class="v2-btn v2-btn-navy" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">{{ __('WhatsApp us') }}</a>@endif
                        @if(! $facts->mapEmbedUrl() && $directionsUrl)<a class="v2-btn v2-btn-ghost-light" href="{{ $directionsUrl }}" target="_blank" rel="noopener noreferrer">{{ __('Get directions') }}</a>@endif
                    </div>
                </div>
                @if($facts->mapEmbedUrl())
                    <iframe class="v2-map" src="{{ $facts->mapEmbedUrl() }}" title="{{ __('Map of our office') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                @endif
            </div>
        </div>
    </section>
    @endpageblock
    @pageblocks('home')
</main>
@endsection
