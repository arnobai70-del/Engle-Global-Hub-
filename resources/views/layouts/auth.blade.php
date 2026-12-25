<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php $siteFacts = app(\App\Services\SiteFacts::class); @endphp
    <title>{{ $siteFacts->withCompanyName(__(html_entity_decode(trim($__env->yieldContent('title', 'Eagle Global Hub LTD')), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) }}</title>

    <meta
        name="description"
        content="{{ $siteFacts->withCompanyName('Secure account access for Eagle Global Hub LTD flight and travel services.') }}"
    >

    {{-- Account pages are not search results: keep them out of the index but let crawlers follow links.
         Only pages without secrets in the URL get a canonical (never the password-reset token page). --}}
    @php
        $authTitle = $siteFacts->withCompanyName(__(html_entity_decode(trim($__env->yieldContent('title', 'Eagle Global Hub LTD')), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $authCanonical = request()->routeIs('login', 'register', 'password.request') ? request()->url() : null;
    @endphp
    <meta name="robots" content="noindex,follow">
    @if($authCanonical)<link rel="canonical" href="{{ $authCanonical }}">@endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteFacts->companyName() }}">
    <meta property="og:title" content="{{ $authTitle }}">
    <meta property="og:description" content="{{ $siteFacts->withCompanyName('Secure account access for Eagle Global Hub LTD flight and travel services.') }}">
    @if($authCanonical)<meta property="og:url" content="{{ $authCanonical }}">@endif

    @php
        $officialLogo = rescue(fn () => app(\App\Services\HomepageContentService::class)->mediaUrl(app(\App\Services\SettingService::class)->get('general', 'logo_path'), asset('images/eagle-global-hub-logo.png')), asset('images/eagle-global-hub-logo.png'), false);
    @endphp

    <link rel="icon" type="image/png" href="{{ $officialLogo }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ Vite::fonts() }}

    @php
        $themeCss = static function (string $file): string {
            $modifiedAt = @filemtime(public_path($file));
            return asset($file).($modifiedAt ? '?v='.$modifiedAt : '');
        };
    @endphp

    <link rel="stylesheet" href="{{ $themeCss('css/egh-ota.css') }}">
    <link rel="stylesheet" href="{{ $themeCss('css/egh-final-polish.css') }}">
    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/poppins-700-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $themeCss('css/egh-sg.css') }}">
    <link rel="stylesheet" href="{{ $themeCss('css/egh-v2.css') }}">
    <link rel="stylesheet" href="{{ $themeCss('css/egh-pages.css') }}">
    <style>
        .egho-auth-brand{display:inline-flex!important;align-items:center!important;gap:10px!important;text-decoration:none!important;min-width:0;max-width:100%}
        .egho-auth-brand-logo{display:block!important;width:auto!important;height:68px!important;max-width:150px!important;object-fit:contain!important;object-position:left center!important;flex:none!important}
        .egho-auth-brand-copy{display:grid!important;gap:3px!important;line-height:1.1!important;min-width:0!important}
        .egho-auth-brand-copy strong{color:#fff!important;font-size:18px!important;font-weight:800!important;letter-spacing:-.2px!important;white-space:nowrap!important}
        .egho-auth-brand-copy small{color:rgba(255,255,255,.72)!important;font-size:10px!important;font-weight:700!important;letter-spacing:.07em!important;text-transform:uppercase!important;white-space:nowrap!important}
        @media(max-width:720px){
            .egho-auth-visual-top{align-items:center!important;gap:12px!important;flex-wrap:wrap!important}
            .egho-auth-brand-logo{height:60px!important;max-width:130px!important}
            .egho-auth-brand-copy strong{font-size:15px!important}
            .egho-auth-brand-copy small{font-size:8.5px!important}
            .egho-auth-back{margin-left:auto!important}
        }
        @media(max-width:420px){
            .egho-auth-brand{gap:7px!important}
            .egho-auth-brand-logo{height:54px!important;max-width:110px!important}
            .egho-auth-brand-copy strong{font-size:13px!important}
            .egho-auth-brand-copy small{font-size:7.5px!important;letter-spacing:.04em!important}
        }
    </style>
    @include('partials.analytics.meta-pixel-head')
</head>

<body class="auth-body sg-auth-body">

    @include('partials.analytics.meta-pixel-noscript')

    <main class="egho-auth">

        <section class="egho-auth-visual" style="--egh-auth-photo: url('@pageimage('sign-in.side')')">
            <x-site.photo-alt photo="sign-in.side" />

            <div class="egho-auth-visual-top">

                <a href="{{ route('home') }}" class="egho-auth-brand" aria-label="{{ $siteFacts->withCompanyName(__('Eagle Global Hub LTD home')) }}">
                    <img
                        src="{{ $officialLogo }}"
                        alt="{{ $siteFacts->withCompanyName(__('Eagle Global Hub LTD logo')) }}"
                        class="egho-auth-brand-logo"
                        onerror="this.onerror=null;this.src='{{ asset('images/eagle-global-hub-logo.png') }}'"
                        width="240"
                        height="241"
                    >
                    <span class="egho-auth-brand-copy">
                        <strong>{{ $siteFacts->companyName() }}</strong>
                        <small>{{ __('Travel & Visa Services') }}</small>
                    </span>
                </a>

                <a href="{{ route('home') }}" class="egho-auth-back">
                    {{ __('Back to website') }}
                </a>

            </div>

            <div class="egho-auth-visual-body">

                <span class="egho-eyebrow">
                    {{ __('SECURE TRAVEL ACCOUNT') }}
                </span>

                <h1>
                    {{ $siteFacts->withCompanyName(__(html_entity_decode(trim($__env->yieldContent('hero-title', 'Your journey starts with secure account access.')), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) }}
                </h1>

                <p>
                    {{ $siteFacts->withCompanyName(__(html_entity_decode(trim($__env->yieldContent('hero-description', 'Search, review and manage your flight journey from one verified account.')), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) }}
                </p>

                <ul class="egho-auth-points">

                    <li>
                        <span class="egho-auth-tick" aria-hidden="true">&#10003;</span>
                        <span>
                            <strong>{{ __('Verified account access') }}</strong>
                            <small>{{ __('Protected areas require authenticated and verified access.') }}</small>
                        </span>
                    </li>

                    <li>
                        <span class="egho-auth-tick" aria-hidden="true">&#10003;</span>
                        <span>
                            <strong>{{ __('Clear booking flow') }}</strong>
                            <small>{{ __('Review important itinerary and booking states as you continue.') }}</small>
                        </span>
                    </li>

                    <li>
                        <span class="egho-auth-tick" aria-hidden="true">&#10003;</span>
                        <span>
                            <strong>{{ __('Server-authoritative actions') }}</strong>
                            <small>{{ __('Sensitive booking and payment decisions remain server controlled.') }}</small>
                        </span>
                    </li>

                </ul>

            </div>

            <small class="egho-auth-visual-foot">
                {{ $siteFacts->companyName() }}
            </small>

        </section>

        <section class="egho-auth-panel">

            <div class="egho-auth-card">

                @if ($errors->any())
                    <div class="auth-alert auth-alert-error" role="alert">
                        <strong>{{ __('Please check the form.') }}</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('status') && ! in_array(session('status'), ['verification-link-sent', 'two-factor-authentication-enabled', 'two-factor-authentication-confirmed', 'two-factor-authentication-disabled', 'recovery-codes-generated'], true))
                    <div class="auth-alert auth-alert-success" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')

                <div class="egho-auth-meta">
                    <span>{{ __('Secure account access') }}</span>
                    <a href="{{ route('home') }}">{{ $siteFacts->companyName() }}</a>
                </div>

            </div>

        </section>

    </main>

    <x-site.whatsapp-float />
</body>
</html>