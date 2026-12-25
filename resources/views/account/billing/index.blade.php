@extends('layouts.site')
@section('title', __('My bills'))
@section('robots', 'noindex,nofollow')
@section('body_class', 'public-page-body egho-page-body')
@section('content')
<x-site.portal active="billing" kind="tourist">
<main class="egho-page"><div class="egho-shell">
<section class="egho-contact-card">
<h1>{{ __('My bills') }}</h1>
@forelse($documents as $document)
<p style="border-bottom:1px solid #e1e7f0;padding-bottom:12px"><a class="v2-link" href="{{ route('billing.show', $document->id) }}"><strong>{{ __($document->typeLabel()) }} {{ $document->number }}</strong></a><br>{{ \App\Services\Billing\Money::format($document->total, $document->currency) }} — {{ __($document->statusLabel()) }} <small>({{ $document->issue_date?->format('j M Y') }})</small>@if($document->isIssuedInvoice())<br>{{ __('Due') }}: <strong>{{ \App\Services\Billing\Money::format($document->balance()->due, $document->currency) }}</strong>@endif</p>
@empty
<p>{{ __('You have no quotations or invoices yet.') }}</p>
@endforelse
{{ $documents->links() }}
<p><a class="v2-link" href="{{ route('messages.account') }}">{{ __('SMS and WhatsApp updates') }}</a></p>
</section>
</div></main>
</x-site.portal>
@endsection
