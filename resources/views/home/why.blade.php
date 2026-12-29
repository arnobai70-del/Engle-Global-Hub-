{{-- Why choose us. The trade licence appears once Admin › Business facts has its number. --}}
@pageblock('home.trust', 'Why choose us?')
<section class="eh-section eh-why" aria-labelledby="why-title">
    <h2 id="why-title">{{ __('Why choose us?') }}</h2>
    <ul>
        <li><x-site.line-icon name="user" size="25" /><span><strong>{{ __('One Team') }}</strong>{{ __('From first call to landing') }}</span></li>
        <li><x-site.line-icon name="receipt" size="25" /><span><strong>{{ __('Written Quote') }}</strong>{{ __('Before you pay') }}</span></li>
        @if(filled($address))<li><x-site.line-icon name="building-2" size="25" /><span><strong>{{ __('Walk-in Office') }}</strong>{{ __('Gulshan, Dhaka') }}</span></li>@endif
        <li><x-site.line-icon name="languages" size="25" /><span><strong>{{ __('Bangla & English') }}</strong>{{ __('Support in both') }}</span></li>
        @feature('student-consultancy')<li><x-site.line-icon name="file-text" size="25" /><span><strong>{{ __('Track Online') }}</strong>{{ __('Your own login') }}</span></li>@endfeature
        @if($facts->get('trade_licence_no'))<li><x-site.line-icon name="landmark" size="25" /><span><strong>{{ __('Registered Company') }}</strong>{{ __('Trade licence :number', ['number' => $facts->get('trade_licence_no')]) }}</span></li>@endif
    </ul>
</section>
@endpageblock
