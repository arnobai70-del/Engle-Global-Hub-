@extends('layouts.site')

@section('title', __('Travel Services'))
@section('meta_description', __('Visas, air tickets, hotels, tours and transport from Eagle Global Hub LTD in Dhaka. Send an enquiry and our team replies with options and a written quote.'))
@section('body_class', 'public-page-body egho-page-body')

@section('content')
<main class="egho-page">
    <x-site.page-hero id="travel-title" photo="travel-services.hero" :title="__('Travel Services')" :lead="__('Visas, air tickets, hotels, tours and transport in one place. Send an enquiry and our team replies with options and a written quote before you pay anything.')" :crumbs="[[__('Home'), route('home')]]" />
    <div class="egho-shell">


        @foreach($groups as $groupTitle => $services)
            @if($services !== [])
            <section class="sg-section-tight" @if(in_array('trains', array_column($services, 'key'), true)) id="transport" @endif aria-labelledby="travel-group-{{ $loop->index }}">
                <h2 id="travel-group-{{ $loop->index }}" class="sg-related-title">{{ $groupTitle }}</h2>
                <div class="sg-grid sg-grid-4">
                    @foreach($services as $service)
                        <article class="sg-card sg-feature sg-feature-left sg-service" data-service="{{ $service['key'] }}">
                            <x-site.photo-tile :photo="\App\Services\Content\PagePhotos::ofService($service['key'])" />
                            <h3>{{ $service['title'] }}</h3>
                            <p>{{ $service['summary'] }}</p>
                            <x-site.provider-badge :state="$service['state']" />
                            <a class="sg-link-arrow" href="{{ $service['href'] }}">{{ $service['state'] === 'live' ? $service['cta'] : __('Send an enquiry') }} <x-site.icon name="arrow" /></a>
                        </article>
                    @endforeach
                </div>
            </section>
            @endif
        @endforeach
        <section class="sg-card sg-cta-row">
            <div><h2>{{ __('Not sure which service you need?') }}</h2><p>{{ __('Visa decisions are made by the relevant authority and fares by the airline or supplier. We help you prepare and keep you informed.') }}</p></div>
            <div class="sg-cta-actions">@if($visaInfoVisible)<a class="sg-btn sg-btn-outline" href="@pagelink('travel-services.visa-information', route('visa.index'), 'Visa information')">{{ __('Visa information') }}</a>@endif @if($contactVisible)<a class="sg-btn sg-btn-red" href="@pagelink('travel-services.send-an-enquiry', route('support').'#contact-form', 'Send an enquiry')">{{ __('Send an enquiry') }}</a>@endif</div>
        </section>
    </div>
</main>
@endsection
