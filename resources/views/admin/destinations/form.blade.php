@extends('layouts.admin')
@section('title', $destination->exists ? 'Edit '.$destination->name : __('Add Destination'))
@section('content')
<x-admin.page-header :title="$destination->exists ? $destination->name : __('Add Destination')" :description="__('Write only verified information. A summary is required before publishing.')" icon="D" :eyebrow="__('Website')"><a class="egh-button secondary" href="{{ route('admin.destinations.index') }}">{{ __('Back') }}</a></x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
<x-admin.form :action="$destination->exists ? route('admin.destinations.update', $destination) : route('admin.destinations.store')" :method="$destination->exists ? 'PATCH' : 'POST'">
<div class="stu-form-grid">
<x-admin.form.field name="name" label="Name" :value="$destination->name" maxlength="150" required />
<x-admin.form.field name="region" label="Region / division" :value="$destination->region" maxlength="150" />
<x-admin.form.field name="category" label="Category (filter on Explore Bangladesh)" :value="$destination->category" :options="array_map('__', \App\Models\Destination::CATEGORIES)" empty="No category" />
<x-admin.form.field name="summary" label="Summary (shown on listing cards)" hint="Needed before publishing" :value="$destination->summary" rows="3" maxlength="500" full />
<x-admin.form.photo name="cover_image" label="Cover photo" :current="$destination->cover_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($destination->cover_image_path) : null" />
</div>
<x-admin.form.group title="More options" :fields="['country_id', 'description', 'best_time_to_visit', 'how_to_get_there', 'travel_tips', 'latitude', 'longitude', 'recommended_ids']">
<x-admin.form.field name="country_id" label="Country" :value="$destination->country_id" :options="$countries->pluck('name', 'id')" required />
<x-admin.form.field name="best_time_to_visit" label="Best time to visit" :value="$destination->best_time_to_visit" maxlength="150" auto="For example: November to February" />
<x-admin.form.field name="description" label="Description" hint="Plain text; blank lines start new paragraphs" :value="$destination->description" rows="8" maxlength="20000" full />
<x-admin.form.field name="how_to_get_there" label="How to get there" :value="$destination->how_to_get_there" rows="3" maxlength="5000" full />
<x-admin.form.field name="travel_tips" label="Travel tips (permits, safety, what to bring)" :value="$destination->travel_tips" rows="3" maxlength="5000" full />
<x-admin.form.field name="latitude" label="Latitude (for the map)" :value="$destination->latitude" inputmode="decimal" auto="23.8103" />
<x-admin.form.field name="longitude" label="Longitude" :value="$destination->longitude" inputmode="decimal" auto="90.4125" />
@if($destination->exists && isset($otherDestinations))<input type="hidden" name="recommendations_submitted" value="1"><label class="stu-full"><span class="admin-label">{{ __('Places you may like (shown on this page)') }}</span><select name="recommended_ids[]" multiple size="4">@foreach($otherDestinations as $other)<option value="{{ $other->id }}" @selected(collect(old('recommended_ids', $destination->recommendations->pluck('id')->all()))->contains($other->id))>{{ $other->name }}</option>@endforeach</select></label>@endif
</x-admin.form.group>
<x-admin.form.group title="Bengali" hint="English is shown while these are empty" :fields="['name_bn', 'summary_bn', 'description_bn']">
<x-admin.form.field name="name_bn" label="Name in Bengali" :value="$destination->name_bn" maxlength="150" bn />
<x-admin.form.field name="summary_bn" label="Summary in Bengali" :value="$destination->summary_bn" rows="3" maxlength="500" bn full />
<x-admin.form.field name="description_bn" label="Description in Bengali" :value="$destination->description_bn" rows="6" maxlength="20000" bn full />
</x-admin.form.group>
<x-admin.form.group title="Photos" :fields="$destination->exists ? ['cover_image_alt', 'gallery_image', 'gallery_alt'] : ['cover_image_alt']">
<x-admin.form.field name="cover_image_alt" label="Cover photo description" :value="$destination->cover_image_alt" maxlength="200" auto="Filled in from the name" full />
@if($destination->exists)
<x-admin.form.photo name="gallery_image" label="Add a gallery photo" />
<x-admin.form.field name="gallery_alt" label="Gallery photo description" maxlength="200" auto="Filled in from the name" full />
@endif
</x-admin.form.group>
<x-admin.form.group title="SEO" hint="Filled in from the name and summary while empty" :fields="['slug', 'meta_title', 'meta_description']">
<x-admin.form.field name="slug" label="Web address" :value="$destination->slug" maxlength="160" auto="made from the name" />
<x-admin.form.field name="meta_title" label="Search title (at most 70 letters)" :value="$destination->meta_title" maxlength="70" />
<x-admin.form.field name="meta_description" label="Search description (at most 170 letters)" :value="$destination->meta_description" maxlength="170" full />
</x-admin.form.group>
<x-admin.form.group title="Publishing" :fields="['sort_order', 'is_featured']">
<x-admin.form.field name="sort_order" label="Display order" type="number" min="0" :value="$destination->sort_order" required />
<x-admin.form.check name="is_featured" label="Featured" hint="Shown first; its cover photo can be the Explore Bangladesh banner" :checked="$destination->is_featured" />
</x-admin.form.group>
<x-admin.form.actions :published="(bool) $destination->is_published" />
</x-admin.form>
@if($destination->exists)
@if($destination->images->isNotEmpty())
<div class="egh-card"><h2>{{ __('Gallery') }}</h2>
<ul class="admin-photo-list">@foreach($destination->images as $image)<li><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text }}" loading="lazy">
<form method="POST" action="{{ route('admin.destinations.images.destroy', [$destination, $image]) }}">@csrf @method('DELETE')<button class="egh-button danger">{{ __('Remove') }}</button></form></li>@endforeach</ul></div>
@endif
<section id="listings" class="egh-card" aria-labelledby="listings-title">
<h2 id="listings-title">{{ __('Hotels, restaurants and experiences') }}</h2>
<p class="stu-muted">{{ __('Shown on the public page in "Where to stay", "Where to eat" and "Things to do". Add only places you have verified. Do not enter prices, phone numbers or ratings here; link to the official website instead. A block stays hidden until it has a published listing.') }}</p>
<table class="stu-table"><thead><tr><th>{{ __('Type') }}</th><th>{{ __('Name') }}</th><th>{{ __('Area') }}</th><th>{{ __('Status') }}</th><th>{{ __('Action') }}</th></tr></thead><tbody>
@forelse($destination->listings as $listing)<tr data-listing="{{ $listing->id }}"><td>{{ __(['hotel' => 'Hotel', 'restaurant' => 'Restaurant', 'experience' => 'Experience'][$listing->type] ?? $listing->type) }}</td><td>{{ $listing->name }}</td><td>{{ $listing->area ?: '—' }}</td><td>{{ $listing->is_published ? __('Published') : __('Draft') }}</td><td><a class="stu-link" href="{{ route('admin.destinations.listings.edit', [$destination, $listing]) }}">{{ __('Edit') }}</a></td></tr>@empty<tr><td colspan="5">{{ __('No listings yet.') }}</td></tr>@endforelse
</tbody></table>
<details class="admin-group" @if(old('_form') === 'listing') open @endif><summary><strong>{{ __('Add listing') }}</strong></summary><div class="admin-group-body">
<x-admin.form :action="route('admin.destinations.listings.store', $destination)" part="listing" class="is-plain">
@include('admin.destinations._listing-fields', ['listing' => null])
</x-admin.form></div></details>
</section>
<form method="POST" action="{{ route('admin.destinations.destroy', $destination) }}" class="admin-danger-zone" onsubmit="return confirm(@js(__('Delete this destination and its images?')))">@csrf @method('DELETE')<button class="egh-button danger">{{ __('Delete Destination') }}</button></form>
@endif
@endsection
