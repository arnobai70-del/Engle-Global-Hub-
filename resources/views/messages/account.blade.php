@extends('layouts.site')
@section('title', __('SMS and WhatsApp updates'))
@section('robots', 'noindex,nofollow')
@section('body_class', 'public-page-body egho-page-body')
@section('content')
<x-site.portal active="billing" kind="tourist">
<main class="egho-page"><div class="egho-shell">
<section class="egho-contact-card">
<h1>{{ __('SMS and WhatsApp updates') }}</h1>
<p>{{ __('Choose if we may send short updates about your enquiries, bills and appointments.') }}</p>
@if(session('status'))<p role="status"><strong>{{ session('status') }}</strong></p>@endif
@forelse($phones as $index => $phone)
<form method="POST" action="{{ route('messages.account.update') }}" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;border-bottom:1px solid #e1e7f0;padding:12px 0">@csrf<input type="hidden" name="phone" value="{{ $index }}"><input type="hidden" name="receive" value="{{ $phone['on'] ? 0 : 1 }}">
<span style="flex:1"><strong>{{ $phone['masked'] }}</strong><br>{{ $phone['on'] ? __('Updates are on') : __('Updates are off') }}</span><button class="egho-btn egho-btn-primary">{{ $phone['on'] ? __('Stop these messages') : __('Send me updates') }}</button></form>
@empty
<p>{{ __('No phone number is saved on your enquiries or bills yet.') }}</p>
@endforelse
</section>
</div></main>
</x-site.portal>
@endsection
