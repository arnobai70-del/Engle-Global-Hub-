@extends('layouts.auth')

@section('title', 'Two-factor authentication | Eagle Global Hub LTD')
@section('hero-title', 'Protect your account')
@section('hero-description', 'A code from your phone keeps your account safe even if someone learns your password.')

@section('content')
    <div class="egho-auth-head">
        <span class="egho-eyebrow">{{ __('ACCOUNT SECURITY') }}</span>
        <h2>{{ __('Two-factor authentication') }}</h2>
        @if ($required && ! $enabled)
            <p>{{ __('Your role handles money or customer accounts, so this is required before you can continue.') }}</p>
        @endif
    </div>

    @error('code', 'confirmTwoFactorAuthentication')
        <div class="auth-alert auth-alert-error" role="alert">{{ $message }}</div>
    @enderror

    @if ($enabled)
        <div class="auth-alert auth-alert-success" role="status">{{ __('Two-factor authentication is on.') }}</div>

        @if ($recoveryCodes !== [])
            <p><strong>{{ __('Save these recovery codes now. They are shown only once.') }}</strong></p>
            <p>{{ __('Each code works one time if you lose your phone. Keep them somewhere safe, not on the same phone.') }}</p>
            <ul class="egh-recovery-codes">
                @foreach ($recoveryCodes as $code)
                    <li><code>{{ $code }}</code></li>
                @endforeach
            </ul>
        @endif

        <p><a class="egho-btn egho-btn-primary egho-auth-submit" href="{{ route('dashboard') }}">{{ __('Go to dashboard') }}</a></p>

        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="egho-auth-form">
            @csrf
            <button type="submit" class="egho-btn">{{ __('Create new recovery codes') }}</button>
        </form>

        @unless ($required)
            <form method="POST" action="{{ route('two-factor.disable') }}" class="egho-auth-form">
                @csrf
                @method('DELETE')
                <button type="submit" class="egho-btn">{{ __('Turn off two-factor authentication') }}</button>
            </form>
        @endunless
    @elseif ($pending)
        <ol class="egh-two-factor-steps">
            <li>{{ __('Install an authenticator app on your phone, for example Google Authenticator.') }}</li>
            <li>{{ __('Scan this QR code with the app.') }}
                <div class="egh-qr">{!! $qrCode !!}</div>
                <small>{{ __('Cannot scan? Type this key into the app:') }} <code>{{ $secretKey }}</code></small>
            </li>
            <li>{{ __('Enter the 6-digit code the app shows.') }}</li>
        </ol>
        <form method="POST" action="{{ route('two-factor.confirm') }}" class="egho-auth-form">
            @csrf
            <label class="egho-field" for="code">
                <span>{{ __('Authentication code') }}</span>
                <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus>
            </label>
            <button type="submit" class="egho-btn egho-btn-primary egho-auth-submit">{{ __('Confirm and turn on') }}</button>
        </form>
    @else
        <p>{{ __('After your password, you will also enter a code from an app on your phone.') }}</p>
        <form method="POST" action="{{ route('two-factor.enable') }}" class="egho-auth-form">
            @csrf
            <button type="submit" class="egho-btn egho-btn-primary egho-auth-submit">{{ __('Set up now') }}</button>
        </form>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="egho-auth-alt">
        @csrf
        <button type="submit" class="egho-btn">{{ __('Sign out') }}</button>
    </form>

    <style>
        .egh-qr { margin: 12px 0; }
        .egh-qr svg { display: block; width: 192px; height: 192px; max-width: 100%; padding: 8px; background: #fff; border: 1px solid #d9e1ec; border-radius: 8px; box-sizing: content-box; }
        .egh-two-factor-steps { margin: 0 0 16px; padding-left: 20px; }
        .egh-two-factor-steps li { margin-bottom: 10px; }
        .egh-two-factor-steps code { overflow-wrap: anywhere; }
        .egh-recovery-codes { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 6px; margin: 12px 0; padding: 12px; list-style: none; background: #f4f7fb; border-radius: 8px; }
    </style>
@endsection
