@extends('layouts.admin')
@section('title', __('Record Payment'))
@section('content')
<x-admin.page-header :title="__('Record Payment')" :description="__('Record money already received offline. A second staff member must verify it.')" icon="P" :eyebrow="__('Finance')" />
<x-admin.form :action="route('admin.payments.store')">
    <p>{{ __('For:') }} <strong>{{ (new \App\Models\PaymentRecord)->setRelation('payable', $payable)->payableLabel() }}</strong></p>
    <input type="hidden" name="payable_type" value="{{ $payableType }}"><input type="hidden" name="payable_id" value="{{ $payable->getKey() }}">
    <div class="stu-form-grid">
        <x-admin.form.field name="amount" type="number" label="Amount" :value="$open" step="0.01" min="0.01" :max="$open ?: null" required />
        <x-admin.form.field name="method" label="Method" :options="\App\Models\PaymentRecord::METHODS" required />
        <x-admin.form.field name="purpose" label="Purpose" :value="$payable instanceof \App\Models\BillingDocument ? 'Invoice '.$payable->number : ''" auto="For example: Consultancy service fee" maxlength="200" required />
        <x-admin.form.field name="payer_reference" label="Transaction / receipt number" maxlength="100" />
        <label class="stu-full"><span class="admin-label">{{ __('Receipt (PDF, JPG or PNG; max 5 MB)') }}</span><input type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png"></label>
    </div>
    <x-admin.form.group title="More options" hint="The date and currency are already filled in" :fields="['paid_on', 'currency']">
        <x-admin.form.field name="paid_on" type="date" label="Payment date" :value="\App\Services\Billing\OfficeDate::today()" :max="\App\Services\Billing\OfficeDate::today()" required />
        <x-admin.form.field name="currency" label="Currency" value="BDT" :options="collect($currencies)->mapWithKeys(fn ($code) => [$code => $code])->all()" required />
    </x-admin.form.group>
    <x-admin.form.actions save="Record payment" />
</x-admin.form>
@endsection
