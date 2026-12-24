{{-- The lower part of the customer dashboard: money, enquiries, travel services and quick links. --}}
@php
    $customer = auth()->user();
    $openBills = \App\Models\BillingDocument::query()->visibleToCustomer($customer)->withBalance()
        ->where('type', \App\Models\BillingDocument::INVOICE)->where('status', \App\Models\BillingDocument::ISSUED)->whereRaw(\App\Services\Billing\InvoiceBalance::DUE_SQL.' > 0')->count();
    $enquiries = \App\Models\ServiceEnquiry::query()->where('user_id', $customer->getKey())->count();
    $agentPortal = app(\App\Services\AgentPortal::class)->agentFor($customer);
    $providers = app(\App\Services\Integrations\ProviderStatus::class);
@endphp
<section class="sg-stats" aria-label="{{ __('Bills and enquiries') }}">
    <a class="sg-card sg-stat" href="{{ route('billing.index') }}"><span class="sg-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg></span><span><strong>{{ $openBills }}</strong><span>{{ __('Bills to pay') }}</span></span></a>
    <a class="sg-card sg-stat" href="{{ route('service-enquiries.mine') }}"><span class="sg-icon sg-icon-green"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H8l-4 4z"/></svg></span><span><strong>{{ $enquiries }}</strong><span>{{ __('My Enquiries') }}</span></span></a>
</section>
<section class="sg-card sg-portal-block" aria-labelledby="portal-services">
    <h2 id="portal-services">{{ __('Travel services') }}</h2>
    <ul class="sg-portal-links">
        @foreach (['flights' => [__('Flights'), 'flights.search'], 'hotels' => [__('Hotels'), 'hotels.search'], 'tours' => [__('Tours'), 'tours.search'], 'visa' => [__('Visa'), 'visa.view']] as $service => [$serviceLabel, $servicePermission])
            @feature($service)
                @php($isOnline = $providers->of($service, $customer) === \App\Services\Integrations\ProviderStatus::LIVE && $customer->can($servicePermission))
                <li><a href="{{ route($service.'.index') }}"><strong>{{ $serviceLabel }}</strong><span>{{ $isOnline ? __('Search online') : __('Ask our team for a quote') }}</span></a></li>
            @endfeature
        @endforeach
        @if($agentPortal)<li><a href="{{ route('agent.index') }}"><strong>{{ __('Agent Portal') }}</strong><span>{{ __('Your referrals') }}</span></a></li>@endif
        @feature('account')<li><a href="{{ route('account.overview') }}"><strong>{{ __('My Account') }}</strong><span>{{ __('Name, email and security') }}</span></a></li>@endfeature
    </ul>
</section>
