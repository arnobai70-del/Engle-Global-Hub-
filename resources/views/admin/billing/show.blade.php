@extends('layouts.admin')
@php
    use App\Models\BillingDocument;
    $money = fn ($amount) => \App\Services\Billing\Money::format($amount, $document->currency);
    $type = $document->isQuotation() ? 'quotations' : 'invoices';
    $cancelled = $document->status === BillingDocument::CANCELLED;
@endphp
@section('title', __($document->typeLabel()).' '.$document->displayNumber())
@section('content')
<x-admin.page-header :title="__($document->typeLabel()).' '.$document->displayNumber()" :description="__($document->statusLabel())" icon="B" :eyebrow="__('Finance')"><a class="egh-button secondary" href="{{ route('admin.billing.index', $type) }}">{{ __('Back') }}</a></x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="egh-alert is-error" role="alert"><ul class="admin-error-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="egh-card admin-form-actions" style="display:flex;flex-wrap:wrap;gap:10px">
<a class="egh-button secondary" href="{{ route('admin.billing.pdf', $document) }}" target="_blank" rel="noopener">{{ __('Open or print PDF') }}</a>
<a class="egh-button secondary" href="{{ route('admin.billing.pdf', ['document' => $document, 'download' => 1]) }}">{{ __('Download PDF') }}</a>
@can('billing.manage')
@if($document->isDraft())<a class="egh-button secondary" href="{{ route('admin.billing.edit', $document) }}">{{ __('Edit') }}</a>@endif
@if($document->isDraft() && $document->isInvoice())<form method="POST" action="{{ route('admin.billing.issue', $document) }}" onsubmit="return confirm(@js(__('Issue this invoice? It cannot be edited afterwards.')))">@csrf<button class="egh-button">{{ __('Issue invoice') }}</button></form>@endif
@if($document->customer_email && ! $cancelled && ! ($document->isInvoice() && $document->isDraft()))<form method="POST" action="{{ route('admin.billing.email', $document) }}">@csrf<button class="egh-button">{{ $document->isDraft() ? __('Send by email') : __('Email again') }}</button></form>@endif
@if($document->isQuotation() && $document->isDraft())<form method="POST" action="{{ route('admin.billing.send', $document) }}">@csrf<button class="egh-button secondary">{{ __('Mark as sent') }}</button></form>@endif
@if($document->isQuotation() && $document->status === BillingDocument::SENT && ! $document->isPastValidity())<form method="POST" action="{{ route('admin.billing.accept', $document) }}">@csrf<button class="egh-button secondary">{{ __('Customer accepted') }}</button></form>@endif
@if($document->isQuotation() && in_array($document->status, [BillingDocument::SENT, BillingDocument::ACCEPTED], true) && ! $document->isPastValidity())<form method="POST" action="{{ route('admin.billing.convert', $document) }}">@csrf<button class="egh-button">{{ __('Make invoice') }}</button></form>@endif
@endcan
</div>
<div class="egh-card"><dl class="stu-show">
<dt>{{ __('Customer') }}</dt><dd>{{ implode(' — ', array_filter([$document->customer_name, $document->customer_phone, $document->customer_email])) }}</dd>
@if($document->customer_address)<dt>{{ __('Address') }}</dt><dd>{{ $document->customer_address }}</dd>@endif
<dt>{{ __('For') }}</dt><dd>{{ \App\Services\Billing\BillingSource::label($document->source) }}</dd>
@if($document->issue_date)<dt>{{ __('Date') }}</dt><dd>{{ $document->issue_date->format('j M Y') }}</dd>@endif
@if($document->isQuotation() && $document->valid_until)<dt>{{ __('Valid until') }}</dt><dd>{{ $document->valid_until->format('j M Y') }}</dd>@endif
@if($document->isInvoice() && $document->due_date)<dt>{{ __('Due date') }}</dt><dd>{{ $document->due_date->format('j M Y') }}</dd>@endif
<dt>{{ __('Prepared by') }}</dt><dd>{{ $document->createdBy?->name ?? '—' }}</dd>
@if($document->quotation)<dt>{{ __('Quotation') }}</dt><dd><a class="stu-link" href="{{ route('admin.billing.show', $document->quotation) }}">{{ $document->quotation->displayNumber() }}</a></dd>@endif
@foreach($document->invoices as $invoice)<dt>{{ __('Invoice') }}</dt><dd><a class="stu-link" href="{{ route('admin.billing.show', $invoice) }}">{{ $invoice->displayNumber() }}</a> ({{ __($invoice->statusLabel()) }})</dd>@endforeach
@if($document->replaces)<dt>{{ __('Replaces') }}</dt><dd><a class="stu-link" href="{{ route('admin.billing.show', $document->replaces) }}">{{ $document->replaces->displayNumber() }}</a></dd>@endif
@foreach($document->replacements as $replacement)<dt>{{ __('Replaced by') }}</dt><dd><a class="stu-link" href="{{ route('admin.billing.show', $replacement) }}">{{ $replacement->displayNumber() }}</a> ({{ __($replacement->statusLabel()) }})</dd>@endforeach
@if($cancelled)<dt>{{ __('Reason for cancelling') }}</dt><dd>{{ $document->cancel_reason }}</dd>@endif
</dl></div>
<div class="egh-card admin-table-card"><table class="stu-table"><thead><tr><th>{{ __('Description') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Unit price') }}</th><th>{{ __('Amount') }}</th></tr></thead><tbody>
@foreach($document->lines as $line)<tr><td>{{ $line->description }}</td><td>{{ $line->quantity }}</td><td>{{ $money($line->unit_price) }}</td><td>{{ $money($line->line_total) }}</td></tr>@endforeach
</tbody><tfoot>
<tr><td colspan="3">{{ __('Subtotal') }}</td><td>{{ $money($document->subtotal) }}</td></tr>
@if((float) $document->discount > 0)<tr><td colspan="3">{{ __('Discount') }}</td><td>- {{ $money($document->discount) }}</td></tr>@endif
@if((float) $document->service_charge > 0)<tr><td colspan="3">{{ __('Service charge') }}</td><td>{{ $money($document->service_charge) }}</td></tr>@endif
@if((float) $document->vat_rate > 0)<tr><td colspan="3">{{ __('VAT') }} ({{ $document->vat_rate }}%)</td><td>{{ $money($document->vat_amount) }}</td></tr>@endif
<tr><td colspan="3"><strong>{{ __('Total') }}</strong></td><td><strong>{{ $money($document->total) }}</strong></td></tr>
</tfoot></table></div>
@if($document->isInvoice() && ! $document->isDraft())@php $balance = $document->balance(); @endphp
<div class="egh-card admin-table-card"><h2>{{ __('Payments') }}</h2>
<p>{{ __('Total') }}: <strong>{{ $money($balance->total) }}</strong> · {{ __('Paid') }}: <strong>{{ $money($balance->paid) }}</strong> · {{ __('Refunded') }}: <strong>{{ $money($balance->refunded) }}</strong> · {{ __('Due') }}: <strong>{{ $money($balance->due) }}</strong>@if($document->isIssuedInvoice()) — {{ __($balance->label()) }}@if($balance->due->isPositive() && $document->daysLate() > 0), {{ __(':days days late', ['days' => $document->daysLate()]) }}@endif @endif</p>
@if($balance->overpaid->isPositive())<p>{{ __('The customer has paid :amount more than this invoice. Refund it if it is not needed.', ['amount' => $money($balance->overpaid)]) }}</p>@endif
@if($document->invoicePayments->isNotEmpty())<table class="stu-table"><thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Paid on') }}</th><th>{{ __('Status') }}</th><th>{{ __('Money receipt') }}</th></tr></thead><tbody>
@foreach($document->invoicePayments as $payment)<tr><td>@can('payments.view')<a class="stu-link" href="{{ route('admin.payments.show', $payment) }}">{{ $payment->reference }}</a>@else{{ $payment->reference }}@endcan</td><td>{{ $money($payment->amount) }}</td><td>{{ $payment->paid_on->format('Y-m-d') }}</td><td>{{ __($payment->statusLabel()) }}</td><td>{{ $payment->moneyReceipt?->number ?? '—' }}</td></tr>@endforeach
</tbody></table>@endif
@can('payments.record')@if($balance->due->isPositive())<p><a class="egh-button" href="{{ route('admin.payments.create', ['payable_type' => 'invoice', 'payable_id' => $document->id]) }}">{{ __('Record a payment') }}</a></p>@endif @endcan
@if($payUrl)<p><label>{{ __('Payment link for the customer (works for :days days)', ['days' => config('payments.link_days')]) }}<input readonly value="{{ $payUrl }}" onfocus="this.select()" style="width:100%"></label></p>@endif
@can('billing.manage')@if($payUrl || $document->online_part_amount)<details class="admin-more" @if($errors->has('online_part_amount')) open @endif><summary><strong>{{ __('Allow part payment online') }}</strong></summary>
<form method="POST" action="{{ route('admin.billing.part-payment', $document) }}">@csrf @method('PATCH')<div class="stu-form-grid" style="margin-top:14px"><label>{{ __('Amount the customer may pay first') }}<input type="number" step="0.01" min="10" max="{{ $document->total }}" name="online_part_amount" value="{{ old('online_part_amount', $document->online_part_amount) }}" placeholder="{{ __('Full amount only') }}"></label></div><div class="admin-form-actions"><button class="egh-button secondary">{{ __('Save') }}</button></div></form></details>@endif @endcan
</div>
@endif
@can('billing.cancel')@if(! $cancelled)
<details class="egh-card admin-more" @if($errors->has('cancel_reason')) open @endif><summary><strong>{{ $document->isDraft() ? __('Cancel this draft') : __('Cancel or correct') }}</strong></summary>
<form method="POST" action="{{ route('admin.billing.cancel', $document) }}">@csrf
<div class="stu-form-grid" style="margin-top:14px"><label class="stu-full">{{ __('Reason') }}<textarea name="cancel_reason" maxlength="500" required>{{ old('cancel_reason') }}</textarea></label></div>
<div class="admin-form-actions">@if(! $document->isDraft())<button class="egh-button" name="reissue" value="1">{{ __('Cancel and reissue corrected copy') }}</button> @endif<button class="egh-button danger">{{ __('Cancel only') }}</button></div>
</form></details>
@endif @endcan
@include('admin.messages.partials.consent', ['record' => $document, 'type' => 'billing'])
@endsection
