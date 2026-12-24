@extends('layouts.site')
@php $money = fn ($amount) => \App\Services\Billing\Money::format($amount, $document->currency); @endphp
@section('title', __('Pay invoice').' '.$document->number)
@section('robots', 'noindex,nofollow')
@section('body_class', 'public-page-body egho-page-body')
@section('content')
<main class="egho-page"><div class="egho-shell" style="max-width:640px">
<section class="egho-contact-card">
<h1>{{ __('Pay invoice') }} {{ $document->number }}</h1>
@if($errors->any())<p class="egho-sample-note" role="alert">{{ $errors->first() }}</p>@endif
<p><strong>{{ __('Customer') }}:</strong> {{ $document->customer_name }}<br><strong>{{ __('Total') }}:</strong> {{ $money($balance->total) }}<br><strong>{{ __('Due') }}:</strong> {{ $money($balance->due) }}</p>
@if($document->status === \App\Models\BillingDocument::CANCELLED)<p>{{ __('This invoice was cancelled. Nothing has to be paid.') }}</p>
@elseif($balance->isSettled())<p>{{ __('This invoice is fully paid. Thank you.') }}</p>
@elseif($gateways === [])<p>{{ __('Online payment is not available for this invoice now. Please call us or pay at our office.') }}</p>
@else
<form method="POST" action="{{ $startUrl }}">@csrf
<fieldset style="border:0;padding:0;margin:0 0 18px"><legend><strong>{{ __('How much do you want to pay?') }}</strong></legend>
@foreach($choices as $key => $amount)<label style="display:block;padding:10px 0"><input type="radio" name="amount" value="{{ $key }}" @checked(old('amount', 'full') === $key)> {{ $key === 'full' ? __('Full due amount') : __('Part payment') }} — <strong>{{ $money($amount) }}</strong></label>@endforeach
</fieldset>
<fieldset style="border:0;padding:0;margin:0 0 18px"><legend><strong>{{ __('How do you want to pay?') }}</strong></legend>
@foreach($gateways as $key => $gateway)<label style="display:block;padding:10px 0"><input type="radio" name="gateway" value="{{ $key }}" required @checked(old('gateway', array_key_first($gateways)) === $key)> {{ $gateway->label() }}@if($gateway->mode() !== 'live') <strong>({{ __('test mode, no real money') }})</strong>@endif</label>@endforeach
</fieldset>
<button class="egho-btn egho-btn-primary">{{ __('Continue to payment') }}</button>
<p><small>{{ __('You pay on the secure page of the payment company. We never see your card number or PIN.') }}</small></p>
</form>
@endif
</section></div></main>
@endsection
