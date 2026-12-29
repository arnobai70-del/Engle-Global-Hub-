{{-- Every study country with a public page (Admin › Study destinations). @var list<array<string, ?string>> $countries --}}
@if($countries !== [])
@pageblock('home.destinations', 'Study Destinations')
<section class="eh-section" id="study-destinations" aria-labelledby="destinations-title">
    <x-site.section-heading id="destinations-title" :text="__('Study *Destinations*')" />
    <div class="eh-cards" style="--eh-columns: {{ \App\Services\Content\HomepageSections::columns(count($countries)) }}">
        @foreach($countries as $country)
            <a class="eh-country" href="{{ $country['url'] }}">
                <span class="eh-country-photo"><img src="{{ $country['photo'] }}" alt="{{ $country['alt'] }}" width="480" height="430" loading="lazy" decoding="async" @if($country['position']) style="object-position: {{ $country['position'] }}" @endif></span>
                <div class="eh-country-text">
                    @if($country['flag'])<img class="eh-country-flag" src="{{ $country['flag'] }}" alt="" width="42" height="30" loading="lazy" decoding="async">@endif
                    <h3>{{ $country['name'] }}</h3>
                    <span class="eh-more">{{ __('Learn more') }}<x-site.line-icon name="arrow-right" size="16" /></span>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endpageblock
@endif
