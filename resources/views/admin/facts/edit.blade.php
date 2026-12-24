@extends('layouts.admin')
@section('title', __('Business facts'))
@section('content')
<x-admin.page-header :title="__('Business facts & numbers')" :description="__('The facts and numbers the website shows. Fill in only values you can prove. An empty field is simply not shown on the website. Each section saves by itself.')" icon="F" :eyebrow="__('Website')" />
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@foreach($sections as $section => $fields)
    @php $part = \Illuminate\Support\Str::slug($section); @endphp
    <details class="egh-card admin-group" id="{{ $part }}" @if(old('_form') === $part || (old('_form') === null && $loop->first)) open @endif><summary><strong>{{ __($section) }}</strong><i>{{ collect($fields)->keys()->filter(fn ($key) => filled($values[$key] ?? null))->count() }}/{{ count($fields) }}</i></summary><div class="admin-group-body">
    <x-admin.form :action="route('admin.facts.update')" method="PATCH" :part="$part" class="is-plain">
        <div class="stu-form-grid">
            @foreach($fields as $key => [$label, $help, $max])
                <x-admin.form.field :name="$key" :label="$label" :hint="$help ?: null" :value="$values[$key] ?? null" :maxlength="$max" :rows="$max > 300 ? 3 : null" :full="$max > 100" />
            @endforeach
        </div>
        <x-admin.form.actions save="Save this section" />
    </x-admin.form></div></details>
@endforeach
<details class="egh-card admin-group" id="fees" @if(old('_form') === 'fees') open @endif><summary><strong>{{ __('Service fees ("from BDT …" on each service page)') }}</strong><i>{{ collect($feeFields)->keys()->filter(fn ($key) => filled($values[$key] ?? null))->count() }}/{{ count($feeFields) }}</i></summary><div class="admin-group-body">
    <p class="stu-muted">{{ __('Enter the lowest fee you actually charge, as a number or range, for example 3,500. Leave empty to show "Free quote" instead.') }}</p>
    <x-admin.form :action="route('admin.facts.update')" method="PATCH" part="fees" class="is-plain">
        <div class="stu-form-grid">
            @foreach($feeFields as $key => $label)<x-admin.form.field :name="$key" :label="$label" :value="$values[$key] ?? null" maxlength="30" />@endforeach
        </div>
        <x-admin.form.actions save="Save this section" />
    </x-admin.form></div></details>
@endsection
