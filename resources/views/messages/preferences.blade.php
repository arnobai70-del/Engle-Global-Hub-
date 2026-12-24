@extends('layouts.site')
@section('title', __('SMS and WhatsApp updates'))
@section('robots', 'noindex,nofollow')
@section('body_class', 'public-page-body egho-page-body')
@section('content')
<main class="egho-page"><div class="egho-shell" style="max-width:640px">
<section class="egho-contact-card">
<h1>{{ __('SMS and WhatsApp updates') }}</h1>
@if(session('status'))<p role="status"><strong>{{ session('status') }}</strong></p>@endif
@if($contact->allowsMessages())
<p>{{ __('You receive updates about your enquiries, bills and appointments on this phone number.') }}</p>
<form method="POST" action="{{ route('messages.preferences.update', $contact->token) }}">@csrf<input type="hidden" name="receive" value="0"><button class="egho-btn egho-btn-primary">{{ __('Stop these messages') }}</button></form>
@else
<p>{{ __('SMS and WhatsApp updates are off for this phone number. You still get emails and updates in your account.') }}</p>
<form method="POST" action="{{ route('messages.preferences.update', $contact->token) }}">@csrf<input type="hidden" name="receive" value="1"><button class="egho-btn egho-btn-primary">{{ __('Send me updates again') }}</button></form>
@endif
</section></div></main>
@endsection
