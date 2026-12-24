@extends('layouts.admin')
@php
    $isQuotation = $document->isQuotation();
    $title = $document->exists ? __('Edit draft') : ($isQuotation ? __('New quotation') : __('New invoice'));
    $rows = old('items.lines', $lines);
    $dateField = $isQuotation ? 'valid_until' : 'due_date';
    $moreFields = ['service', $dateField, 'customer_address', 'discount', 'service_charge', 'vat_rate', 'locale', 'currency', 'terms'];
@endphp
@section('title', $title)
@section('content')
<x-admin.page-header :title="$title" :description="\App\Services\Billing\BillingSource::label($source)" icon="B" :eyebrow="__('Finance')"><a class="egh-button secondary" href="{{ $document->exists ? route('admin.billing.show', $document) : route('admin.billing.index', $type) }}">{{ __('Back') }}</a></x-admin.page-header>
@if($errors->any())<div class="egh-alert is-error" role="alert"><ul class="admin-error-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $document->exists ? route('admin.billing.update', $document) : route('admin.billing.store', $type) }}" class="egh-card">@csrf @if($document->exists) @method('PATCH') @elseif($source)<input type="hidden" name="source_type" value="{{ \App\Services\Billing\BillingSource::key($source) }}"><input type="hidden" name="source_id" value="{{ $source->getKey() }}">@endif
<div class="stu-form-grid">
<label>{{ __('Customer name') }}<input name="customer_name" maxlength="150" value="{{ old('customer_name', $document->customer_name) }}" required></label>
<label>{{ __('Phone') }}<input name="customer_phone" maxlength="40" value="{{ old('customer_phone', $document->customer_phone) }}"></label>
<label>{{ __('Email') }}<input type="email" name="customer_email" maxlength="254" value="{{ old('customer_email', $document->customer_email) }}"></label>
</div>
<fieldset data-admin-section style="border:0;padding:0;margin:20px 0 0"><legend><strong>{{ __('Items') }}</strong></legend>
@foreach($rows as $index => $row)
@if(! $loop->first)<hr>@endif
<div class="stu-form-grid" data-item-row data-row-index="{{ $loop->index }}">
<label class="stu-full">{{ __('Description') }}<input name="items[lines][{{ $loop->index }}][description]" maxlength="300" value="{{ $row['description'] ?? '' }}"></label>
<label>{{ __('Quantity') }}<input type="number" step="0.01" min="0.01" name="items[lines][{{ $loop->index }}][quantity]" value="{{ $row['quantity'] ?? '1' }}" placeholder="1"></label>
<label>{{ __('Unit price') }}<input type="number" step="0.01" min="0" name="items[lines][{{ $loop->index }}][unit_price]" value="{{ $row['unit_price'] ?? '' }}"></label>
</div>
@endforeach
<p><button type="button" class="egh-button secondary" data-add-row data-max-rows="{{ \App\Http\Requests\Admin\SaveBillingDocumentRequest::MAX_LINES }}" hidden>{{ __('Add item') }}</button> <small>{{ __('Leave an item empty to remove it.') }}</small></p>
</fieldset>
<details class="admin-more" @if($errors->hasAny($moreFields)) open @endif><summary><strong>{{ __('More options') }}</strong></summary>
<div class="stu-form-grid" style="margin-top:14px">
<label>{{ $isQuotation ? __('Valid until') : __('Due date') }}<input type="date" name="{{ $dateField }}" value="{{ old($dateField, $document->{$dateField}?->format('Y-m-d')) }}"></label>
<label>{{ __('Service') }}<select name="service"><option value="">—</option>@foreach($services as $service)<option value="{{ $service->value }}" @selected(old('service', $document->service?->value) === $service->value)>{{ __($service->label()) }}</option>@endforeach</select></label>
<label>{{ __('Discount') }}<input type="number" step="0.01" min="0" name="discount" value="{{ old('discount', (float) $document->discount > 0 ? $document->discount : '') }}" placeholder="0"></label>
<label>{{ __('Service charge') }}<input type="number" step="0.01" min="0" name="service_charge" value="{{ old('service_charge', (float) $document->service_charge > 0 ? $document->service_charge : '') }}" placeholder="0"></label>
<label>{{ __('VAT %') }}<input type="number" step="0.01" min="0" max="100" name="vat_rate" value="{{ old('vat_rate', (float) $document->vat_rate > 0 ? $document->vat_rate : '') }}" placeholder="{{ __('Off') }}"></label>
<label>{{ __('PDF language') }}<select name="locale"><option value="en" @selected(old('locale', $document->locale) === 'en')>English</option><option value="bn" @selected(old('locale', $document->locale) === 'bn')>বাংলা</option></select></label>
<label>{{ __('Currency') }}<select name="currency">@foreach($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $document->currency) === $code)>{{ $code }}</option>@endforeach</select></label>
<label class="stu-full">{{ __('Customer address') }}<input name="customer_address" maxlength="300" value="{{ old('customer_address', $document->customer_address) }}"></label>
<label class="stu-full">{{ __('Terms') }}<textarea name="terms" maxlength="3000">{{ old('terms', $document->terms) }}</textarea></label>
</div></details>
<div class="admin-form-actions"><button class="egh-button">{{ __('Save draft') }}</button></div>
</form>
@endsection
