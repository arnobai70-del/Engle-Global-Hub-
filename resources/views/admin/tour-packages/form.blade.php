@extends('layouts.admin')
@php
    $title = $package->exists ? $package->title : __('Add package');
    $rows = array_values(old('items.days', $planRows)) ?: [[]];
    $departures = array_values(old('items.departures', array_map(fn (string $date): array => ['date' => $date], $package->departure_dates ?? []))) ?: [[]];
    $moreOpen = collect($errors->keys())->contains(fn (string $key): bool => ! in_array(strtok($key, '.'), ['title', 'destination', 'days', 'nights', 'price_adult', 'cover_image', 'summary', 'plan'], true));
@endphp
@section('title', $title)
@section('content')
<x-admin.page-header :title="$title" :description="$package->is_published ? __('This package is on the website.') : __('A draft is not shown on the website.')" icon="T" :eyebrow="__('Tour packages')"><a class="egh-button secondary" href="{{ route('admin.tour-packages.index') }}">{{ __('Back') }}</a>@if($package->exists) <a class="egh-button secondary" href="{{ $package->is_published ? route('tour-packages.show', $package->slug) : route('admin.tour-packages.preview', $package) }}" target="_blank" rel="noopener">{{ $package->is_published ? __('View') : __('Preview') }}</a>@endif</x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="egh-alert is-error" role="alert"><ul class="admin-error-list">@foreach(array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" enctype="multipart/form-data" action="{{ $package->exists ? route('admin.tour-packages.update', $package) : route('admin.tour-packages.store') }}" class="egh-card">@csrf @if($package->exists) @method('PATCH') @endif
<div class="stu-form-grid">
<label>{{ __('Package title') }}<input name="title" maxlength="150" value="{{ old('title', $package->title) }}" required></label>
<label>{{ __('Destination') }}<input name="destination" maxlength="120" list="package-destinations" value="{{ old('destination', $package->destination) }}" required><datalist id="package-destinations">@foreach($destinations as $destination)<option value="{{ $destination }}"></option>@endforeach</datalist></label>
<div class="egh-pair"><label>{{ __('Days') }}<input type="number" name="days" min="1" max="60" value="{{ old('days', $package->days) }}" required></label><label>{{ __('Nights') }}<input type="number" name="nights" min="0" max="60" value="{{ old('nights', $package->nights) }}" placeholder="{{ __('days minus 1') }}"></label></div>
<label>{{ __('Price per adult (BDT)') }}<input type="number" step="0.01" min="1" name="price_adult" value="{{ old('price_adult', $package->price_adult) }}"></label>
<label>{{ __('Cover photo') }} <small>{{ __('JPG, PNG or WebP, at most 4 MB') }}</small><input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp">@if($package->coverUrl())<img src="{{ $package->coverUrl() }}" alt="" width="160" style="border-radius:8px;margin-top:8px">@endif</label>
<label class="stu-full">{{ __('Short summary') }}<textarea name="summary" rows="2" maxlength="500">{{ old('summary', $package->summary) }}</textarea></label>
</div>

<fieldset data-admin-section data-day-plan style="border:0;padding:0;margin:20px 0 0"><legend><strong>{{ __('Day-by-day plan') }}</strong></legend>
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
</fieldset>

<details class="admin-more" @if($moreOpen) open @endif><summary><strong>{{ __('More options') }}</strong></summary>
<div class="stu-form-grid" style="margin-top:14px">
<label>{{ __('Child price (BDT)') }}<input type="number" step="0.01" min="0" name="price_child" value="{{ old('price_child', $package->price_child) }}"></label>
<label>{{ __('Seats (largest group)') }}<input type="number" min="1" max="999" name="seats" value="{{ old('seats', $package->seats) }}"></label>
<label class="stu-full">{{ __('Included (one per line)') }}<textarea name="included" rows="4" maxlength="5000">{{ old('included', $package->included) }}</textarea></label>
<label class="stu-full">{{ __('Not included (one per line)') }}<textarea name="not_included" rows="4" maxlength="5000">{{ old('not_included', $package->not_included) }}</textarea></label>
<label class="stu-full">{{ __('Terms') }}<textarea name="terms" rows="3" maxlength="5000">{{ old('terms', $package->terms) }}</textarea></label>
</div>
<fieldset data-admin-section style="border:0;padding:0;margin:14px 0 0"><legend><strong>{{ __('Departure dates') }}</strong></legend>
<div class="stu-form-grid">
@foreach($departures as $departure)
<div data-item-row data-row-index="{{ $loop->index }}"><input type="date" name="items[departures][{{ $loop->index }}][date]" value="{{ $departure['date'] ?? '' }}" aria-label="{{ __('Departure date') }}"></div>
@endforeach
</div>
<p><button type="button" class="egh-button secondary" data-add-row data-max-rows="{{ \App\Http\Requests\Admin\SaveTourPackageRequest::MAX_DEPARTURES }}" hidden>{{ __('Add date') }}</button> <small>{{ __('Leave all empty when customers may choose any date. Past dates are hidden by themselves.') }}</small></p>
</fieldset>
<h3>{{ __('Gallery') }}</h3>
@if($images->isNotEmpty())<div class="egh-photo-grid">@foreach($images as $image)<label><img src="{{ $image->url() }}" alt="{{ $image->alt_text }}" width="140"><span><input type="checkbox" name="remove_images[]" value="{{ $image->id }}"> {{ __('Remove') }}</span></label>@endforeach</div>@endif
<div class="stu-form-grid">
<label class="stu-full">{{ __('Add photos (at most :count in all)', ['count' => \App\Models\TourPackage::MAX_IMAGES]) }}<input type="file" name="gallery_images[]" multiple accept="image/jpeg,image/png,image/webp"></label>
</div>
<h3>{{ __('Bengali text') }}</h3>
<div class="stu-form-grid">
<label>{{ __('Title in Bengali') }}<input name="title_bn" lang="bn" maxlength="150" value="{{ old('title_bn', $package->title_bn) }}"></label>
<label>{{ __('Destination in Bengali') }}<input name="destination_bn" lang="bn" maxlength="120" value="{{ old('destination_bn', $package->destination_bn) }}"></label>
<label class="stu-full">{{ __('Summary in Bengali') }}<textarea name="summary_bn" lang="bn" rows="2" maxlength="500">{{ old('summary_bn', $package->summary_bn) }}</textarea></label>
<label class="stu-full">{{ __('Included in Bengali (one per line)') }}<textarea name="included_bn" lang="bn" rows="3" maxlength="5000">{{ old('included_bn', $package->included_bn) }}</textarea></label>
<label class="stu-full">{{ __('Not included in Bengali (one per line)') }}<textarea name="not_included_bn" lang="bn" rows="3" maxlength="5000">{{ old('not_included_bn', $package->not_included_bn) }}</textarea></label>
<label class="stu-full">{{ __('Terms in Bengali') }}<textarea name="terms_bn" lang="bn" rows="3" maxlength="5000">{{ old('terms_bn', $package->terms_bn) }}</textarea></label>
</div>
<h3>{{ __('Search engines') }}</h3>
<div class="stu-form-grid">
<label>{{ __('Web address') }}<input name="slug" maxlength="160" value="{{ old('slug', $package->slug) }}" placeholder="{{ __('made from the title') }}"></label>
<label>{{ __('Search title (at most 70 letters)') }}<input name="meta_title" maxlength="70" value="{{ old('meta_title', $package->meta_title) }}"></label>
<label class="stu-full">{{ __('Search description (at most 170 letters)') }}<input name="meta_description" maxlength="170" value="{{ old('meta_description', $package->meta_description) }}"></label>
<label>{{ __('Cover photo description') }}<input name="cover_image_alt" maxlength="200" value="{{ old('cover_image_alt', $package->cover_image_alt) }}" placeholder="{{ __('the package title') }}"></label>
<label>{{ __('Display order') }}<input type="number" min="0" name="sort_order" value="{{ old('sort_order', $package->sort_order ?? 0) }}"></label>
</div>
</details>
<div class="admin-form-actions"><button class="egh-button">{{ $package->is_published ? __('Save') : __('Save draft') }}</button> <button class="egh-button secondary" name="publish" value="{{ $package->is_published ? 0 : 1 }}">{{ $package->is_published ? __('Save and take off the website') : __('Save and publish') }}</button></div>
</form>
@if($package->exists)
<div class="egh-card"><div class="admin-form-actions">
<form method="POST" action="{{ route('admin.tour-packages.duplicate', $package) }}">@csrf<button class="egh-button secondary">{{ __('Duplicate package') }}</button></form>
<form method="POST" action="{{ route('admin.tour-packages.destroy', $package) }}" onsubmit="return confirm(@js(__('Delete this package, its plan and its photos? Enquiries are kept.')))">@csrf @method('DELETE')<button class="egh-button danger">{{ __('Delete package') }}</button></form>
</div></div>
@endif
@endsection
@section('scripts')
<style>[data-day-plan]>hr{margin:18px 0}[data-day-plan] legend,.admin-more legend{margin-bottom:10px}.admin-more{margin-top:18px}.admin-more h3{margin:20px 0 10px}[data-admin-section] .stu-form-grid>hr{display:none}.egh-pair{display:grid;grid-template-columns:1fr 1fr;gap:12px}.egh-day-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}.egh-photo-grid{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:12px}.egh-photo-grid img{display:block;border-radius:8px}</style>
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
