{{-- A small photo on a card for a service, a country or a place. The card's title names it, so the photo is decoration. --}}
@props(['photo' => null, 'src' => null])
<img {{ $attributes->class(['eh-photo-tile']) }} src="{{ $src ?? app(\App\Services\Content\PageState::class)->image($photo, true) }}" alt="" width="104" height="104" loading="lazy" decoding="async">
