{{-- Hero: headline, person in front of the city, and the free call form. @var ?array $newsTicker @var bool $plane --}}
<section @class(['eh-hero', 'has-news-ticker' => $newsTicker !== null, 'no-plane' => ! $plane]) aria-labelledby="hero-title">
    @if($newsTicker)
        @include('partials.news-ticker', ['ticker' => $newsTicker])
    @endif
    <div class="eh-hero-stage">
        <div class="eh-hero-city" aria-hidden="true"><x-site.photo photo="home.hero" width="1600" height="900" eager /></div>
        <div class="eh-hero-city eh-hero-city-second" aria-hidden="true"><x-site.photo photo="home.hero-second" width="1600" height="1067" /></div>
        <div class="eh-hero-fade"></div>
        @if($plane)<div class="eh-hero-plane"><x-site.photo photo="home.plane" width="420" height="351" eager /></div>@endif
        <div class="eh-hero-person"><x-site.photo photo="home.person" width="810" height="1164" eager /></div>
        <div class="eh-hero-copy">
            <p class="eh-hero-eyebrow">{{ __('Study. Visa. Travel. One team.') }}</p>
            <h1 id="hero-title"><x-site.accent :text="__('Your Journey to *Malaysia* Starts Here')" /></h1>
            <p class="eh-hero-lead">{{ __('Admission, Student Pass, flight and housing, arranged from Dhaka.') }}</p>
            <div class="eh-hero-actions">
                <a class="eh-btn" href="@pagelink('home.book-a-free-consultation', '#consultation-form', 'Book Free Consultation')">{{ __('Book Free Consultation') }}<x-site.line-icon name="arrow-right" size="19" /></a>
                <a class="eh-btn eh-btn-outline" href="@pagelink('home.explore-countries', $countriesUrl, 'Explore Countries')">{{ __('Explore Countries') }}</a>
                @if($whatsappUrl)<a class="eh-btn eh-btn-chat" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"><x-site.line-icon name="message-circle" size="20" />{{ __('WhatsApp Us') }}</a>@endif
            </div>
            <ul class="eh-hero-points">
                <li><x-site.line-icon name="receipt" size="30" />{{ __('Written fee quote') }}</li>
                @if(filled($address))<li><x-site.line-icon name="building-2" size="30" />{{ __('Gulshan office') }}</li>@endif
                <li><x-site.line-icon name="languages" size="30" />{{ __('Bangla & English') }}</li>
            </ul>
            @if($stats !== [])
            <dl class="eh-hero-numbers">
                @foreach($stats as $stat)<div><dt>{{ $stat['label'] }}</dt><dd>{{ $stat['value'] }}</dd></div>@endforeach
            </dl>
            @endif
        </div>
        <x-site.consultation-form class="eh-hero-form" source="home" anchor="consultation-form" :title="__('Get a *Free Call*')" :subtitle="$facts->get('reply_time') ? null : ''" />
    </div>
</section>
