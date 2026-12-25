{{-- SMS and WhatsApp consent of the customer behind $record. $type: billing, service-enquiry, flight-enquiry, application. --}}
@php
    $consentRecipient = \App\Services\Messaging\MessageRecipient::of($record);
    $consentContact = \App\Models\MessageContact::findByPhone($consentRecipient?->phone);
    $consentMissing = $consentContact?->opted_out_at === null && $consentContact?->consented_at === null;
@endphp
@if(\App\Services\PhoneNumber::e164($consentRecipient?->phone))
<div class="egh-card">
<p style="margin:0"><strong>{{ __('SMS and WhatsApp updates') }}:</strong> {{ $consentMissing ? __('no consent yet, so nothing is sent') : ($consentContact->opted_out_at ? __('stopped by the customer') : __('customer agreed')) }}</p>
@if($consentMissing && auth()->user()->can(\App\Http\Controllers\Admin\CustomerMessageController::CONSENT_RECORDS[$type][1]))
<form method="POST" action="{{ route('admin.messages.consent', [$type, $record->getKey()]) }}" style="margin-top:10px">@csrf<label><input type="checkbox" name="agreed" value="1" required> {{ __('I asked the customer and they agreed to updates by SMS and WhatsApp.') }}</label> <button class="egh-button secondary">{{ __('Record consent') }}</button></form>
@endif
</div>
@endif
