{{--
    The top of every inner page: breadcrumb, the text on a light blue background, and a
    photo that suits the page (Admin › Website pages, PagePhotos). On phones the photo goes
    below the text and the buttons.

    photo: "page.hero". "own" and "own-alt": the photo of the record itself (a place, a
    package, a country), shown instead of the photo of the page.
    Slots: default = more text, actions = buttons, pills = more than one
    small label, aside = facts below the text and the photo.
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
<section {{ $attributes->class(['eh-page-hero']) }} aria-labelledby="{{ $id }}">
    <div class="eh-shell">
        @if($crumbs !== [])
            <nav class="v2-crumbs" aria-label="{{ __('Breadcrumb') }}">@foreach($crumbs as [$label, $url])<a href="{{ $url }}">{{ $label }}</a> / @endforeach<span aria-current="page">{{ $current ?? $title }}</span></nav>
        @endif
        <div class="eh-page-hero-grid">
            <div class="eh-page-hero-copy">
                @if($pills !== null)<div class="eh-page-hero-pills">{{ $pills }}</div>@elseif(filled($pill))<span class="v2-pill">{{ $pill }}</span>@endif
                <h1 id="{{ $id }}">{{ $title }}</h1>
                @if(filled($lead))<p>{{ $lead }}</p>@endif
                {{ $slot }}
                @if($actions !== null)<div class="v2-actions">{{ $actions }}</div>@endif
                @if(filled($credit))<p class="eh-page-hero-credit">{{ $credit }}</p>@endif
            </div>
            <picture class="eh-page-hero-photo">@if($small !== $large)<source media="(max-width: 980px)" srcset="{{ $small }}">@endif<img src="{{ $large }}" alt="{{ $alt }}" width="1000" height="700" fetchpriority="high" decoding="async"></picture>
            @if($aside !== null)<div class="eh-page-hero-aside">{{ $aside }}</div>@endif
        </div>
    </div>
</section>
