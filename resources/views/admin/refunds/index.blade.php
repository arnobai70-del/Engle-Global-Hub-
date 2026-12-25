@extends('layouts.admin')
@section('title', __('Refunds'))
@section('content')
<x-admin.page-header :title="__('Refunds')" :description="__('One person asks, another approves. Open a payment to ask for a refund.')" icon="R" :eyebrow="__('Finance')" />
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
<p class="stu-muted">{{ __('Refunds above :amount need a super admin.', ['amount' => \App\Services\Billing\Money::format($limit, 'BDT')]) }} @role('super-admin')<a class="stu-link" href="{{ route('admin.settings.manage', ['group' => 'finance']) }}">{{ __('Change the limit') }}</a>@endrole</p>
<div class="egh-card stu-filter"><a class="egh-button {{ $status === '' ? '' : 'secondary' }}" href="{{ route('admin.refunds.index') }}">{{ __('All') }}</a>@foreach(\App\Models\PaymentRefund::STATUSES as $value => $label) <a class="egh-button {{ $status === $value ? '' : 'secondary' }}" href="{{ route('admin.refunds.index', ['status' => $value]) }}">{{ __($label) }}</a>@endforeach</div>
<div class="egh-card admin-table-card"><table class="stu-table"><thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Payment') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Requested by') }}</th><th></th></tr></thead><tbody>
@forelse($refunds as $refund)<tr><td>{{ $refund->reference }}</td><td>{{ $refund->payment->reference }}@if($refund->payment->invoice)<br><span class="stu-muted">{{ $refund->payment->invoice->number }}</span>@endif</td><td>{{ \App\Services\Billing\Money::format($refund->amount, $refund->currency) }}</td><td>{{ __($refund->statusLabel()) }}</td><td>{{ $refund->requestedBy?->name ?? '—' }}</td><td><a class="stu-link" href="{{ route('admin.refunds.show', $refund) }}">{{ __('Open') }}</a></td></tr>@empty<tr><td colspan="6">{{ __('Nothing here yet.') }}</td></tr>@endforelse
</tbody></table></div>@if($refunds->hasPages())<div class="admin-pagination">{{ $refunds->links() }}</div>@endif
@endsection
