@extends('layouts.admin')
@section('title', $offer->exists ? __('Edit Offer') : __('Add Offer'))
@section('content')
<x-admin.page-header :title="$offer->exists ? __('Edit Offer') : __('Add Offer')" :description="__('State real prices and conditions only. Do not promise visa approval.')" icon="O" :eyebrow="__('Website')"><a class="egh-button secondary" href="{{ route('admin.offers.index') }}">{{ __('Back') }}</a></x-admin.page-header>
<x-admin.form :action="$offer->exists ? route('admin.offers.update', $offer) : route('admin.offers.store')" :method="$offer->exists ? 'PATCH' : 'POST'">
<div class="stu-form-grid">
<x-admin.form.field name="title" label="Title" :value="$offer->title" maxlength="150" required full />
<x-admin.form.field name="summary" label="Summary" hint="Needed before publishing" :value="$offer->summary" rows="3" maxlength="300" full />
<x-admin.form.field name="service" label="Related service" :value="$offer->service?->value" :options="collect($services)->mapWithKeys(fn ($service) => [$service->value => __($service->label())])" empty="Any service" />
<x-admin.form.field name="valid_until" type="date" label="Valid until" hint="Empty means no end date" :value="$offer->valid_until?->format('Y-m-d')" />
</div>
<x-admin.form.group title="More options" :fields="['valid_from', 'terms', 'slug', 'sort_order']">
<x-admin.form.field name="valid_from" type="date" label="Valid from" hint="Empty means from now" :value="$offer->valid_from?->format('Y-m-d')" />
<x-admin.form.field name="sort_order" type="number" min="0" label="Display order" :value="$offer->sort_order" required />
<x-admin.form.field name="terms" label="Terms and conditions" :value="$offer->terms" rows="4" maxlength="5000" full />
<x-admin.form.field name="slug" label="Web address" :value="$offer->slug" maxlength="160" auto="made from the title" />
</x-admin.form.group>
<x-admin.form.actions :published="(bool) $offer->is_published" />
</x-admin.form>
@if($offer->exists)<form method="POST" action="{{ route('admin.offers.destroy', $offer) }}" class="admin-danger-zone" onsubmit="return confirm(@js(__('Delete this offer?')))">@csrf @method('DELETE')<button class="egh-button danger">{{ __('Delete Offer') }}</button></form>@endif
@endsection
