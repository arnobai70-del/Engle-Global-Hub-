@extends('layouts.site')
@section('title', __('Agent Portal'))
@section('robots', 'noindex,nofollow')
@section('body_class', 'public-page-body egho-page-body')
@section('content')
<x-site.portal active="agent" kind="agent">
<main class="egho-page">
    <div class="egho-shell">
        <section class="egho-contact-card">
            <h1>{{ $agent->partner_type === \App\Models\Agent::TYPE_B2B_PARTNER ? __('Egabe B2B partner portal') : __('Agent portal') }}</h1>
            <p>{{ $agent->company_name ?: $agent->name }}</p>
            @if(session('status'))<div class="egho-result-summary" role="status"><strong>{{ session('status') }}</strong></div>@endif
            <p><a class="egho-btn egho-btn-primary" href="{{ route('agent.referrals.create') }}">{{ __('Refer a student') }}</a> <a class="egho-btn" href="{{ route('agent.service-referrals.create') }}">{{ __('Refer a travel or business enquiry') }}</a></p>
        </section>
        <section class="sg-stats" aria-label="{{ __('Summary') }}">
            <div class="sg-card sg-stat"><span><strong>{{ $referrals->total() }}</strong><span>{{ __('Students referred') }}</span></span></div>
            <div class="sg-card sg-stat"><span><strong>{{ $serviceReferrals->count() }}</strong><span>{{ __('Travel and business referrals') }}</span></span></div>
        </section>
        <section class="egho-contact-card">
            <h2>{{ __('Your student referrals') }}</h2>
            @if($referrals->isEmpty())
                <p>{{ __('You have not referred any students yet.') }}</p>
            @else
                <div class="sg-table-scroll"><table class="sg-portal-table">
                    <thead><tr><th scope="col">{{ __('Reference') }}</th><th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Destination') }}</th><th scope="col">{{ __('Progress') }}</th><th scope="col">{{ __('Referred') }}</th></tr></thead>
                    <tbody>
                        @foreach($referrals as $referral)
                            <tr>
                                <td>{{ $referral->reference }}</td>
                                <td>{{ $referral->full_name }}</td>
                                <td>{{ $referral->destinationCountry?->name ?? '—' }}</td>
                                <td>@forelse($referral->applications as $application){{ __($application->status->stage()) }}: {{ __($application->status->label()) }}@if(! $loop->last)<br>@endif @empty{{ ucwords(str_replace('_', ' ', $referral->status)) }}@endforelse</td>
                                <td>{{ $referral->created_at->format('j M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
                {{ $referrals->links() }}
            @endif
            <h2>{{ __('Your travel and business referrals') }}</h2>
            @forelse($serviceReferrals as $referral)
                <p><strong>{{ $referral->reference }}</strong> — {{ __($referral->service->label()) }}@if($referral->categoryLabel()) ({{ __($referral->categoryLabel()) }})@endif — {{ $referral->full_name }} — {{ __($referral->statusLabel()) }} <small>{{ $referral->created_at->format('j M Y') }}</small></p>
            @empty
                <p>{{ __('No travel or business referrals yet.') }}</p>
            @endforelse
        </section>
    </div>
</main>
</x-site.portal>
@endsection
