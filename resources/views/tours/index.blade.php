@extends('layouts.site')
@section('title', $pageContent['meta_title'])
@section('meta_description', $pageContent['meta_description'])
@section('canonical', route('tours.index'))
@section('og_title', $pageContent['meta_title'])
@section('og_description', $pageContent['meta_description'])
@section('body_class', 'egho-page-body')
@push('head')
<link rel="stylesheet" href="{{ asset('css/egh-travel-pages.css') }}">
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'WebPage','name'=>$pageContent['meta_title'],'description'=>$pageContent['meta_description'],'url'=>route('tours.index')], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<main class="egh-travel-page">
    <x-site.page-hero id="tours-title" photo="service-tours.hero" :pill="$pageContent['hero_eyebrow']" :title="$pageContent['hero_title']" :lead="$pageContent['hero_subtitle']" :crumbs="[[__('Home'), route('home')], [__('Travel Services'), route('travel-services.index')]]" />
<div class="egho-shell">
<section class="egh-search-panel"><span class="egh-live-indicator">{{ __('Live provider connected') }}</span>
<form method="POST" action="{{ route('tours.search') }}" class="egh-search-grid egh-search-grid-tours">@csrf<fieldset class="sg-fieldset">
<label class="egho-field"><span>{{ __('Destination') }}</span><input name="destination" value="{{ old('destination') }}" placeholder="{{ __('City or destination') }}" maxlength="120" required></label>
<label class="egho-field"><span>{{ __('Preferred date') }}</span><input type="date" name="travel_date" value="{{ old('travel_date') }}" min="{{ now()->toDateString() }}"></label>
<label class="egho-field"><span>{{ __('Travelers') }}</span><select name="travelers">@for($i=1;$i<=12;$i++)<option value="{{ $i }}">{{ $i }}</option>@endfor</select></label>
</fieldset><button class="egho-btn egho-btn-primary" type="submit">{{ __('Search Activities') }}</button></form></section>
<section class="egh-section" id="tour-results"><div class="egh-section-head"><div><h2>{{ $pageContent['featured_title'] }}</h2><p>{{ __('Search for current provider results.') }}</p></div></div>
</section>
<section class="egh-section"><div class="egh-section-head"><div><h2>{{ $pageContent['destinations_title'] }}</h2></div></div><div class="egh-info-grid">@foreach([['City Tours','Landmarks, neighbourhoods and guided highlights.'],['Adventure','Outdoor and active experiences.'],['Family','Family-friendly sightseeing and discovery.'],['Cultural','Heritage, food and local culture experiences.']] as $item)<article class="egh-info-card"><h3>{{ __($item[0]) }}</h3><p>{{ __($item[1]) }}</p></article>@endforeach</div></section>
<section class="egh-section egh-faq"><div class="egh-section-head"><div><h2>{{ __('Tours & activities FAQ') }}</h2></div></div></section>
</div></main>
@endsection