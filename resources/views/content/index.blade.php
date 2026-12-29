@extends('layouts.site')
@section('title', $heading)
@section('meta_description', $intro)
@section('body_class', 'public-page-body egho-page-body')
@section('content')
<main class="egho-page">
    <x-site.page-hero id="list-title" photo="articles.hero" :title="$heading" :lead="$intro" :crumbs="[[__('Home'), route('home')]]" />
    <div class="egho-shell">
        @if($entries->isEmpty())
            <section class="egho-contact-card"><p>{{ __('Nothing has been published here yet. Please check back soon or contact our team.') }}</p></section>
        @else
            <div class="eh-article-list">
                @foreach($entries as $entry)
                    <article class="eh-article-card">
                        @if($entry->cover)<img src="{{ $entry->cover->url() }}" alt="{{ $entry->cover->alt_text }}" loading="lazy" decoding="async" @if($entry->cover->width) width="{{ $entry->cover->width }}" height="{{ $entry->cover->height }}" @endif>@endif
                        <div>
                            <h2><a href="{{ $entry->publicUrl() }}">{{ $entry->localized('title') }}</a></h2>
                            @if($entry->category || $entry->location)<p class="egho-eyebrow">{{ implode(' · ', array_filter([$entry->category, $entry->location])) }}</p>@endif
                            <p>{{ $entry->localized('summary') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</main>
@endsection
