@extends('layouts.site')
@section('title', $pageContent['meta_title'])
@section('meta_description', $pageContent['meta_description'])
@section('canonical', route('visa.index'))
@section('og_title', $pageContent['meta_title'])
@section('og_description', $pageContent['meta_description'])
@section('body_class', 'egho-page-body')
@push('head')
<link rel="stylesheet" href="{{ asset('css/egh-travel-pages.css') }}">
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'Service','name'=>'Visa Assistance','provider'=>['@type'=>'TravelAgency','name'=>$siteName??'Eagle Global Hub LTD'],'description'=>$pageContent['meta_description'],'url'=>route('visa.index')], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<main class="egh-travel-page">
    <x-site.page-hero id="visa-title" photo="service-visa.hero" :pill="$pageContent['hero_eyebrow']" :title="$pageContent['hero_title']" :lead="$pageContent['hero_subtitle']" :crumbs="[[__('Home'), route('home')], [__('Travel Services'), route('travel-services.index')]]" />
<div class="egho-shell">
<section class="egh-search-panel">
<span class="egh-live-indicator">{{ __('Live visa information provider connected') }}</span>
@if($countries->isNotEmpty())
<form method="POST" action="{{ route('visa.requirements') }}" class="egh-search-grid">@csrf<fieldset class="sg-fieldset">
<label class="egho-field"><span>{{ __('Passport nationality') }}</span><select name="nationality" required><option value="">{{ __('Select country') }}</option>@foreach($countries as $country)<option value="{{ $country->iso3 }}">{{ __($country->name) }}</option>@endforeach</select></label>
<label class="egho-field"><span>{{ __('Origin country') }}</span><select name="origin_country" required><option value="">{{ __('Select country') }}</option>@foreach($countries as $country)<option value="{{ $country->iso3 }}">{{ __($country->name) }}</option>@endforeach</select></label>
<label class="egho-field"><span>{{ __('Destination country') }}</span><select name="destination_country" required><option value="">{{ __('Select country') }}</option>@foreach($countries as $country)<option value="{{ $country->iso3 }}">{{ __($country->name) }}</option>@endforeach</select></label>
<label class="egho-field"><span>{{ __('Departure') }}</span><input type="date" name="departure_date" min="{{ now()->toDateString() }}" required><input type="time" name="departure_time" required style="margin-top:6px"></label>
<label class="egho-field"><span>{{ __('Arrival') }}</span><input type="date" name="arrival_date" min="{{ now()->toDateString() }}" required><input type="time" name="arrival_time" required style="margin-top:6px"></label>
</fieldset><button class="egho-btn egho-btn-primary">{{ $pageContent['cta_label'] }}</button></form>
@else<section class="egho-notice"><h2>{{ __('Country information is unavailable') }}</h2><p>{{ __('The country catalogue must be available before a trip-specific lookup can run.') }}</p></section>@endif
</section>
<div class="egh-legal-note"><strong>{{ __('Important:') }}</strong> {{ __('Eagle Global Hub can assist with information and document preparation. Visa approval, refusal, entry and processing decisions are made only by the relevant government authority and are never guaranteed.') }}</div>
<section class="egh-section" id="visa-guidance"><div class="egh-section-head"><div><h2>{{ $pageContent['featured_title'] }}</h2><p>{{ __('Support categories vary by destination and visa rules.') }}</p></div></div><div class="egh-info-grid">@foreach($visaServices as $item)<article class="egh-info-card"><h3>{{ __($item['title']) }}</h3><p>{{ __($item['summary']) }}</p></article>@endforeach</div></section>
<section class="egh-section"><div class="egh-section-head"><div><h2>{{ $pageContent['destinations_title'] }}</h2></div></div><div class="egh-step-grid">@foreach($visaSteps as $step)<article class="egh-step"><b>{{ $step['number'] }}</b><h3>{{ __($step['title']) }}</h3><p>{{ __($step['summary']) }}</p></article>@endforeach</div></section>
<section class="egh-section"><div class="egh-info-grid"><article class="egh-info-card"><h3>{{ __('Typical documents') }}</h3><ul class="egh-list">@foreach($visaDocuments as $document)<li>{{ __($document) }}</li>@endforeach</ul></article><article class="egh-info-card"><h3>{{ __('Common visa types') }}</h3><ul class="egh-list"><li>{{ __('Tourist / visitor where applicable') }}</li><li>{{ __('Business where applicable') }}</li><li>{{ __('Student where applicable') }}</li><li>{{ __('Transit and other destination-specific categories') }}</li></ul></article><article class="egh-info-card"><h3>{{ __('Before you apply') }}</h3><p>{{ __('Requirements change by nationality, destination, travel purpose and authority. Always rely on the latest provider/authority information for a real application.') }}</p></article></div></section>
<section class="egh-section egh-faq"><div class="egh-section-head"><div><h2>{{ __('Visa assistance FAQ') }}</h2></div></div><details><summary>{{ __('Do you guarantee visa approval?') }}</summary><p>{{ __('No. Approval is solely the decision of the relevant authority.') }}</p></details></section>
</div></main>
@endsection