@extends('layouts.admin')
@php
    $title = $package->exists ? $package->title : __('Add package');
    $rows = array_values(old('items.days', $planRows)) ?: [[]];
    $departures = array_values(old('items.departures', array_map(fn (string $date): array => ['date' => $date], $package->departure_dates ?? []))) ?: [[]];
@endphp
@section('title', $title)
@section('content')
<x-admin.page-header :title="$title" :description="$package->is_published ? __('This package is on the website.') : __('A draft is not shown on the website.')" icon="T" :eyebrow="__('Tour packages')"><a class="egh-button secondary" href="{{ route('admin.tour-packages.index') }}">{{ __('Back') }}</a>@if($package->exists) <a class="egh-button secondary" href="{{ $package->is_published ? route('tour-packages.show', $package->slug) : route('admin.tour-packages.preview', $package) }}" target="_blank" rel="noopener">{{ $package->is_published ? __('View') : __('Preview') }}</a>@endif</x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
<x-admin.form :action="$package->exists ? route('admin.tour-packages.update', $package) : route('admin.tour-packages.store')" :method="$package->exists ? 'PATCH' : 'POST'">
<div class="stu-form-grid">
<x-admin.form.field name="title" label="Package title" :value="$package->title" maxlength="150" required />
<x-admin.form.field name="destination" label="Destination" :value="$package->destination" maxlength="120" list="package-destinations" required />
<datalist id="package-destinations">@foreach($destinations as $destination)<option value="{{ $destination }}"></option>@endforeach</datalist>
<x-admin.form.field name="days" type="number" min="1" max="60" label="Days" :value="$package->days" required />
<x-admin.form.field name="price_adult" type="number" step="0.01" min="1" label="Price per adult (BDT)" hint="Needed before publishing" :value="$package->price_adult" />
<x-admin.form.field name="summary" label="Short summary" hint="Needed before publishing" :value="$package->summary" rows="2" maxlength="500" full />
<x-admin.form.photo name="cover_image" label="Cover photo" :current="$package->coverUrl()" />
</div>
<x-admin.form.group title="Day-by-day plan" :fields="['plan']" :count="$package->exists ? count($planRows) : 0" :open="$planRows !== [] || old('items.days') !== null" :grid="false">
<div data-admin-section data-day-plan>
@foreach($rows as $row)
@if(! $loop->first)<hr>@endif
<div class="stu-form-grid" data-item-row data-row-index="{{ $loop->index }}">
<div class="stu-full egh-day-head"><strong>{{ __('Day') }} <span data-day-number>{{ $loop->iteration }}</span></strong>
<span data-day-buttons hidden><button type="button" class="egh-button secondary" data-day-up aria-label="{{ __('Move this day up') }}">↑</button> <button type="button" class="egh-button secondary" data-day-down aria-label="{{ __('Move this day down') }}">↓</button> <button type="button" class="egh-button secondary" data-day-remove>{{ __('Remove') }}</button></span></div>
<label class="stu-full">{{ __('Title') }}<input name="items[days][{{ $loop->index }}][title]" maxlength="150" value="{{ $row['title'] ?? '' }}"></label>
<label class="stu-full">{{ __('Short text') }}<textarea name="items[days][{{ $loop->index }}][description]" rows="2" maxlength="2000">{{ $row['description'] ?? '' }}</textarea></label>
<details class="stu-full"><summary>{{ __('Bengali text for this day') }}</summary>
<label>{{ __('Title in Bengali') }}<input name="items[days][{{ $loop->index }}][title_bn]" lang="bn" maxlength="150" value="{{ $row['title_bn'] ?? '' }}"></label>
<label>{{ __('Short text in Bengali') }}<textarea name="items[days][{{ $loop->index }}][description_bn]" lang="bn" rows="2" maxlength="2000">{{ $row['description_bn'] ?? '' }}</textarea></label></details>
</div>
@endforeach
<p><button type="button" class="egh-button secondary" data-add-row data-max-rows="{{ \App\Http\Requests\Admin\SaveTourPackageRequest::MAX_DAYS }}" hidden>{{ __('Add day') }}</button> <small>{{ __('Leave a day empty to remove it.') }}</small></p>
</div>
</x-admin.form.group>
<x-admin.form.group title="More options" :fields="['nights', 'price_child', 'seats', 'included', 'not_included', 'terms', 'departure_dates', 'sort_order']">
<x-admin.form.field name="nights" type="number" min="0" max="60" label="Nights" :value="$package->nights" auto="days minus 1" />
<x-admin.form.field name="price_child" type="number" step="0.01" min="0" label="Child price (BDT)" :value="$package->price_child" />
<x-admin.form.field name="seats" type="number" min="1" max="999" label="Seats (largest group)" :value="$package->seats" />
<x-admin.form.field name="sort_order" type="number" min="0" label="Display order" :value="$package->sort_order ?? 0" />
<x-admin.form.field name="included" label="Included (one per line)" :value="$package->included" rows="4" maxlength="5000" full />
<x-admin.form.field name="not_included" label="Not included (one per line)" :value="$package->not_included" rows="4" maxlength="5000" full />
<x-admin.form.field name="terms" label="Terms" :value="$package->terms" rows="3" maxlength="5000" full />
<fieldset class="stu-full" data-admin-section><legend><strong>{{ __('Departure dates') }}</strong></legend>
<div class="stu-form-grid">
@foreach($departures as $departure)
<div data-item-row data-row-index="{{ $loop->index }}"><input type="date" name="items[departures][{{ $loop->index }}][date]" value="{{ $departure['date'] ?? '' }}" aria-label="{{ __('Departure date') }}"></div>
@endforeach
</div>
<p><button type="button" class="egh-button secondary" data-add-row data-max-rows="{{ \App\Http\Requests\Admin\SaveTourPackageRequest::MAX_DEPARTURES }}" hidden>{{ __('Add date') }}</button> <small>{{ __('Leave all empty when customers may choose any date. Past dates are hidden by themselves.') }}</small></p>
</fieldset>
</x-admin.form.group>
<x-admin.form.group title="Bengali" hint="English is shown while these are empty" :fields="['title_bn', 'destination_bn', 'summary_bn', 'included_bn', 'not_included_bn', 'terms_bn']">
<x-admin.form.field name="title_bn" label="Title in Bengali" :value="$package->title_bn" maxlength="150" bn />
<x-admin.form.field name="destination_bn" label="Destination in Bengali" :value="$package->destination_bn" maxlength="120" bn />
<x-admin.form.field name="summary_bn" label="Summary in Bengali" :value="$package->summary_bn" rows="2" maxlength="500" bn full />
<x-admin.form.field name="included_bn" label="Included in Bengali (one per line)" :value="$package->included_bn" rows="3" maxlength="5000" bn full />
<x-admin.form.field name="not_included_bn" label="Not included in Bengali (one per line)" :value="$package->not_included_bn" rows="3" maxlength="5000" bn full />
<x-admin.form.field name="terms_bn" label="Terms in Bengali" :value="$package->terms_bn" rows="3" maxlength="5000" bn full />
</x-admin.form.group>
<x-admin.form.group title="Photos" :fields="['gallery_images', 'cover_image_alt']" :grid="false">
@if($images->isNotEmpty())<div class="egh-photo-grid">@foreach($images as $image)<label><img src="{{ $image->url() }}" alt="{{ $image->alt_text }}" width="140"><span><input type="checkbox" name="remove_images[]" value="{{ $image->id }}"> {{ __('Remove') }}</span></label>@endforeach</div>@endif
<div class="stu-form-grid">
<label class="stu-full">{{ __('Add photos (at most :count in all)', ['count' => \App\Models\TourPackage::MAX_IMAGES]) }}<input type="file" name="gallery_images[]" multiple accept="image/jpeg,image/png,image/webp"></label>
</div>
<div class="stu-form-grid"><x-admin.form.field name="cover_image_alt" label="Cover photo description" :value="$package->cover_image_alt" maxlength="200" auto="the package title" full /></div>
</x-admin.form.group>
<x-admin.form.group title="SEO" hint="Filled in from the title and summary while empty" :fields="['slug', 'meta_title', 'meta_description']">
<x-admin.form.field name="slug" label="Web address" :value="$package->slug" maxlength="160" auto="made from the title" />
<x-admin.form.field name="meta_title" label="Search title (at most 70 letters)" :value="$package->meta_title" maxlength="70" />
<x-admin.form.field name="meta_description" label="Search description (at most 170 letters)" :value="$package->meta_description" maxlength="170" full />
</x-admin.form.group>
<x-admin.form.actions name="publish" :published="(bool) $package->is_published" />
</x-admin.form>
@if($package->exists)
<div class="egh-card"><div class="admin-form-actions">
<form method="POST" action="{{ route('admin.tour-packages.duplicate', $package) }}">@csrf<button class="egh-button secondary">{{ __('Duplicate package') }}</button></form>
<form method="POST" action="{{ route('admin.tour-packages.destroy', $package) }}" onsubmit="return confirm(@js(__('Delete this package, its plan and its photos? Enquiries are kept.')))">@csrf @method('DELETE')<button class="egh-button danger">{{ __('Delete package') }}</button></form>
</div></div>
@endif
@endsection
@section('scripts')
<style>[data-day-plan]>hr{margin:18px 0}legend{margin-bottom:10px}[data-admin-section] .stu-form-grid>hr{display:none}.egh-pair{display:grid;grid-template-columns:1fr 1fr;gap:12px}.egh-day-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}.egh-photo-grid{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:12px}.egh-photo-grid img{display:block;border-radius:8px}</style>
<script>
// Day plan: move and remove rows. The rows are saved in the order they stand in.
document.addEventListener('DOMContentLoaded', function () {
    const plan = document.querySelector('[data-day-plan]');
    const rows = function () { return Array.from(plan.querySelectorAll('[data-item-row]')); };
    const refresh = function () {
        rows().forEach(function (row, index, all) {
            row.querySelector('[data-day-number]').textContent = String(index + 1);
            row.querySelector('[data-day-buttons]').hidden = false;
            row.querySelector('[data-day-up]').disabled = index === 0;
            row.querySelector('[data-day-down]').disabled = index === all.length - 1;
        });
    };
    const swap = function (first, second) {
        const marker = document.createComment('');
        first.replaceWith(marker);
        second.replaceWith(first);
        marker.replaceWith(second);
    };
    refresh();
    new MutationObserver(refresh).observe(plan, { childList: true });
    plan.addEventListener('click', function (event) {
        const button = event.target.closest('[data-day-up], [data-day-down], [data-day-remove]');
        if (!button) { return; }
        const row = button.closest('[data-item-row]');
        const all = rows();
        const index = all.indexOf(row);
        if (button.hasAttribute('data-day-remove')) {
            if (all.length === 1) {
                row.querySelectorAll('input, textarea').forEach(function (field) { field.value = ''; });
                return;
            }
            const line = row.previousElementSibling?.tagName === 'HR' ? row.previousElementSibling : row.nextElementSibling;
            if (line?.tagName === 'HR') { line.remove(); }
            row.remove();
            plan.querySelector('[data-add-row]').disabled = false;
            return;
        }
        const other = all[index + (button.hasAttribute('data-day-up') ? -1 : 1)];
        if (other) { swap(row, other); button.focus(); }
    });
});
</script>
@endsection
