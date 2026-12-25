@extends('layouts.admin')
@section('title', $item->exists ? __('Edit headline') : __('Add headline'))
@section('content')
@php $time = fn (string $field) => $item->{$field}?->setTimezone(\App\Services\NewsTicker::TIMEZONE)->format('Y-m-d\TH:i'); @endphp
<x-admin.page-header :title="$item->exists ? __('Edit headline') : __('Add headline')" :description="__('One short headline for the homepage news ticker.')" icon="N" :eyebrow="__('News ticker')">
    <a class="egh-button secondary" href="{{ route('admin.news-ticker.index') }}">{{ __('All headlines') }}</a>
</x-admin.page-header>
<x-admin.form :action="$item->exists ? route('admin.news-ticker.update', $item) : route('admin.news-ticker.store')" :method="$item->exists ? 'PATCH' : 'POST'">
    <div class="stu-form-grid">
        <x-admin.form.field name="text" label="Headline" hint="Keep it short, up to 140 letters: it is read while it moves" :value="$item->title" maxlength="140" required full />
        <x-admin.form.field name="text_bn" label="Headline in Bengali" hint="English is shown when empty" :value="$item->subtitle" maxlength="140" bn full />
        <x-admin.form.field name="url" label="Link" hint="Links to other websites open in a new tab" :value="$item->url" maxlength="500" auto="/study-in-malaysia or https://…" full />
    </div>
    <x-admin.form.group title="More options" :fields="['badge', 'starts_at', 'ends_at']">
        <x-admin.form.field name="badge" label="Badge" :value="$item->cta_label" maxlength="20" auto="For example: New, Intake, Offer" full />
        <x-admin.form.field name="starts_at" type="datetime-local" label="Show from (Bangladesh time)" :value="$time('starts_at')" />
        <x-admin.form.field name="ends_at" type="datetime-local" label="Show until (Bangladesh time)" :value="$time('ends_at')" />
    </x-admin.form.group>
    <x-admin.form.actions :published="(bool) $item->is_active && $item->exists" />
</x-admin.form>
@endsection
