{{-- Business services and partners. --}}
@pageblock('home.business', 'For Your Business')
<section class="eh-section" aria-labelledby="business-title">
    <x-site.section-heading id="business-title" :text="__('For Your *Business*')" />
    <div class="eh-business">
        <a class="eh-business-card" href="@pagelink('home.export-import', route('services.show', 'export-import'), 'Export & Import')"><x-site.photo photo="home.business-trade" width="900" height="600" position="60% 100%" /><div class="eh-business-label"><x-site.line-icon name="ship" size="32" /><div><h3>{{ __('Export & Import') }}</h3><p>{{ __('Send us your requirement') }}</p></div><x-site.line-icon name="arrow-right" size="21" /></div></a>
        <a class="eh-business-card" href="@pagelink('home.civil-construction', route('services.show', 'civil-construction'), 'Civil & Construction')"><x-site.photo photo="home.business-construction" width="900" height="600" position="50% 40%" /><div class="eh-business-label"><x-site.line-icon name="hard-hat" size="32" /><div><h3>{{ __('Civil & Construction') }}</h3><p>{{ __('Building and land work') }}</p></div><x-site.line-icon name="arrow-right" size="21" /></div></a>
        <a class="eh-business-card" href="@pagelink('home.become-a-partner', route('b2b.info'), 'Become a B2B Partner')"><x-site.photo photo="home.business-partner" width="900" height="600" position="40% 20%" /><div class="eh-business-label"><x-site.line-icon name="handshake" size="32" /><div><h3>{{ __('Become a B2B Partner') }}</h3><p>{{ __('For agents and agencies') }}</p></div><x-site.line-icon name="arrow-right" size="21" /></div></a>
    </div>
</section>
@endpageblock
