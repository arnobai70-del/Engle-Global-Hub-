@extends('layouts.site')
@section('title', 'Flight Enquiry '.$enquiry->reference)
@section('robots', 'noindex,nofollow')
@section('content')
<main class="v2-legal">
<div class="v2-shell v2-section-tight">
    <h1>Flight Enquiry Received</h1>
    <div class="v2-card v2-legal-body">
    @if(session('status'))<p class="v2-success" role="status">{{ session('status') }}</p>@endif
    <p><strong>Reference:</strong> {{ $enquiry->reference }}</p>
    <p><strong>Route:</strong> {{ $enquiry->origin }} → {{ $enquiry->destination }}</p>
    <p><strong>Departure:</strong> {{ $enquiry->departure_date->toDateString() }}</p>
    <p><strong>Status:</strong> {{ str_replace('_',' ',ucwords($enquiry->status,'_')) }}</p>
    @if($enquiry->quoted_total_bdt)<p><strong>Manual quotation:</strong> BDT {{ number_format((float)$enquiry->quoted_total_bdt,2) }} — subject to final confirmation.</p>@else<p>Our team will confirm a tax-inclusive fare in BDT. No fare has been quoted yet.</p>@endif
    <p>Submitting this request does not create a booking, payment or issued ticket.</p>
    <a class="v2-btn v2-btn-outline" href="{{ route('flights.index') }}">Return to Flight Search</a>
    </div>
</div>
</main>
@endsection
