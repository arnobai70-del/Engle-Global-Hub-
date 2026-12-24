@extends('layouts.site')

@php($customWhatsapp = app(\App\Services\SiteFacts::class)->whatsappUrl(__('Hello, I would like a tour package.')))

@section('title', __('Tour packages with prices and a day-by-day plan'))
@section('meta_description', __('Tour packages from Eagle Global Hub with the price per person, what is included and a plan for every day. Ask for a package and our team replies.'))
@section('body_class', 'sg-body-v2')
@if($isFiltered || $packages->currentPage() > 1 || $places->isEmpty())
@section('canonical', route('tour-packages.index'))
@section('robots', 'noindex,follow')
@endif

@push('head')
    @if($packages->isNotEmpty())
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => 'Tour packages',
        'itemListElement' => $packages->values()->map(fn ($package, $index) => [
            '@type' => 'ListItem', 'position' => $index + 1, 'name' => $package->title, 'url' => route('tour-packages.show', $package->slug),
        ])->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
@endpush

@section('content')
<main>
    <section class="v2-explore-hero" aria-labelledby="packages-title">
        <div class="v2-shell">
            <nav class="sg-crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a> › <span aria-current="page">{{ __('Tour packages') }}</span></nav>
            <h1 id="packages-title">{{ __('Tour packages') }}</h1>
            <p>{{ __('See the price per person, what is included and the plan for every day. Ask for a package; our team checks the dates and confirms with you.') }}</p>
        </div>
    </section>

    <section class="v2-section" aria-label="{{ __('Tour packages') }}">
        <div class="v2-shell">
            @if($places->isNotEmpty())
            <form method="GET" action="{{ route('tour-packages.index') }}" class="v2-finder-filters v2-form-plain">
                <label class="v2-field">{{ __('Destination') }}<select name="destination"><option value="">{{ __('All destinations') }}</option>@foreach($places as $place)<option value="{{ $place->destination }}" @selected($filters['destination'] === $place->destination)>{{ $place->localized('destination') }}</option>@endforeach</select></label>
                <label class="v2-field">{{ __('Length') }}<select name="length"><option value="">{{ __('Any length') }}</option>@foreach(\App\Models\TourPackage::LENGTHS as $key => $length)<option value="{{ $key }}" @selected($filters['length'] === $key)>{{ __($length[0]) }}</option>@endforeach</select></label>
                <label class="v2-field">{{ __('Highest price per adult (BDT)') }}<input type="number" name="max_price" min="1" step="1" inputmode="numeric" value="{{ $filters['max_price'] }}"></label>
                <div class="v2-finder-actions"><button class="v2-btn v2-btn-navy" type="submit">{{ __('Show packages') }}</button>@if($isFiltered)<a class="v2-link" href="{{ route('tour-packages.index') }}">{{ __('Clear filters') }}</a>@endif</div>
            </form>
            @endif

            @if($packages->isNotEmpty())
                <div class="v2-explore-grid">
                    @foreach($packages as $package)
                        <article class="v2-explore-card">
                            <a class="v2-explore-card-media" href="{{ route('tour-packages.show', $package->slug) }}" tabindex="-1" aria-hidden="true">
                                @if($package->coverUrl())<img src="{{ $package->coverUrl() }}" alt="{{ $package->cover_image_alt ?: $package->localized('title') }}" loading="lazy" decoding="async" width="640" height="400">@else<span class="v2-explore-card-placeholder"></span>@endif
                            </a>
                            <div class="v2-explore-card-body">
                                <div class="v2-explore-card-meta"><span class="v2-pill v2-pill-enquiry">{{ $package->lengthLabel() }}</span><small>{{ $package->localized('destination') }}</small></div>
                                <h2 class="v2-h3"><a href="{{ route('tour-packages.show', $package->slug) }}">{{ $package->localized('title') }}</a></h2>
                                @if($package->localized('summary'))<p>{{ $package->localized('summary') }}</p>@endif
                                <p class="v2-package-price"><strong>{{ \App\Models\TourPackage::priceLabel($package->price_adult) }}</strong> <small>{{ __('per adult') }}</small></p>
                                <a class="v2-link" href="{{ route('tour-packages.show', $package->slug) }}" aria-label="{{ __('See the plan for :package', ['package' => $package->localized('title')]) }}">{{ __('See the plan') }} →</a>
                            </div>
                        </article>
                    @endforeach
                </div>
                @if($packages->hasPages())<div class="v2-pagination">{{ $packages->links() }}</div>@endif
            @else
                <div class="v2-card v2-empty">
                    <p>{{ $isFiltered ? __('No package matches this choice. Clear the filters, or tell us what you want and we will plan it.') : __('Our packages are being prepared. Tell us where you want to go and we will plan the trip with you.') }}</p>
                    <div class="v2-actions"><a class="v2-btn v2-btn-red" href="@pagelink('tour-packages.ask-for-a-custom-trip', route('services.show', 'holiday-packages'), 'Ask for a custom trip')">{{ __('Ask for a custom trip') }}</a>@if($customWhatsapp)<a class="v2-btn v2-btn-wa" href="{{ $customWhatsapp }}" target="_blank" rel="noopener noreferrer">{{ __('Chat on WhatsApp') }}</a>@endif</div>
                </div>
            @endif
        </div>
    </section>
</main>
@endsection
