@extends('layouts.site')

@section('title', $pageContent['meta_title'])
@section('meta_description', $pageContent['meta_description'])
@section('canonical', route('hotels.index'))
@section('og_title', $pageContent['meta_title'])
@section('og_description', $pageContent['meta_description'])
@section('twitter_card', 'summary_large_image')
@section('body_class', 'egho-page-body')

@push('head')
<link rel="stylesheet" href="{{ asset('css/egh-hotels.css') }}">
<link rel="stylesheet" href="{{ asset('css/egh-travel-pages.css') }}">
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'WebPage','name'=>$pageContent['meta_title'],'description'=>$pageContent['meta_description'],'url'=>route('hotels.index')], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<main class="egh-travel-page">
    <section class="egh-travel-hero">
        <div class="egho-shell">
            <span class="egho-eyebrow">{{ $pageContent['hero_eyebrow'] }}</span>
            <h1>{{ $pageContent['hero_title'] }}</h1>
            <p>{{ $pageContent['hero_subtitle'] }}</p>
        </div>
    </section>

    <div class="egho-shell">
        <section class="egh-search-panel" aria-label="{{ __('Hotel search') }}">
                <span class="egh-live-indicator">{{ __('Live provider connected') }}</span>

            <form method="POST" action="{{ route('hotels.search') }}" class="egh-search-grid">
                @csrf
                <fieldset class="sg-fieldset">
                <label class="egho-field"><span>{{ __('Destination') }}</span><input name="destination" value="{{ old('destination') }}" placeholder="{{ __('City or destination') }}" maxlength="120" required></label>
                <label class="egho-field"><span>{{ __('Check-in') }}</span><input type="date" name="check_in" value="{{ old('check_in') }}" min="{{ now()->toDateString() }}" required></label>
                <label class="egho-field"><span>{{ __('Check-out') }}</span><input type="date" name="check_out" value="{{ old('check_out') }}" min="{{ now()->addDay()->toDateString() }}" required></label>
                <label class="egho-field"><span>{{ __('Guests') }}</span><select name="adults">@for($i=1;$i<=9;$i++)<option value="{{ $i }}">{{ $i }} {{ $i===1? __('Guest') : __('Guests') }}</option>@endfor</select></label>
                <label class="egho-field"><span>{{ __('Rooms') }}</span><select name="rooms">@for($i=1;$i<=5;$i++)<option value="{{ $i }}">{{ $i }} {{ $i===1? __('Room') : __('Rooms') }}</option>@endfor</select></label>
                </fieldset>
                    <button class="egho-btn egho-btn-primary" type="submit">{{ __('Search Hotels') }}</button>
            </form>
        </section>

        <section class="egh-section" id="hotel-results">
            <div class="egh-section-head"><div><h2>{{ $pageContent['featured_title'] }}</h2><p>{{ __('Search above for current supplier availability.') }}</p></div></div>
        </section>

        <section class="egh-section"><div class="egh-section-head"><div><h2>{{ $pageContent['destinations_title'] }}</h2><p>{{ __('Popular travel ideas for your next hotel search.') }}</p></div></div><div class="egh-info-grid">
            @foreach([['Dubai','City breaks & premium stays'],['Bali','Resorts & family escapes'],['London','Central stays & business trips']] as $destination)
            <article class="egh-info-card"><h3>{{ __($destination[0]) }}</h3><p>{{ __(':note. Search above for current rates.', ['note' => __($destination[1])]) }}</p></article>
            @endforeach
        </div></section>

        <section class="egh-section"><div class="egh-section-head"><div><h2>{{ __('Why book hotels with Eagle Global Hub?') }}</h2></div></div><div class="egh-info-grid">
            <article class="egh-info-card"><h3>{{ __('Transparent availability') }}</h3><p>{{ __('Live rates are shown only when returned by the configured supplier.') }}</p></article>
            <article class="egh-info-card"><h3>{{ __('Secure account flow') }}</h3><p>{{ __('Hotel search is open to signed-in customers with a verified account.') }}</p></article>
            <article class="egh-info-card"><h3>{{ __('One travel partner') }}</h3><p>{{ __('Coordinate flights, stays, tours and visa preparation from the same travel hub.') }}</p></article>
        </div></section>

        <section class="egh-section egh-faq"><div class="egh-section-head"><div><h2>{{ __('Hotel booking FAQ') }}</h2></div></div>
            <details><summary>{{ __('Can I book a hotel online now?') }}</summary><p>{{ __('Yes. Search above for current rates. You can also send a hotel enquiry and our team replies with options; nothing is booked or charged without your confirmation.') }}</p></details>
        </section>
    </div>
</main>
@endsection