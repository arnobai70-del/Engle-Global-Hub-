{{-- Describes a photo that is painted by the stylesheet, for people who cannot see it. Decoration has no description. --}}
@props(['photo'])
@php($alt = app(\App\Services\Content\PageState::class)->alt($photo))
@if($alt !== '')<span class="sg-visually-hidden" role="img" aria-label="{{ $alt }}"></span>@endif
