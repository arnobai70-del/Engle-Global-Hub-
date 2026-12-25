{{-- Staff only: opens the form for the page being viewed, and marks a draft preview. --}}
@props(['data' => []])
@php
    $links = app(\App\Services\Content\PageEditLinks::class)->for(request(), $data);
    $isPreview = app(\App\Services\Content\PageState::class)->isPreview();
@endphp
@if($links !== [])
<aside class="sg-edit-bar" aria-label="{{ __('Edit this page') }}">
    @if($isPreview)<strong>{{ __('Draft preview: visitors do not see this yet.') }}</strong>@endif
    @foreach($links as $link)<a href="{{ $link['url'] }}">{{ $link['label'] }}</a>@endforeach
</aside>
@endif
