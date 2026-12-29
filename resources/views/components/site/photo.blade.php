{{--
    A photo that Admin › Website pages can change ("page.photo"), with its description. Phones get the small copy.
    The position chooses the part of the built-in photo to show; a photo that staff chose is centred.
--}}
@props(['photo', 'width', 'height', 'position' => null, 'small' => false, 'eager' => false])
@php
    $pageState = app(\App\Services\Content\PageState::class);
    $style = $position !== null && ! $pageState->hasOwnImage($photo) ? 'object-position: '.$position : null;
@endphp
<picture>@if(! $small)<source media="(max-width: 760px)" srcset="{{ $pageState->image($photo, true) }}">@endif<img {{ $attributes }} src="{{ $pageState->image($photo, $small) }}" alt="{{ $pageState->alt($photo) }}" width="{{ $width }}" height="{{ $height }}" @if($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async" @if($style) style="{{ $style }}" @endif></picture>
