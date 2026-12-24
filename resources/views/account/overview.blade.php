@extends('layouts.site')
@section('title', __('Account Overview'))
@section('robots', 'noindex,nofollow')
@section('body_class', 'account-body egho-page-body')
@section('content')
@php
    $user = auth()->user();
    $profileErrors = $errors->getBag('updateProfileInformation');
@endphp
<x-site.portal active="account" kind="student">
<main class="egho-page"><div class="egho-shell">
    <header class="egho-page-head">
        <h1>{{ __('Account Overview') }}</h1>
        <p>{{ __('Your name, email and account security.') }}</p>
    </header>

    <section class="egho-contact-card">
        <h2>{{ __('Personal details') }}</h2>
        <form method="POST" action="{{ route('user-profile-information.update') }}" class="egho-form-grid">
            @csrf
            @method('PUT')
            @if (session('status') === \Laravel\Fortify\Fortify::PROFILE_INFORMATION_UPDATED)
                <div class="egho-notice-status egho-notice-status-is-ready egho-field-wide" role="status">{{ __('Profile information updated.') }}</div>
            @endif
            @foreach (['name' => [__('Full Name'), 'text'], 'email' => [__('Email Address'), 'email']] as $field => [$fieldLabel, $fieldType])
                <label class="egho-field">
                    <span>{{ $fieldLabel }}</span>
                    <input id="account-{{ $field }}" name="{{ $field }}" type="{{ $fieldType }}" value="{{ old($field, $user->{$field}) }}" autocomplete="{{ $field }}" required @if($profileErrors->has($field)) aria-invalid="true" aria-describedby="account-{{ $field }}-error" @endif>
                    @if($profileErrors->has($field))<span id="account-{{ $field }}-error" class="egho-field-error">{{ $profileErrors->first($field) }}</span>@endif
                </label>
            @endforeach
            <p class="egho-filter-note egho-field-wide">{{ __('If you change your email address, you must confirm the new address before you can continue.') }}</p>
            <div class="egho-actions egho-field-wide"><button type="submit" class="egho-btn egho-btn-primary">{{ __('Save Profile') }}</button></div>
        </form>
    </section>

    <section class="egho-contact-card" style="margin-top:20px">
        <h2>{{ __('Account status') }}</h2>
        <dl class="sg-account-facts">
            <div><dt>{{ __('Email Verification') }}</dt><dd>{{ __('Verified') }}@if($user->email_verified_at) · {{ $user->email_verified_at->translatedFormat('j M Y') }}@endif</dd></div>
            <div><dt>{{ __('Two-factor authentication') }}</dt><dd><a href="{{ route('two-factor.setup') }}">{{ $user->hasEnabledTwoFactorAuthentication() ? __('Two-factor authentication is on') : __('Set up two-factor authentication') }}</a></dd></div>
            <div><dt>{{ __('Account Created') }}</dt><dd>{{ $user->created_at?->translatedFormat('j M Y') ?? '—' }}</dd></div>
        </dl>
        <div class="egho-actions">
            <a class="egho-btn egho-btn-ghost" href="{{ route('messages.account') }}">{{ __('SMS and WhatsApp updates') }}</a>
            <a class="egho-btn egho-btn-ghost" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </div>
    </section>
</div></main>
</x-site.portal>
@endsection
