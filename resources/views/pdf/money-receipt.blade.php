<!DOCTYPE html>
<html lang="{{ $receipt->locale }}"><head><meta charset="utf-8"><title>{{ $receipt->number }}</title>@include('pdf.style')</head><body>
@include('pdf.head', ['title' => __('Money receipt'), 'number' => $receipt->number, 'facts' => [__('Date') => $receipt->issued_on->format('d/m/Y')]])
<table class="lines"><tbody>
<tr><td width="35%"><b>{{ __('Received from') }}</b></td><td>{{ $receipt->customer_name }}</td></tr>
<tr><td><b>{{ __('Amount received') }}</b></td><td><b>{{ \App\Services\Billing\Money::format($receipt->amount, $receipt->currency) }}</b></td></tr>
<tr><td><b>{{ __('For') }}</b></td><td>{{ $receipt->payment->purpose }}</td></tr>
@if($receipt->invoice_number)<tr><td><b>{{ __('Invoice') }}</b></td><td>{{ $receipt->invoice_number }}</td></tr>@endif
<tr><td><b>{{ __('Payment method') }}</b></td><td>{{ __($receipt->payment->methodLabel()) }}</td></tr>
@if($receipt->payment->payer_reference)<tr><td><b>{{ __('Transaction reference') }}</b></td><td>{{ $receipt->payment->payer_reference }}</td></tr>@endif
<tr><td><b>{{ __('Paid on') }}</b></td><td>{{ $receipt->payment->paid_on->format('d/m/Y') }}</td></tr>
<tr><td><b>{{ __('Payment record') }}</b></td><td>{{ $receipt->payment->reference }}</td></tr>
</tbody></table>
<br><br><br>
<table><tr><td width="60%" class="small">{{ __('This receipt was made after our accounts team checked the payment.') }}</td><td width="40%" style="border-top:0.2mm solid #51607a;text-align:center">{{ __('Authorised signature') }}</td></tr></table>
</body></html>
