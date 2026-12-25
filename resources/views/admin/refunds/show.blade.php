@extends('layouts.admin')
@php use App\Models\PaymentRefund; @endphp
@section('title', __('Refund').' '.$refund->reference)
@section('content')
<x-admin.page-header :title="$refund->reference" :description="__($refund->statusLabel())" icon="R" :eyebrow="__('Finance')"><a class="egh-button secondary" href="{{ route('admin.refunds.index') }}">{{ __('Back') }}</a></x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="egh-alert is-error" role="alert"><ul class="admin-error-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="egh-card"><dl class="stu-show">
<dt>{{ __('Amount') }}</dt><dd><strong>{{ \App\Services\Billing\Money::format($refund->amount, $refund->currency) }}</strong></dd>
<dt>{{ __('Payment') }}</dt><dd><a class="stu-link" href="{{ route('admin.payments.show', $refund->payment) }}">{{ $refund->payment->reference }}</a> ({{ \App\Services\Billing\Money::format($refund->payment->amount, $refund->payment->currency) }}) — {{ $refund->payment->payableLabel() }}</dd>
@if($refund->payment->invoice)<dt>{{ __('Invoice') }}</dt><dd><a class="stu-link" href="{{ route('admin.billing.show', $refund->payment->invoice) }}">{{ $refund->payment->invoice->displayNumber() }}</a></dd>@endif
<dt>{{ __('Reason') }}</dt><dd>{{ $refund->reason }}</dd>
<dt>{{ __('Method') }}</dt><dd>{{ __($refund->methodLabel()) }}</dd>
<dt>{{ __('Requested by') }}</dt><dd>{{ $refund->requestedBy?->name ?? '—' }}, {{ \App\Services\Billing\OfficeDate::time($refund->created_at) }}</dd>
@if($refund->reviewed_at)<dt>{{ __('Reviewed by') }}</dt><dd>{{ $refund->reviewedBy?->name ?? '—' }}, {{ \App\Services\Billing\OfficeDate::time($refund->reviewed_at) }}@if($refund->review_note) — {{ $refund->review_note }}@endif</dd>@endif
@if($refund->status === PaymentRefund::PAID)<dt>{{ __('Paid on') }}</dt><dd>{{ $refund->paid_on->format('j M Y') }} — {{ $refund->paidBy?->name ?? __('System') }}</dd>
<dt>{{ __('Transaction reference') }}</dt><dd>{{ $refund->payment_reference ?? '—' }}</dd>
<dt>{{ __('Proof') }}</dt><dd>@if($refund->proof_mime)<a class="stu-link" href="{{ route('admin.refunds.proof', $refund) }}">{{ __('Download proof') }}</a>@else — @endif</dd>@endif
</dl></div>
@if($refund->status === PaymentRefund::PAID && $refund->payment->invoice && ! $refund->payment->invoice->balance()->isSettled())
<div class="egh-alert" role="note">{{ __('Invoice :number is open again: :amount is due. If the service will not be given, cancel the invoice so the customer is not asked to pay.', ['number' => $refund->payment->invoice->displayNumber(), 'amount' => \App\Services\Billing\Money::format($refund->payment->invoice->balance()->due, $refund->currency)]) }}</div>
@endif
@can('refunds.approve')@if(in_array($refund->status, [PaymentRefund::REQUESTED, PaymentRefund::APPROVED], true))
<div class="egh-card"><h2>{{ $refund->status === PaymentRefund::REQUESTED ? __('Approve or reject') : __('Stop this refund') }}</h2>
@if((int) $refund->requested_by_user_id === (int) auth()->id())<p>{{ __('You asked for this refund, so another person must review it.') }}</p>@else
@if($refund->status === PaymentRefund::REQUESTED && ! $mayApprove)<p>{{ __('Only a super admin can approve a refund this large.') }}</p>@endif
<form method="POST" action="{{ route('admin.refunds.review', $refund) }}">@csrf @method('PATCH')
<div class="stu-form-grid"><label class="stu-full">{{ __('Note (needed when you reject)') }}<textarea name="review_note" maxlength="500">{{ old('review_note') }}</textarea></label></div>
<div class="admin-form-actions">@if($refund->status === PaymentRefund::REQUESTED && $mayApprove)<button class="egh-button" name="decision" value="approve">{{ __('Approve') }}</button> @endif<button class="egh-button danger" name="decision" value="reject">{{ __('Reject') }}</button></div></form>
@endif</div>
@endif @endcan
@if($refund->provider_refund_id || $refund->provider_note)<div class="egh-card"><p>{{ __('Provider refund number') }}: <strong>{{ $refund->provider_refund_id ?? '—' }}</strong>@if($refund->provider_note)<br>{{ $refund->provider_note }}@endif</p></div>@endif
@can('refunds.pay')
@if($refund->status === PaymentRefund::APPROVED && $refund->payment->onlinePayment)
<div class="egh-card"><h2>{{ __('Send back online') }}</h2><p>{{ __('This payment was made online, so the provider can return the money to the customer.') }}@if($refund->payment->onlinePayment->isSandbox()) <strong>{{ __('SANDBOX') }}</strong>@endif</p>
<form method="POST" action="{{ route('admin.refunds.provider.send', $refund) }}" onsubmit="return confirm(@js(__('Send this refund to the provider now?')))">@csrf<button class="egh-button">{{ __('Refund through the provider') }}</button></form></div>
@endif
@if($refund->status === PaymentRefund::PROCESSING)
<div class="egh-card"><h2>{{ __('With the provider') }}</h2><p>{{ __('Look in the provider\'s merchant panel. Mark it as paid when the money was sent.') }}</p>
@if($refund->provider_refund_id)<form method="POST" action="{{ route('admin.refunds.provider.check', $refund) }}">@csrf<button class="egh-button secondary">{{ __('Check status') }}</button></form>@endif
<details class="admin-more"><summary>{{ __('The provider did not send the money') }}</summary><form method="POST" action="{{ route('admin.refunds.provider.release', $refund) }}">@csrf<div class="stu-form-grid"><label class="stu-full">{{ __('What did you see in the merchant panel?') }}<input name="provider_note" maxlength="300" required></label></div><div class="admin-form-actions"><button class="egh-button danger">{{ __('Make it payable again') }}</button></div></form></details></div>
@endif
@if(in_array($refund->status, [PaymentRefund::APPROVED, PaymentRefund::PROCESSING], true))
<div class="egh-card"><h2>{{ __('Mark as paid') }}</h2><p>{{ __('Give the money back first, then record it here.') }}</p>
<form method="POST" action="{{ route('admin.refunds.pay', $refund) }}" enctype="multipart/form-data">@csrf @method('PATCH')
<div class="stu-form-grid">
<label>{{ __('Method') }}<select name="method" required>@foreach($refund->selectableMethods() as $value => $label)<option value="{{ $value }}" @selected(old('method', $refund->method) === $value)>{{ __($label) }}</option>@endforeach</select></label>
<label>{{ __('Paid on') }}<input type="date" name="paid_on" max="{{ \App\Services\Billing\OfficeDate::today() }}" value="{{ old('paid_on', \App\Services\Billing\OfficeDate::today()) }}" required></label>
<label>{{ __('Transaction reference') }}<input name="payment_reference" maxlength="100" value="{{ old('payment_reference', $refund->provider_refund_id) }}"></label>
<label>{{ __('Proof (PDF, JPG or PNG; max 5 MB)') }}<input type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png"></label>
</div><div class="admin-form-actions"><button class="egh-button">{{ __('Mark as paid') }}</button></div></form></div>
@endif @endcan
@endsection
