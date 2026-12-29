{{-- Common questions, budget and contact: three cards that share one row. A hidden card leaves its room to the others. --}}
@if($faqs->isNotEmpty())
@pageblock('home.team-faq', 'Common Questions')
<section class="eh-panel eh-questions" aria-labelledby="faq-title">
    <h2 id="faq-title">{{ __('Common Questions') }}</h2>
    @foreach($faqs as $faq)
        <details><summary>{{ $faq->localized('title') }}<x-site.line-icon name="chevron-down" size="19" /></summary><div class="eh-answer"><x-content-body :text="$faq->localized('body')" /></div></details>
    @endforeach
</section>
@endpageblock
@endif

@pageblock('home.costs', 'Know Your Budget')
<section class="eh-panel eh-budget" aria-labelledby="costs-title">
    <h2 id="costs-title">{{ __('Know Your Budget') }}</h2>
    @if($costs !== [])
    <table>
        <caption>{{ __('Estimated yearly costs') }}</caption>
        <tbody>
            @foreach($costs as $row)<tr><th scope="row">{{ $row['label'] }}</th><td>{{ $row['value'] }}</td></tr>@endforeach
        </tbody>
        @if($costTotal)<tfoot><tr><th scope="row">{{ __('Estimated total / year') }}</th><td>{{ preg_match('/^[\d.,\s–-]+$/u', $costTotal) === 1 ? 'MYR ' : '' }}{{ $costTotal }}</td></tr></tfoot>@endif
    </table>
    @else
    @if($plane)<div class="eh-budget-plane"><x-site.photo photo="home.plane" width="420" height="351" /></div>@endif
    <ul>
        <li><x-site.line-icon name="check" size="19" />{{ __('Tuition') }}</li>
        <li><x-site.line-icon name="check" size="19" />{{ __('Housing') }}</li>
        <li><x-site.line-icon name="check" size="19" />{{ __('Living costs') }}</li>
        <li><x-site.line-icon name="check" size="19" />{{ __('Student Pass') }}</li>
        <li><x-site.line-icon name="check" size="19" />{{ __('Our fee') }}</li>
    </ul>
    @endif
    <a class="eh-btn eh-btn-navy" href="@pagelink('home.ask-for-my-estimate', '#consultation-form', 'Ask for My Estimate')">{{ __('Ask for My Estimate') }}</a>
</section>
@endpageblock

@pageblock('home.visit', 'Visit or Call Us')
<section class="eh-panel eh-visit" aria-labelledby="visit-title">
    <div class="eh-visit-person"><x-site.photo photo="home.caller" width="730" height="1017" small /></div>
    <h2 id="visit-title">{{ __('Visit or Call Us') }}</h2>
    <p>{{ __('Not sure where to start? Talk to a consultant for free.') }}</p>
    @if($facts->phone())<a class="eh-btn eh-btn-white" href="{{ $facts->telUrl() }}"><x-site.line-icon name="phone" size="18" />{{ $facts->phoneDisplay() }}</a>@endif
    @if($whatsappUrl)<a class="eh-btn eh-btn-clear" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">{{ __('WhatsApp Us') }}</a>@endif
    @if($directionsUrl)<a class="eh-visit-directions" href="{{ $directionsUrl }}" target="_blank" rel="noopener noreferrer"><x-site.line-icon name="map-pin" size="17" />{{ __('Get directions') }}<span class="sg-visually-hidden">: {{ $address }}</span></a>@endif
</section>
@endpageblock
