@extends('layouts.admin')
@section('title', 'Payment '.$payment->reference)
@section('content')
<x-admin.page-header :title="$payment->reference" :description="$payment->statusLabel()" icon="P" eyebrow="Finance"><a class="egh-button secondary" href="{{ route('admin.payments.index') }}">Back</a></x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="egh-alert is-error" role="alert"><ul class="admin-error-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="egh-card"><dl class="stu-show">
<dt>For</dt><dd>{{ $payment->payableLabel() }}</dd>
<dt>Amount</dt><dd>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</dd>
<dt>Method</dt><dd>{{ __($payment->methodLabel()) }}@if($payment->onlinePayment?->isSandbox()) <strong>{{ __('SANDBOX') }}</strong>@endif</dd>
<dt>Paid on</dt><dd>{{ $payment->paid_on->format('j M Y') }}</dd>
<dt>Transaction reference</dt><dd>{{ $payment->payer_reference ?? '—' }}</dd>
<dt>Purpose</dt><dd>{{ $payment->purpose }}</dd>
<dt>Receipt</dt><dd>@if($payment->receipt_mime)<a class="stu-link" href="{{ route('admin.payments.receipt', $payment) }}">Download receipt</a>@else Not attached @endif</dd>
@if($payment->invoice)<dt>{{ __('Invoice') }}</dt><dd>@can('billing.view')<a class="stu-link" href="{{ route('admin.billing.show', $payment->invoice) }}">{{ $payment->invoice->displayNumber() }}</a>@else{{ $payment->invoice->displayNumber() }}@endcan</dd>@endif
@if($payment->status === \App\Models\PaymentRecord::STATUS_VERIFIED)<dt>{{ __('Money receipt') }}</dt><dd>@if($payment->moneyReceipt)<a class="stu-link" href="{{ route('admin.payments.money-receipt.show', $payment) }}" target="_blank" rel="noopener">{{ $payment->moneyReceipt->number }}</a> · <a class="stu-link" href="{{ route('admin.payments.money-receipt.show', ['payment' => $payment, 'download' => 1]) }}">{{ __('Download PDF') }}</a>@else @can('payments.verify')<form method="POST" action="{{ route('admin.payments.money-receipt.store', $payment) }}">@csrf<button class="egh-button secondary">{{ __('Make money receipt') }}</button></form>@else — @endcan @endif</dd>@endif
<dt>Recorded by</dt><dd>{{ $payment->recordedBy?->name ?? '—' }}, {{ \App\Services\Billing\OfficeDate::time($payment->created_at) }}</dd>
@if($payment->verified_at)<dt>Reviewed by</dt><dd>{{ $payment->verifiedBy?->name ?? '—' }}, {{ \App\Services\Billing\OfficeDate::time($payment->verified_at) }}@if($payment->verification_note) — {{ $payment->verification_note }}@endif</dd>@endif
</dl></div>
@can('payments.verify')@if($payment->status === \App\Models\PaymentRecord::STATUS_PENDING)
<div class="egh-card"><h2>Verify payment</h2>
<p>Check the amount against the bank, mobile-banking or cash records before verifying. You cannot verify a payment you recorded.</p>
<form method="POST" action="{{ route('admin.payments.verify', $payment) }}">@csrf @method('PATCH')
<div class="stu-form-grid"><label>Decision<select name="status"><option value="verified">Verified — money received</option><option value="rejected">Rejected</option></select></label><label class="stu-full">Note<textarea name="verification_note" maxlength="1000"></textarea></label></div>
<div class="admin-form-actions"><button class="egh-button">Save decision</button></div></form></div>
@endif @endcan
@if($payment->refunds->isNotEmpty() || ($refundable?->isPositive() && auth()->user()->can('refunds.request')))
<div class="egh-card admin-table-card"><h2>{{ __('Refunds') }}</h2>
@if($payment->refunds->isNotEmpty())<table class="stu-table"><thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Requested by') }}</th></tr></thead><tbody>
@foreach($payment->refunds as $refund)<tr><td><a class="stu-link" href="{{ route('admin.refunds.show', $refund) }}">{{ $refund->reference }}</a></td><td>{{ \App\Services\Billing\Money::format($refund->amount, $refund->currency) }}</td><td>{{ __($refund->statusLabel()) }}</td><td>{{ $refund->requestedBy?->name ?? '—' }}</td></tr>@endforeach
</tbody></table>@endif
@can('refunds.request')@if($refundable?->isPositive())
<details class="admin-more" @if($errors->hasAny(['amount', 'reason'])) open @endif><summary><strong>{{ __('Ask for a refund') }}</strong></summary>
<form method="POST" action="{{ route('admin.payments.refunds.store', $payment) }}">@csrf
<div class="stu-form-grid" style="margin-top:14px">
<label>{{ __('Amount') }}<input type="number" name="amount" step="0.01" min="0.01" max="{{ $refundable }}" value="{{ old('amount', $refundable) }}" required></label>
<label>{{ __('Method') }}<select name="method" required>@foreach(array_intersect_key(\App\Models\PaymentRecord::ONLINE_METHODS, [$payment->method => true]) + \App\Models\PaymentRecord::METHODS as $value => $label)<option value="{{ $value }}" @selected(old('method', $payment->method) === $value)>{{ __($label) }}</option>@endforeach</select></label>
<label class="stu-full">{{ __('Reason') }}<textarea name="reason" maxlength="500" required>{{ old('reason') }}</textarea></label>
</div><div class="admin-form-actions"><button class="egh-button">{{ __('Ask for a refund') }}</button></div></form></details>
@endif @endcan
</div>
@endif
@endsection
