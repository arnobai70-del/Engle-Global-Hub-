<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $siteName=$siteName??'Eagle Global Hub LTD';$siteTagline=$siteTagline??'Travel & Visa Services';$siteContact=$siteContact??[];$siteSocial=$siteSocial??[];$footerLinks=$footerLinks??[];
        $seoOverrides=app(\App\Services\SeoMetadata::class)->forRoute(request()->route()?->getName());$pageTitle=$seoOverrides['title']??trim($__env->yieldContent('title','Travel'));$pageDescription=$seoOverrides['description']??trim($__env->yieldContent('meta_description','Travel and booking services from '.$siteName.'.'));$canonical=trim($__env->yieldContent('canonical',url()->current()));$robots=trim($__env->yieldContent('robots','index,follow'));$ogTitle=trim($__env->yieldContent('og_title',$pageTitle));$ogDescription=trim($__env->yieldContent('og_description',$pageDescription));$ogImage=trim($__env->yieldContent('og_image',''));$twitterCard=trim($__env->yieldContent('twitter_card','summary_large_image'));$fullTitle=request()->routeIs('home')?$pageTitle:$pageTitle.' | '.$siteName;
        $decodeSection=static fn(string $value):string=>html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8');$pageTitle=$decodeSection($pageTitle);$pageDescription=$decodeSection($pageDescription);$canonical=$decodeSection($canonical);$ogTitle=$decodeSection(trim($__env->yieldContent('og_title')))?:$pageTitle;$ogDescription=$decodeSection(trim($__env->yieldContent('og_description')))?:$pageDescription;$ogImage=$decodeSection($ogImage)?:asset('images/malaysia/petronas-towers-night.webp');$twitterCard=$decodeSection($twitterCard);$fullTitle=request()->routeIs('home')?$pageTitle:$pageTitle.' | '.$siteName;
        $hreflangBase=filled(request()->route()?->getName())&&str_starts_with($robots,'index')?(string) strtok($canonical,'?'):null;if($hreflangBase!==null&&app()->getLocale()==='bn'){$canonical=$hreflangBase.'?lang=bn';}
        $themeCss=static function(string $file):string{$modifiedAt=@filemtime(public_path($file));return asset($file).($modifiedAt?'?v='.$modifiedAt:'');};
        $travelServices=$travelServices??[];
        $servicePageRouteName=static function(array $service):?string{
            $routeName=$service['page_route_name']??$service['route_name']??null;
            return is_string($routeName)&&\Illuminate\Support\Facades\Route::has($routeName)?$routeName:null;
        };
        $branding=rescue(fn()=>app(\App\Services\SettingService::class)->group('branding'),[],false);$headerTagline=app()->getLocale()==='bn'&&filled($branding['header_tagline_bn']??null)?$branding['header_tagline_bn']:(filled($branding['header_tagline']??null)?$branding['header_tagline']:__('Your Gateway to Study in Malaysia'));$siteLogo=$siteLogo??asset('images/eagle-global-hub-logo.png');
        $currentLocale=app()->getLocale();
        $routeName=(string) request()->route()?->getName();
        $leanPage=request()->routeIs('home','consultancy.malaysia','consultancy.singapore','consultancy.malaysia.guides.index','consultancy.guides.index','about','why-us','support','services.show','explore-bangladesh.index','explore-bangladesh.show','tour-packages.index','tour-packages.show','admin.tour-packages.preview','consultancy.malaysia.eligibility','consultancy.malaysia.courses','consultancy.malaysia.cost-calculator','appointments.book');
        $flightsUrl=auth()->check()?(auth()->user()->can('flights.search')?route('flights.index'):route('dashboard')):route('login');
        $phoneHref=app(\App\Services\SiteFacts::class)->telUrl();
        // "Animations" can be switched off for the whole website in Admin › Website pages › Homepage.
        $motionOn=app(\App\Services\Content\PageState::class)->isOn('home.animations');
    @endphp
    <title>{{ $fullTitle }}</title><meta name="description" content="{{ $pageDescription }}"><meta name="robots" content="{{ $robots }}"><link rel="canonical" href="{{ $canonical }}">@if($hreflangBase)<link rel="alternate" hreflang="en" href="{{ $hreflangBase }}"><link rel="alternate" hreflang="bn" href="{{ $hreflangBase }}?lang=bn"><link rel="alternate" hreflang="x-default" href="{{ $hreflangBase }}">@endif
    <meta property="og:type" content="website"><meta property="og:site_name" content="{{ $siteName }}"><meta property="og:title" content="{{ $ogTitle ?: $fullTitle }}"><meta property="og:description" content="{{ $ogDescription ?: $pageDescription }}"><meta property="og:url" content="{{ $canonical }}">@if($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="{{ $twitterCard }}"><meta name="twitter:title" content="{{ $ogTitle ?: $fullTitle }}"><meta name="twitter:description" content="{{ $ogDescription ?: $pageDescription }}">@if($ogImage)<meta name="twitter:image" content="{{ $ogImage }}">@endif
    <link rel="icon" type="image/png" href="{{ $siteLogo }}">
    {!! app(\App\Services\SiteSchema::class)->script([app(\App\Services\SiteSchema::class)->organization(['name' => $siteName, 'logo' => $siteLogo, 'email' => data_get($siteContact, 'email'), 'phone' => data_get($siteContact, 'phone_e164'), 'social' => $siteSocial])]) !!}
    {{-- Lean marketing pages skip app.css/app.js and the older stylesheets; egh-site-base.css carries the few rules they use. --}}
    @if($leanPage)
    <link rel="stylesheet" href="{{ $themeCss('css/egh-site-base.css') }}">
    @else
    @vite(['resources/css/app.css','resources/js/app.js']) {{ Vite::fonts() }}
        <link rel="stylesheet" href="{{ $themeCss('css/egh-ota.css') }}"><link rel="stylesheet" href="{{ $themeCss('css/egh-workspace.css') }}"><link rel="stylesheet" href="{{ $themeCss('css/egh-chrome.css') }}"><link rel="stylesheet" href="{{ $themeCss('css/egh-home-dynamic.css') }}"><link rel="stylesheet" href="{{ $themeCss('css/egh-travel-pages.css') }}"><link rel="stylesheet" href="{{ $themeCss('css/egh-final-polish.css') }}">
    @endif
    @stack('head')
    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $themeCss('css/egh-sg.css') }}">
    <link rel="stylesheet" href="{{ $themeCss('css/egh-v2.css') }}">
    <link rel="stylesheet" href="{{ $themeCss('css/egh-site-v3.css') }}">
    <link rel="stylesheet" href="{{ $themeCss(request()->routeIs('home')?'css/egh-home-v3.css':'css/egh-pages.css') }}">
    <link rel="stylesheet" href="{{ $themeCss('css/egh-motion.css') }}">
    @if($motionOn)<style>@media (prefers-reduced-motion: no-preference) { @@view-transition { navigation: auto; } }</style>@endif
    @include('partials.analytics.meta-pixel-head')
    {{-- Travelpayouts Drive: provider-supplied tag, production only (config services.travelpayouts.drive_script).
         Added after the page has loaded and isolated, so a failure in it can never break the site's own scripts. --}}
    @if(app()->environment('production') && filled($travelpayoutsScript = config('services.travelpayouts.drive_script')) && str_starts_with((string) $travelpayoutsScript, 'https://'))
    <script data-cfasync="false" data-no-defer="1" data-cmp-ab="2">
    window.addEventListener('load', function () {
        try {
            var script = document.createElement('script');
            script.async = true;
            script.setAttribute('data-cmp-ab', '2');
            script.src = @json($travelpayoutsScript, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            script.onerror = function () {};
            document.head.appendChild(script);
        } catch (error) {}
    });
    </script>
    @endif
</head>
<body class="site-body sg-body eh-body @yield('body_class')" data-motion="{{ $motionOn ? 'on' : 'off' }}" data-route="{{ $routeName }}" data-sending-label="{{ __('Sending…') }}">
@include('partials.analytics.meta-pixel-noscript')
<a href="#main-content" class="site-skip-link">{{ __('Skip to content') }}</a>
@php
    $facts = app(\App\Services\SiteFacts::class);
    $pageAvailable = static fn (string $route): bool => app(\App\Services\Content\PublicPageAvailability::class)->isAvailable($route);
    $officeHours = $facts->get('office_hours') ?? data_get($siteContact, 'hours');
    $consultationUrl = $facts->consultationUrl();
    $whatsappUrl = $facts->whatsappUrl(__('Hello Eagle Global Hub, I would like a free consultation.'));
    $navActive = static fn (array $prefixes): bool => collect($prefixes)->contains(fn (string $prefix): bool => str_starts_with($routeName, $prefix));
@endphp
<header class="sg-site-header">
    <div class="sg-topbar">
        <div class="sg-shell sg-topbar-inner">
            <div class="sg-topbar-links">
                @if(filled(data_get($siteContact, 'address')))<span class="sg-topbar-office"><x-site.line-icon name="building-2" size="18" />{{ __('Walk-in office in Gulshan, Dhaka') }}</span>@endif
                @if($officeHours)<span class="sg-topbar-hours"><x-site.line-icon name="calendar" size="18" />{{ $officeHours }}</span>@endif
            </div>
            <div class="sg-topbar-contact">
                @if($phoneHref)<a class="sg-topbar-phone" href="{{ $phoneHref }}"><x-site.line-icon name="phone" size="18" />{{ data_get($siteContact,'phone') }}</a>@endif
                @if(data_get($siteContact,'email'))<a class="sg-topbar-mail" href="mailto:{{ data_get($siteContact,'email') }}"><x-site.line-icon name="mail" size="18" />{{ data_get($siteContact,'email') }}</a>@endif
                <span class="sg-topbar-tools">
                <span class="sg-locale" aria-label="{{ __('Language') }}">
                    <a class="egho-switch" href="{{ request()->fullUrlWithQuery(['lang'=>'en']) }}" hreflang="en" lang="en" {!! $currentLocale==='en'?'aria-current="true" ':'' !!}data-locale-switch>EN</a>
                    <span aria-hidden="true">|</span>
                    <a class="egho-switch" href="{{ request()->fullUrlWithQuery(['lang'=>'bn']) }}" hreflang="bn" lang="bn" {!! $currentLocale==='bn'?'aria-current="true" ':'' !!}data-locale-switch>বাংলা</a>
                </span>
                {{-- Saved tours, places and courses: kept only in the visitor's browser, hidden while empty (egh-motion.js). --}}
                <details class="sg-dd eh-saved" data-saved data-remove="{{ __('Remove :name') }}" hidden>
                    <summary aria-label="{{ __('Saved items') }}"><x-site.line-icon name="heart" size="22" /><span data-saved-count></span></summary>
                    <div class="sg-dd-menu"><p>{{ __('Saved items') }}</p><ul></ul></div>
                </details>
                <form class="eh-search" method="GET" action="{{ route('search') }}" role="search">
                    <input type="search" name="q" minlength="2" maxlength="100" required placeholder="{{ __('Search') }}" aria-label="{{ __('Search') }}" hidden>
                    <a class="eh-search-open" href="{{ route('search') }}" aria-label="{{ __('Search') }}"><x-site.line-icon name="search" size="20" /></a>
                </form>
                </span>
            </div>
        </div>
    </div>
    <div class="sg-header">
        <div class="sg-shell sg-header-inner">
            <a href="{{ route('home') }}" class="sg-brand" aria-label="{{ $siteName }} home">
                <img class="sg-brand-logo" src="{{ $siteLogo }}" alt="{{ $siteName }} logo" width="240" height="241" onerror="this.onerror=null;this.src='{{ asset('images/eagle-global-hub-logo.png') }}'">
                <span class="sg-brand-copy"><strong>{{ $siteName }}</strong><small>{{ $headerTagline }}</small></span>
            </a>
            <button type="button" class="sg-burger" aria-controls="sg-primary-nav" aria-expanded="false" data-sg-burger><span class="sg-visually-hidden">{{ __('Menu') }}</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
            <nav class="sg-nav" id="sg-primary-nav" aria-label="Primary navigation" data-sg-nav>
                @php($headerMenu = app(\App\Services\Navigation\MenuService::class)->tree('header'))
                @if($headerMenu !== null)
                    @include('partials.menus.header', ['items' => $headerMenu])
                @else
                @feature('student-consultancy')
                {{-- One "Student Visa" item: its mega-menu lists every study destination. --}}
                @include('partials.menus.student-visa-mega', [
                    'label' => __('Student Visa'),
                    'active' => $navActive(['consultancy.']) || request()->is('services/student-visa'),
                    'links' => array_values(array_filter([
                        $pageAvailable('consultancy.malaysia.guides.index') ? ['label' => __('Malaysia Guides'), 'url' => route('consultancy.malaysia.guides.index')] : null,
                        $pageAvailable('consultancy.malaysia.institutions.index') ? ['label' => __('Institutions in Malaysia'), 'url' => route('consultancy.malaysia.institutions.index')] : null,
                        $pageAvailable('consultancy.guides.index') ? ['label' => __('Singapore Guides'), 'url' => route('consultancy.guides.index')] : null,
                        auth()->check() ? ['label' => __('My Applications'), 'url' => route('student.applications.index')] : null,
                    ])),
                ])
                @endfeature
                <details class="sg-dd" @if($navActive(['visa.', 'work-visa.', 'services.', 'travel-services.', 'hotels.', 'tours.', 'tour-packages.', 'flights.', 'service-enquiries.'])) data-active @endif>
                    <summary>{{ __('Visa & Travel') }}</summary>
                    <div class="sg-dd-menu">
                        @feature('visa')<a href="{{ route('services.show', 'tourist-visa') }}">{{ __('Tourist Visa') }}</a><a href="{{ route('services.show', 'business-visa') }}">{{ __('Business Visa') }}</a><a href="{{ route('work-visa.index') }}">{{ __('Work Visa') }}</a>@endfeature
                        <a href="{{ route('services.show', 'air-ticket') }}">{{ __('Air Tickets') }}</a>
                        @feature('hotels')<a href="{{ route('hotels.index') }}">{{ __('Hotels') }}</a>@endfeature
                        <a href="{{ route('services.show', 'holiday-packages') }}">{{ __('Holiday Packages') }}</a>
                        @if($pageAvailable('tour-packages.index'))<a href="{{ route('tour-packages.index') }}">{{ __('Tour Packages') }}</a>@endif
                        <a href="{{ route('services.show', 'group-tours') }}">{{ __('Group Tours') }}</a>
                        <a href="{{ route('services.show', 'foreigner-support') }}">{{ __('Foreigner Support') }}</a>
                        <a href="{{ route('travel-services.index') }}">{{ __('All travel services') }}</a>
                    </div>
                </details>
                <a href="{{ route('home') }}#how-it-works" class="sg-nav-link">{{ __('How it works') }}</a>
                <details class="sg-dd" @if(in_array($routeName, ['about', 'why-us', 'b2b.info'], true)) data-active @endif>
                    <summary>{{ __('About') }}</summary>
                    <div class="sg-dd-menu">
                        @feature('about')<a href="{{ route('about') }}">{{ __('About Us') }}</a>@endfeature
                        <a href="{{ route('why-us') }}">{{ __('Why Us') }}</a>
                    </div>
                </details>
                @feature('support')<a href="{{ route('support') }}" class="sg-nav-link" @if($routeName === 'support') aria-current="page" @endif>{{ __('Contact') }}</a>@endfeature
                @endif
                <details class="sg-dd sg-dd-more" data-sg-more hidden><summary>{{ __('More') }}</summary><div class="sg-dd-menu sg-dd-menu-end" data-sg-more-menu></div></details>
                <div class="sg-nav-actions">
                    @auth
                        <details class="sg-dd sg-dd-account">
                            <summary><span class="sg-avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span><span class="sg-account-name">{{ __('My Account') }}</span></summary>
                            <div class="sg-dd-menu sg-dd-menu-end">
                                @feature('dashboard')<a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>@endfeature
                                @feature('account')<a href="{{ route('account.overview') }}">{{ __('My Account') }}</a>@endfeature
                                @feature('student-consultancy')<a href="{{ route('student.applications.index') }}">{{ __('My Applications') }}</a>@endfeature
                                <a href="{{ route('service-enquiries.mine') }}">{{ __('My Enquiries') }}</a>
                                <a href="{{ route('notifications.index') }}">{{ __('Notifications') }}</a>
                                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Logout') }}</button></form>
                            </div>
                        </details>
                    @else
                        <a href="{{ route('login') }}" class="sg-icon-btn sg-login-btn" aria-label="{{ __('Login') }}" title="{{ __('Login') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span class="sg-login-label">{{ __('Login') }}</span></a>
                    @endauth
                    @php($ctaMenu = app(\App\Services\Navigation\MenuService::class)->tree('header_cta'))
                    @if($ctaMenu !== null)
                        {{-- One red call-to-action keeps the header calm; extra admin buttons stay hidden here. --}}
                        @foreach(array_slice($ctaMenu, 0, 1) as $button)<a href="{{ $button['url'] }}" class="sg-btn sg-btn-red sg-btn-sm" @if($button['new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $button['label'] }}</a>@endforeach
                    @else
                    <a href="{{ $consultationUrl }}" class="sg-btn sg-btn-red sg-btn-sm">{{ __('Free Consultation') }}</a>
                    @endif
                </div>
            </nav>
        </div>
    </div>
</header>
@if(app()->environment(['local','testing'])&&!request()->routeIs('home'))<div class="site-environment-banner" role="status"><strong>Development / sandbox environment:</strong> supplier availability may use fixture or sandbox data and must not be treated as live inventory.</div>@endif
@if(request()->attributes->get('super_admin_feature_preview'))<div class="site-environment-banner" role="status"><strong>Super Admin Preview:</strong> this feature is disabled or hidden for other users.</div>@endif
@if(session('api_waiting'))<div class="sg-shell"><div class="v2-notice" role="status" style="margin-top:1rem">{{ session('api_waiting') }}</div></div>@endif
<x-site.unshown-errors :content="$__env->yieldContent('content')" class="sg-shell v2-notice" style="margin-top:1rem" />
<div id="main-content">@yield('content')</div>
<footer class="sg-footer v2-footer">
    <div class="sg-shell">
        {{-- One footer band per page type (App\Services\Content\PageType); a view may set @section('page_type'). --}}
        @php($pageType = in_array($t = trim($__env->yieldContent('page_type')), \App\Services\Content\PageType::ALL, true) ? $t : app(\App\Services\Content\PageType::class)->for(request()))
        @include('partials.footer-cta', ['type' => $pageType])
        @php($footerMenu = app(\App\Services\Navigation\MenuService::class)->tree('footer'))
        <div class="sg-footer-main" style="--footer-columns: {{ $footerMenu !== null ? max(1, count($footerMenu)) : 4 }}">
            <div class="sg-footer-about">
                <a href="{{ route('home') }}" class="sg-brand sg-brand-light"><img class="sg-brand-logo" src="{{ $siteLogo }}" alt="{{ $siteName }} logo" width="240" height="241" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='{{ asset('images/eagle-global-hub-logo.png') }}'"><span class="sg-brand-copy"><strong>{{ $siteName }}</strong></span></a>
                <p>{{ filled($siteFooterDescription ?? null) ? __($siteFooterDescription) : __('Malaysia and Singapore student consultancy, visa and travel support from Dhaka.') }}</p>
                @include('partials.trust.social-links', ['links' => $siteSocial])
            </div>
            @if($footerMenu !== null)
                @include('partials.menus.footer', ['items' => $footerMenu])
            @else
            <div><h3>{{ __('Study') }}</h3><ul>
                @feature('student-consultancy')<li><a href="{{ route('consultancy.malaysia') }}">{{ __('Study in Malaysia') }}</a></li><li><a href="{{ route('consultancy.singapore') }}">{{ __('Study in Singapore') }}</a></li>@endfeature
                @if($pageAvailable('consultancy.institutions.index'))<li><a href="{{ route('consultancy.institutions.index') }}">{{ __('Institutions') }}</a></li>@endif
                <li><a href="{{ route('services.show', 'student-visa') }}">{{ __('Student\'s Pass') }}</a></li>
                @if($pageAvailable('consultancy.guides.index'))<li><a href="{{ route('consultancy.guides.index') }}">{{ __('Guides') }}</a></li>@endif
                @if($pageAvailable('success-stories.index'))<li><a href="{{ route('success-stories.index') }}">{{ __('Success stories') }}</a></li>@endif
            </ul></div>
            <div><h3>{{ __('Services') }}</h3><ul>
                @feature('visa')<li><a href="{{ route('visa.index') }}">{{ __('Visa services') }}</a></li>@endfeature
                <li><a href="{{ route('services.show', 'air-ticket') }}">{{ __('Air tickets') }}</a></li>
                <li><a href="{{ route('travel-services.index') }}">{{ __('Hotels & tours') }}</a></li>
                @feature('visa')<li><a href="{{ route('work-visa.index') }}">{{ __('Work visa') }}</a></li>@endfeature
            </ul></div>
            <div><h3>{{ __('Company') }}</h3><ul>
                @feature('about')<li><a href="{{ route('about') }}">{{ __('About us') }}</a></li>@endfeature
                <li><a href="{{ route('why-us') }}">{{ __('Why Us') }}</a></li>
                @feature('support')<li><a href="{{ route('support') }}">{{ __('Contact') }}</a></li>@endfeature
                <li><a href="{{ route('privacy') }}">{{ __('Privacy Policy') }}</a></li>
                <li><a href="{{ route('terms') }}">{{ __('Terms & Conditions') }}</a></li>
                @foreach($footerLinks as $link)@if(!empty($link['url'])&&!empty($link['title']))<li><a href="{{ $link['url'] }}">{{ $link['title'] }}</a></li>@endif @endforeach
            </ul></div>
            <div><h3>{{ __('More from us') }}</h3><ul>
                <li><a href="{{ route('services.show', 'export-import') }}">{{ __('Export & Import') }}</a></li>
                <li><a href="{{ route('services.show', 'civil-construction') }}">{{ __('Civil & Construction Work') }}</a></li>
                <li><a href="{{ route('b2b.info') }}">{{ __('Become a partner (B2B)') }}</a></li>
                <li><a href="{{ route('search') }}">{{ __('Search') }}</a></li>
                @foreach(['explore-bangladesh.index' => __('Explore Bangladesh'), 'offers.index' => __('Offers & Promotions'), 'reviews.index' => __('Reviews'), 'forums.index' => __('Forums'), 'inspiration.index' => __('Get Inspired'), 'restaurants.index' => __('Restaurants'), 'rewards.index' => __('Rewards'), 'map' => __('Map'), 'mobile-app' => __('Mobile App')] as $moreRoute => $moreLabel)
                    @if($pageAvailable($moreRoute))<li><a href="{{ route($moreRoute) }}">{{ $moreLabel }}</a></li>@endif
                @endforeach
            </ul></div>
            @endif
            <div class="sg-footer-reach"><h3>{{ __('Contact Us') }}</h3><ul class="sg-footer-contact">
                @if($phoneHref)<li><x-site.line-icon name="phone" size="18" /><a href="{{ $phoneHref }}">{{ data_get($siteContact,'phone') }}</a></li>@endif
                @if(data_get($siteContact,'email'))<li><x-site.line-icon name="mail" size="18" /><a href="mailto:{{ data_get($siteContact,'email') }}">{{ data_get($siteContact,'email') }}</a></li>@endif
                @if(data_get($siteContact,'address'))<li><x-site.line-icon name="map-pin" size="18" /><span>{{ data_get($siteContact,'address') }}</span></li>@endif
            </ul></div>
        </div>
        @php($credentials = $facts->credentials())
        <div class="sg-footer-bottom"><small>&copy; {{ now()->year }} {{ $siteName }}@if($credentials['trade_licence']) · {{ __('Trade licence :number', ['number' => $credentials['trade_licence']]) }}@endif @if($credentials['registration']) · {{ __('Registration :number', ['number' => $credentials['registration']]) }}@endif @if($credentials['maps_url']) · <a href="{{ $credentials['maps_url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Find us on Google Maps') }}</a>@endif @if($credentials['reviews_url']) · <a href="{{ $credentials['reviews_url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Google reviews') }}</a>@endif</small>@foreach(\App\Services\Content\PagePhotos::credits() as $credit)<small class="sg-photo-credits"><a href="{{ $credit['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Plane photo by :name', ['name' => $credit['name']]) }}</a>, <a href="https://creativecommons.org/licenses/by/2.0/" target="_blank" rel="noopener noreferrer license">CC BY 2.0</a> ({{ __('edited') }})</small>@endforeach<small>@if(\Illuminate\Support\Facades\Route::has('search'))<a href="{{ route('search') }}">{{ __('Search') }}</a> · @endif<a href="{{ route('privacy') }}">{{ __('Privacy Policy') }}</a> · <a href="{{ route('terms') }}">{{ __('Terms & Conditions') }}</a></small></div>
    </div>
</footer>
<script src="{{ $themeCss('js/egh-sg-nav.js') }}" defer></script>
<script src="{{ $themeCss('js/egh-motion.js') }}" data-hold="{{ __('Hold to delete') }}" defer></script>
<x-site.whatsapp-float />
<x-site.mobile-bar />
<x-site.edit-bar :data="\Illuminate\Support\Arr::where(get_defined_vars(), static fn (mixed $value): bool => $value instanceof \Illuminate\Database\Eloquent\Model)" />
@stack('scripts')</body></html>
