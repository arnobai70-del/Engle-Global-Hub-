@extends('layouts.site')
@php use App\Models\OnlinePayment; @endphp
@section('title', __('Payment result'))
@section('robots', 'noindex,nofollow')
@section('body_class', 'public-page-body egho-page-body')
@section('content')
<main class="egho-page"><div class="egho-shell" style="max-width:640px">
<section class="egho-contact-card" role="status">
@if($payment->isSandbox())<p><strong>{{ __('test mode, no real money') }}</strong></p>@endif
@if($payment->status === OnlinePayment::PAID)
<h1>{{ __('Payment received') }}</h1><p>{{ __('Thank you. We received :amount for invoice :number.', ['amount' => \App\Services\Billing\Money::format($payment->amount, $payment->currency), 'number' => $payment->invoice->number]) }}@if($payment->paymentRecord?->moneyReceipt)<br>{{ __('Money receipt') }}: <strong>{{ $payment->paymentRecord->moneyReceipt->number }}</strong>@endif</p>
@elseif($payment->status === OnlinePayment::REVIEW)
<h1>{{ __('We are checking your payment') }}</h1><p>{{ __('Our team must look at this payment. Please do not pay again. We will contact you.') }}</p>
@elseif($payment->isOpen())
<h1>{{ __('We are checking your payment') }}</h1><p>{{ __('The payment company has not confirmed it yet. Please do not pay again. This page checks again by itself.') }}</p><script>setTimeout(function () { window.location.reload(); }, 20000);</script>
@elseif($payment->status === OnlinePayment::CANCELLED)
<h1>{{ __('Payment cancelled') }}</h1><p>{{ __('You stopped the payment. No money was taken.') }}</p>
@else
<h1>{{ __('Payment not completed') }}</h1><p>{{ __('The payment did not go through. If money left your account, call us before you pay again.') }}</p>
@endif
<p><small>{{ __('Reference') }}: {{ $payment->reference }}</small></p>
@if($payUrl && in_array($payment->status, [OnlinePayment::CANCELLED, OnlinePayment::FAILED, OnlinePayment::EXPIRED], true))<p><a class="egho-btn egho-btn-primary" href="{{ $payUrl }}">{{ __('Try again') }}</a></p>@endif
@auth<p><a href="{{ route('billing.index') }}">{{ __('My bills') }}</a></p>@endauth
</section></div></main>
@endsection
