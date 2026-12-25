@extends('layouts.site')

@php
    $title = (string) $package->localized('title');
    $place = (string) $package->localized('destination');
    $summary = $package->localized('summary');
    $cover = $package->coverUrl();
    $priceAdult = \App\Models\TourPackage::priceLabel($package->price_adult);
    $priceChild = \App\Models\TourPackage::priceLabel($package->price_child);
    $departures = $package->upcomingDepartures();
    $dateLabel = static fn (string $date): string => \Illuminate\Support\Carbon::parse($date)->locale(app()->getLocale())->translatedFormat('j F Y');
    $whatsapp = app(\App\Services\SiteFacts::class)->whatsappUrl(__('Hello, I would like to know more about the package ":package".', ['package' => $package->title]));
    $url = route('tour-packages.show', $package->slug);
@endphp

@section('title', $package->meta_title ?: $title.' – '.$package->lengthLabel())
@section('meta_description', $package->meta_description ?: (string) $summary)
@section('body_class', 'sg-body-v2')
@if($preview)
@section('robots', 'noindex,nofollow')
@endif
@if($cover)
@section('og_image', $cover)
@endif

@unless($preview)
@push('head')
    @if($cover)<link rel="preload" as="image" href="{{ $cover }}" fetchpriority="high">@endif
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'TouristTrip',
                'name' => $package->title,
                'description' => $package->summary,
                'url' => $url,
                'image' => $cover,
                'offers' => ['@type' => 'Offer', 'price' => (string) $package->price_adult, 'priceCurrency' => \App\Models\TourPackage::CURRENCY, 'url' => $url],
                'itinerary' => $package->planDays->isEmpty() ? null : [
                    '@type' => 'ItemList',
                    'itemListElement' => $package->planDays->map(fn ($day) => ['@type' => 'ListItem', 'position' => $day->position, 'name' => $day->title])->all(),
                ],
            ]),
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tour packages', 'item' => route('tour-packages.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $package->title, 'item' => $url],
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@endunless

@section('content')
<main>
    @if($preview)<p class="v2-notice" role="status">{{ __('Preview for staff. Visitors see this page only when the package is published.') }}</p>@endif
    <section class="v2-explore-hero {{ $cover ? 'has-photo' : '' }}" @if($cover) style="--explore-hero: url('{{ $cover }}')" @endif aria-labelledby="package-title">
        <div class="v2-shell">
            <nav class="sg-crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a> › <a href="{{ route('tour-packages.index') }}">{{ __('Tour packages') }}</a> › <span aria-current="page">{{ $title }}</span></nav>
            <div class="v2-explore-card-meta"><span class="v2-pill v2-pill-light">{{ $package->lengthLabel() }}</span><span class="v2-pill v2-pill-light">{{ $place }}</span></div>
            <h1 id="package-title">{{ $title }}</h1>
            @if($summary)<p>{{ $summary }}</p>@endif
            @if($priceAdult)<p class="v2-package-price is-large"><strong>{{ $priceAdult }}</strong> <small>{{ __('per adult') }}</small></p>@endif
            <div class="v2-actions">
                <a class="v2-btn v2-btn-red" href="#book">{{ __('Book or enquire') }}</a>
                @if($whatsapp)<a class="v2-btn v2-btn-ghost-light" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">{{ __('Chat on WhatsApp') }}</a>@endif
            </div>
        </div>
    </section>

    <section class="v2-section" aria-label="{{ __('About this package') }}">
        <div class="v2-shell v2-explore-detail">
            <div class="v2-explore-text v2-package-text">
                @if($package->planDays->isNotEmpty())
                    <h2 class="v2-h2">{{ __('Day-by-day plan') }}</h2>
                    <ol class="v2-package-days">
                        @foreach($package->planDays as $day)
                            <li><span class="v2-package-day-no">{{ __('Day') }} {{ $day->position }}</span><div><h3 class="v2-h3">{{ $day->localized('title') }}</h3>@if($day->localized('description'))<p>{!! nl2br(e($day->localized('description'))) !!}</p>@endif</div></li>
                        @endforeach
                    </ol>
                @endif
                @if($package->points('included') !== [])
                    <h2 class="v2-h3">{{ __('Included in the price') }}</h2>
                    <ul class="v2-ticks">@foreach($package->points('included') as $point)<li>{{ $point }}</li>@endforeach</ul>
                @endif
                @if($package->points('not_included') !== [])
                    <h2 class="v2-h3">{{ __('Not included') }}</h2>
                    <ul class="v2-package-crosses">@foreach($package->points('not_included') as $point)<li>{{ $point }}</li>@endforeach</ul>
                @endif
                @if($package->images->isNotEmpty())
                    <h2 class="v2-h3">{{ __('Photos') }}</h2>
                    <div class="v2-explore-gallery">@foreach($package->images as $image)<img src="{{ $image->url() }}" alt="{{ $image->alt_text }}" loading="lazy" decoding="async" width="640" height="400">@endforeach</div>
                @endif
                @if($package->localized('terms'))
                    <h2 class="v2-h3">{{ __('Terms') }}</h2>
                    <p>{!! nl2br(e($package->localized('terms'))) !!}</p>
                @endif
            </div>
            <aside class="v2-card v2-explore-facts" aria-label="{{ __('At a glance') }}">
                <h2 class="v2-h3">{{ __('At a glance') }}</h2>
                <dl>
                    <div><dt>{{ __('Destination') }}</dt><dd>{{ $place }}</dd></div>
                    <div><dt>{{ __('Length') }}</dt><dd>{{ $package->lengthLabel() }}</dd></div>
                    @if($priceAdult)<div><dt>{{ __('Price per adult') }}</dt><dd>{{ $priceAdult }}</dd></div>@endif
                    @if($priceChild)<div><dt>{{ __('Price per child') }}</dt><dd>{{ $priceChild }}</dd></div>@endif
                    @if($package->seats)<div><dt>{{ __('Largest group') }}</dt><dd>{{ __(':count people', ['count' => $package->seats]) }}</dd></div>@endif
                    @if($departures !== [])<div><dt>{{ __('Departure dates') }}</dt><dd>@foreach($departures as $date){{ $dateLabel($date) }}@if(! $loop->last)<br>@endif @endforeach</dd></div>@endif
                </dl>
                <a class="v2-btn v2-btn-red v2-btn-block" href="#book">{{ __('Book or enquire') }}</a>
            </aside>
        </div>
    </section>

    <section class="v2-section v2-section-white" id="book" aria-labelledby="book-title">
        <div class="v2-shell v2-explore-plan">
            <div>
                <h2 id="book-title" class="v2-h2">{{ __('Book or enquire') }}</h2>
                <p>{{ __('Send your details. Our team checks the dates and seats and sends you a written quotation.') }}</p>
                <p class="v2-notice">{{ __('This is a request, not a confirmed booking. Your trip is booked only after our staff confirm it.') }}</p>
                @if($whatsapp)<div class="v2-actions"><a class="v2-btn v2-btn-wa" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">{{ __('Or ask on WhatsApp') }}</a></div>@endif
            </div>
            @unless($preview)
            <div class="v2-form-card">
                <form method="POST" action="{{ route('tour-packages.enquire', $package->slug) }}" class="v2-form" novalidate>
                    @csrf
                    <x-site.lead-success />
                    @if($errors->any())<ul class="v2-errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
                    <label class="v2-field">{{ __('Full name') }}<input name="full_name" autocomplete="name" required maxlength="150" value="{{ old('full_name', auth()->user()?->name) }}"></label>
                    <label class="v2-field">{{ __('Phone / WhatsApp') }}<input name="phone" type="tel" autocomplete="tel" inputmode="tel" required maxlength="32" value="{{ old('phone') }}" placeholder="01XXXXXXXXX"></label>
                    <label class="v2-field">{{ __('Email (optional)') }}<input name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email', auth()->user()?->email) }}"></label>
                    <div class="v2-row-2">
                        <label class="v2-field">{{ __('Adults') }}<input name="adults" type="number" min="1" max="60" inputmode="numeric" required value="{{ old('adults', 1) }}"></label>
                        <label class="v2-field">{{ __('Children') }}<input name="children" type="number" min="0" max="60" inputmode="numeric" value="{{ old('children', 0) }}"></label>
                    </div>
                    @if($departures !== [])
                    <label class="v2-field">{{ __('Departure date') }}<select name="travel_date"><option value="">{{ __('Not decided yet') }}</option>@foreach($departures as $date)<option value="{{ $date }}" @selected(old('travel_date') === $date)>{{ $dateLabel($date) }}</option>@endforeach</select></label>
                    @else
                    <label class="v2-field">{{ __('Travel date (optional)') }}<input name="travel_date" type="date" min="{{ \App\Services\Billing\OfficeDate::today() }}" value="{{ old('travel_date') }}"></label>
                    @endif
                    <label class="v2-field">{{ __('Message (optional)') }}<textarea name="message" maxlength="2000" rows="3">{{ old('message') }}</textarea></label>
                    <label class="v2-hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
                    <label class="v2-check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))><span>{{ __('I agree to be contacted about my enquiry.') }} {{ __('This includes phone calls, email, SMS and WhatsApp.') }} <a href="{{ route('privacy') }}">{{ __('Privacy Policy') }}</a></span></label>
                    <button type="submit" class="v2-btn v2-btn-red v2-btn-block">{{ __('Send request') }}</button>
                    <p class="v2-form-note">{{ __('Free. Nothing is booked or charged.') }}</p>
                </form>
            </div>
            @endunless
        </div>
    </section>
</main>
@endsection
