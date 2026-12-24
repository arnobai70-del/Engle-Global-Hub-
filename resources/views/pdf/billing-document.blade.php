<!DOCTYPE html>
<html lang="{{ $document->locale }}"><head><meta charset="utf-8"><title>{{ $document->displayNumber() }}</title>@include('pdf.style')</head><body>
@php
    $money = fn ($amount) => \App\Services\Billing\Money::format($amount, $document->currency);
    $facts = array_filter([
        __('Date') => $document->issue_date?->format('d/m/Y') ?? '—',
        __('Valid until') => $document->isQuotation() ? $document->valid_until?->format('d/m/Y') : null,
        __('Due date') => $document->isInvoice() ? $document->due_date?->format('d/m/Y') : null,
    ]);
@endphp
@include('pdf.head', ['title' => __($document->typeLabel()), 'number' => $document->number ?? __('Draft'), 'facts' => $facts])
<div class="box"><h3>{{ __('For') }}</h3><b>{{ $document->customer_name }}</b>@if($document->customer_address)<br>{{ $document->customer_address }}@endif @if($document->customer_phone)<br>{{ $document->customer_phone }}@endif @if($document->customer_email)<br>{{ $document->customer_email }}@endif @if($document->service)<br>{{ __('Service') }}: {{ __($document->service->label()) }}@endif</div>
<br>
<table class="lines"><thead><tr><th width="6%">#</th><th width="50%">{{ __('Description') }}</th><th width="10%" class="right">{{ __('Quantity') }}</th><th width="17%" class="right">{{ __('Unit price') }}</th><th width="17%" class="right">{{ __('Amount') }}</th></tr></thead><tbody>
@foreach($document->lines as $line)<tr><td>{{ $loop->iteration }}</td><td>{{ $line->description }}</td><td class="right">{{ str_replace('.00', '', $line->quantity) }}</td><td class="right">{{ $money($line->unit_price) }}</td><td class="right">{{ $money($line->line_total) }}</td></tr>@endforeach
</tbody></table>
<br>
<table><tr><td width="52%" style="vertical-align:top">@if($document->terms)<h3>{{ __('Terms') }}</h3><div class="small">{!! nl2br(e($document->terms)) !!}</div>@endif</td><td width="48%">
<table class="totals">
<tr><td>{{ __('Subtotal') }}</td><td class="right">{{ $money($document->subtotal) }}</td></tr>
@if((float) $document->discount > 0)<tr><td>{{ __('Discount') }}</td><td class="right">- {{ $money($document->discount) }}</td></tr>@endif
@if((float) $document->service_charge > 0)<tr><td>{{ __('Service charge') }}</td><td class="right">{{ $money($document->service_charge) }}</td></tr>@endif
@if((float) $document->vat_rate > 0)<tr><td>{{ __('VAT') }} ({{ str_replace('.00', '', $document->vat_rate) }}%)</td><td class="right">{{ $money($document->vat_amount) }}</td></tr>@endif
<tr class="grand"><td>{{ __('Total') }}</td><td class="right">{{ $money($document->total) }}</td></tr>
</table></td></tr></table>
@if($document->isQuotation())<br><div class="small">{{ __('This is a price offer. Nothing is booked until our staff confirm it.') }}</div>@endif
</body></html>
