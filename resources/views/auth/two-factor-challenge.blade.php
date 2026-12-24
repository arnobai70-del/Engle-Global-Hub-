@extends('layouts.auth')

@section('title', 'Two-factor authentication | Eagle Global Hub LTD')
@section('hero-title', 'One more step')
@section('hero-description', 'Enter the code from your authenticator app to finish signing in.')

@section('content')
    <div class="egho-auth-head">
        <span class="egho-eyebrow">{{ __('SECURITY CHECK') }}</span>
        <h2>{{ __('Two-factor authentication') }}</h2>
        <p>{{ __('Enter the 6-digit code from your authenticator app.') }}</p>
    </div>

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="egho-auth-form">
        @csrf
        <label class="egho-field" for="code">
            <span>{{ __('Authentication code') }}</span>
            <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus>
        </label>
        <button type="submit" class="egho-btn egho-btn-primary egho-auth-submit">{{ __('Continue') }}</button>
    </form>

    <details>
        <summary>{{ __('Lost your phone? Use a recovery code') }}</summary>
        <form method="POST" action="{{ route('two-factor.login.store') }}" class="egho-auth-form">
            @csrf
            <label class="egho-field" for="recovery_code">
                <span>{{ __('Recovery code') }}</span>
                <input id="recovery_code" type="text" name="recovery_code" autocomplete="off" maxlength="60" required>
            </label>
            <button type="submit" class="egho-btn egho-btn-primary egho-auth-submit">{{ __('Use recovery code') }}</button>
        </form>
    </details>
@endsection
