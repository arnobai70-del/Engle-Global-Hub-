@extends('layouts.site')

@section('title', 'Tour Results')
@section('meta_description', 'Live tour results from the configured provider.')
@section('canonical', route('tours.index'))
@section('robots', 'noindex,follow')
@section('body_class', 'egho-page-body')
@push('head')<link rel="stylesheet" href="{{ asset('css/egh-travel-pages.css') }}">@endpush
@section('content')
<main class="egh-travel-page"><div class="egho-shell" style="padding-top:28px">
<span class="egh-live-indicator">Live provider results</span>
<form method="POST" action="{{ route('tours.search') }}" class="egh-search-panel egh-search-grid egh-search-grid-tours">@csrf
<label class="egho-field"><span>Destination</span><input name="destination" value="{{ $criteria['destination'] }}" required></label>
<label class="egho-field"><span>Preferred date</span><input type="date" name="travel_date" value="{{ $criteria['travel_date'] ?? '' }}"></label>
<label class="egho-field"><span>Travelers</span><select name="travelers">@for($i=1;$i<=12;$i++)<option value="{{ $i }}" @selected((int)$criteria['travelers']===$i)>{{ $i }}</option>@endfor</select></label>
<button class="egho-btn egho-btn-primary">Search again</button></form>
<section class="egh-section"><div class="egh-section-head"><div><h1 style="font-size:28px;margin:0;color:#08284d">Tours in {{ $criteria['destination'] }}</h1><p>{{ $criteria['travelers'] }} traveler(s) @if($criteria['travel_date']??null) · {{ $criteria['travel_date'] }} @endif</p></div></div>
@if($tours===[])<section class="egho-notice"><span class="egho-notice-status">No inventory returned</span><h2>No tours were returned</h2><p>The configured provider returned no matching tours. No availability, price or booking has been assumed.</p></section>
@else<div class="egh-card-grid">@foreach($tours as $tour)<article class="egh-travel-card"><div style="height:170px;display:grid;place-items:center;background:#eef5ff;font-size:50px">🌴</div><div class="egh-card-body"><h3>{{ $tour['title'] }}</h3><p>{{ $tour['location'] ?? '' }}</p>@if(!empty($tour['summary']))<p>{{ $tour['summary'] }}</p>@endif <div class="egh-card-price"><div><small>Live provider result</small><strong>Provider quote</strong></div></div></div></article>@endforeach</div>@endif
</section></div></main>
@endsection