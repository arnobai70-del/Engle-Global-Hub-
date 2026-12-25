@extends('layouts.site')
@php $money = fn ($amount) => \App\Services\Billing\Money::format($amount, $document->currency); @endphp
@section('title', __($document->typeLabel()).' '.$document->number)
@section('robots', 'noindex,nofollow')
@section('body_class', 'public-page-body egho-page-body')
@section('content')
<x-site.portal active="billing" kind="tourist">
<main class="egho-page"><div class="egho-shell">
@if(session('status'))<p class="egho-sample-note" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<p class="egho-sample-note" role="alert">{{ $errors->first() }}</p>@endif
<section class="egho-contact-card">
<p><a class="v2-link" href="{{ route('billing.index') }}">{{ __('My bills') }}</a></p>
<h1>{{ __($document->typeLabel()) }} {{ $document->number }}</h1>
<p><strong>{{ __('Status') }}:</strong> {{ __($document->statusLabel()) }}
@if($document->isQuotation() && $document->valid_until)<br><strong>{{ __('Valid until') }}:</strong> {{ $document->valid_until->format('j M Y') }}@endif
@if($document->isInvoice() && $document->due_date)<br><strong>{{ __('Due date') }}:</strong> {{ $document->due_date->format('j M Y') }}@endif</p>
<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse"><tbody>
@foreach($document->lines as $line)<tr style="border-bottom:1px solid #e1e7f0"><td style="padding:8px 8px 8px 0">{{ $line->description }}</td><td style="padding:8px 0;text-align:right;white-space:nowrap">{{ $money($line->line_total) }}</td></tr>@endforeach
@if((float) $document->discount > 0)<tr><td style="padding:6px 0">{{ __('Discount') }}</td><td style="text-align:right">- {{ $money($document->discount) }}</td></tr>@endif
@if((float) $document->service_charge > 0)<tr><td style="padding:6px 0">{{ __('Service charge') }}</td><td style="text-align:right">{{ $money($document->service_charge) }}</td></tr>@endif
@if((float) $document->vat_rate > 0)<tr><td style="padding:6px 0">{{ __('VAT') }}</td><td style="text-align:right">{{ $money($document->vat_amount) }}</td></tr>@endif
<tr><td style="padding:8px 0"><strong>{{ __('Total') }}</strong></td><td style="text-align:right;white-space:nowrap"><strong>{{ $money($document->total) }}</strong></td></tr>
@if($document->isIssuedInvoice())@php $balance = $document->balance(); @endphp
<tr><td style="padding:6px 0">{{ __('Paid') }}</td><td style="text-align:right;white-space:nowrap">{{ $money($balance->paid) }}</td></tr>
@if($balance->refunded->isPositive())<tr><td style="padding:6px 0">{{ __('Refunded') }}</td><td style="text-align:right;white-space:nowrap">{{ $money($balance->refunded) }}</td></tr>@endif
<tr><td style="padding:8px 0"><strong>{{ __('Due') }}</strong></td><td style="text-align:right;white-space:nowrap"><strong>{{ $money($balance->due) }}</strong></td></tr>@endif
</tbody></table></div>
@if($payUrl)<p><a class="egho-btn egho-btn-primary" href="{{ $payUrl }}">{{ __('Pay online') }}</a></p>@endif
<p><a class="v2-link" href="{{ route('billing.pdf', ['document' => $document->id, 'download' => 1]) }}">{{ __('Download PDF') }}</a></p>
@if($document->isQuotation() && $document->status === \App\Models\BillingDocument::SENT && ! $document->isPastValidity())
<form method="POST" action="{{ route('billing.accept', $document->id) }}">@csrf<button class="egho-btn egho-btn-primary">{{ __('Accept this quotation') }}</button></form>
<p><small>{{ __('Accepting is not a payment. Our staff will confirm the next step.') }}</small></p>
@endif
</section>
@if($document->isInvoice() && $document->invoicePayments->isNotEmpty())
<section class="egho-contact-card"><h2>{{ __('Payments received') }}</h2>
@foreach($document->invoicePayments as $payment)<p><strong>{{ $money($payment->amount) }}</strong> — {{ $payment->paid_on->format('j M Y') }}@if($payment->moneyReceipt) — <a class="v2-link" href="{{ route('billing.receipt', ['document' => $document->id, 'payment' => $payment->id, 'download' => 1]) }}">{{ __('Money receipt') }} {{ $payment->moneyReceipt->number }}</a>@endif</p>@endforeach
</section>
@endif
</div></main>
</x-site.portal>
@endsection
