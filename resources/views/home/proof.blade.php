{{-- Partners, success stories, team and office map: each appears only with real content. --}}
@if($partners->isNotEmpty())
@pageblock('home.partners', 'Institutions we work with')
<section class="eh-section eh-partners" aria-labelledby="partners-title">
    <x-site.section-heading id="partners-title" :text="__('Institutions we work with')" />
    <ul>
        @foreach($partners as $partner)
            <li><img src="{{ $partner->logo->url() }}" alt="{{ $partner->logo->alt_text ?: $partner->name }}" width="{{ $partner->logo->width ?: 160 }}" height="{{ $partner->logo->height ?: 64 }}" loading="lazy" decoding="async"></li>
        @endforeach
    </ul>
</section>
@endpageblock
@endif

@if($stories->isNotEmpty() || $googleRating)
@pageblock('home.stories', 'Success stories')
<section class="eh-section eh-stories" aria-labelledby="stories-title">
    <x-site.section-heading id="stories-title" :text="__('Students who made it')" />
    @include('partials.trust.stories', ['stories' => $stories])
    @if($googleRating)
        <p class="eh-rating"><strong>{{ __('Google rating :rating ★', ['rating' => $googleRating['rating']]) }}</strong> · {{ __('from :count reviews', ['count' => $googleRating['count']]) }} · <a href="{{ $googleRating['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Read on Google') }}</a></p>
    @endif
</section>
@endpageblock
@endif

@if($team->isNotEmpty())
@pageblock('home.team', 'Team')
<section class="eh-section" aria-labelledby="team-title">
    <x-site.section-heading id="team-title" :text="__('Real people, real office')" />
    <ul class="eh-team">
        @foreach($team as $member)
            <li><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($member->photo_path) }}" alt="{{ $member->name }}" width="240" height="240" loading="lazy" decoding="async"><strong>{{ $member->name }}</strong><span>{{ $member->role_title }}</span></li>
        @endforeach
    </ul>
</section>
@endpageblock
@endif

@if($facts->mapEmbedUrl())
@pageblock('home.office-map', 'Map of our office')
<section class="eh-section" aria-labelledby="office-map-title">
    <x-site.section-heading id="office-map-title" :text="__('Map of our office')" />
    <iframe class="eh-office-map" src="{{ $facts->mapEmbedUrl() }}" title="{{ __('Map of our office') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
</section>
@endpageblock
@endif
