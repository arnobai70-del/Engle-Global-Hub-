{{-- Published places with a photo (Admin › Destinations). @var \Illuminate\Support\Collection $places @var array<string, array{string, string}> $placeCategories --}}
@if($places->isNotEmpty())
@pageblock('home.explore', 'Explore Bangladesh')
<section class="eh-section eh-explore" aria-labelledby="explore-title">
    <x-site.section-heading id="explore-title" :text="__('Explore *Bangladesh*')" />
    <div class="eh-places" style="--eh-columns: {{ min(6, max(3, $places->count())) }}">
        @foreach($places as $place)
            <div class="eh-place"><a class="eh-tile" href="{{ $place['url'] }}"><picture><source media="(max-width: 760px)" srcset="{{ $place['photo_small'] }}"><img src="{{ $place['photo'] }}" alt="{{ $place['alt'] }}" width="640" height="900" loading="lazy" decoding="async"></picture><h3>{{ $place['name'] }}@if($place['category'])<small>{{ $place['category'] }}</small>@endif</h3></a><x-site.save-heart type="place" :id="basename(parse_url($place['url'], PHP_URL_PATH))" :name="$place['name']" :url="$place['url']" /></div>
        @endforeach
    </div>
    <div class="eh-explore-links">
        @foreach($placeCategories as $category => [$icon, $label])
            <a href="{{ route('explore-bangladesh.index', ['category' => $category]) }}"><x-site.line-icon :name="$icon" size="22" />{{ $label }}</a>
        @endforeach
        @if($pageAvailable('map'))<a href="@pagelink('home.map', route('map'), 'Map')"><x-site.line-icon name="map" size="22" />{{ __('Map') }}</a>@endif
        <a class="eh-btn" href="@pagelink('home.plan-my-trip', route('explore-bangladesh.index').'#plan-trip', 'Plan My Trip')">{{ __('Plan My Trip') }}<x-site.line-icon name="arrow-right" size="19" /></a>
    </div>
</section>
@endpageblock
@endif
