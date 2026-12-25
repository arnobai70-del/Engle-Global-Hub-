{{--
    The top of every inner page: breadcrumb, a navy band with the text, and one aircraft
    window with a photo that suits the page (Admin › Website pages, PagePhotos).
    On phones the window goes below the text and the buttons.

    photo: "page.hero". "own" and "own-alt": the photo of the record itself (a place, a
    package, a country), shown instead of the photo of the page.
    Slots: default = more text, actions = buttons, pills = more than one
    small label, aside = facts beside the text.
--}}
@props(['id', 'title', 'photo', 'lead' => null, 'pill' => null, 'crumbs' => [], 'current' => null, 'own' => null, 'ownAlt' => '', 'credit' => null])
@php
    $state = app(\App\Services\Content\PageState::class);
    // A record shows its own photo; the photo of the page is for records without one.
    $large = filled($own) ? \App\Services\Content\PagePhotos::address($own) : $state->image($photo);
    $small = filled($own) ? $large : $state->image($photo, true);
    $alt = filled($own) ? $ownAlt : $state->alt($photo);
    $aside ??= null;
    $actions ??= null;
    $pills ??= null;
@endphp
@push('head')
    <link rel="preload" as="image" href="{{ $small }}" media="(max-width: 980px)" fetchpriority="high">
    <link rel="preload" as="image" href="{{ $large }}" media="(min-width: 981px)" fetchpriority="high">
@endpush
<section {{ $attributes->class(['pl-hero']) }} aria-labelledby="{{ $id }}">
    <div class="v2-shell">
        @if($crumbs !== [])
            <nav class="v2-crumbs" aria-label="{{ __('Breadcrumb') }}">@foreach($crumbs as [$label, $url])<a href="{{ $url }}">{{ $label }}</a> / @endforeach<span aria-current="page">{{ $current ?? $title }}</span></nav>
        @endif
        <div @class(['pl-hero-band', 'has-aside' => $aside !== null])>
            <div class="pl-hero-copy">
                @if($pills !== null)<div class="pl-hero-pills">{{ $pills }}</div>@elseif(filled($pill))<span class="v2-pill v2-pill-light">{{ $pill }}</span>@endif
                <h1 id="{{ $id }}">{{ $title }}</h1>
                @if(filled($lead))<p>{{ $lead }}</p>@endif
                {{ $slot }}
                @if($actions !== null)<div class="v2-actions">{{ $actions }}</div>@endif
                @if(filled($credit))<p class="pl-hero-credit">{{ $credit }}</p>@endif
            </div>
            @if($aside !== null)<div class="pl-hero-aside">{{ $aside }}</div>@endif
            <div class="pl-window" style="--pl-window-photo: url('{{ $large }}'); --pl-window-photo-small: url('{{ $small }}')" @if($alt !== '') role="img" aria-label="{{ $alt }}" @else aria-hidden="true" @endif></div>
        </div>
    </div>
</section>
