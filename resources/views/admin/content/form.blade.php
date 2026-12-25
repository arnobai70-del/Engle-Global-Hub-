@extends('layouts.admin')
@section('title', $entry->exists ? $entry->title : __('Add').': '.__($entry->type->label()))
@section('content')
@php
    $type = $entry->type;
    $T = \App\Enums\ContentType::class;
    $isFaq = $type === $T::Faq;
    $isSection = $type === $T::PageSection;
    $isStory = $type === $T::SuccessStory;
    $isArticle = ! $isFaq && ! $isSection;
    $hasContact = $type->hasLocation() || in_array($type, [$T::CompanyProfile, $T::BusinessService], true);
    $published = $entry->status === \App\Models\ContentEntry::STATUS_PUBLISHED;
    $photoOptions = $media->mapWithKeys(fn ($asset) => [$asset->id => $asset->alt_text]);
@endphp
<x-admin.page-header :title="$entry->exists ? $entry->title : __('Add').': '.__($type->label())" :description="__($type->label()).' · '.__(ucfirst($entry->status ?? 'draft'))" icon="W" :eyebrow="__('Website')"><a class="egh-button secondary" href="{{ route('admin.content.index', ['type' => $type->value]) }}">{{ __('Back') }}</a>@if($entry->exists && $isArticle) <a class="egh-button secondary" href="{{ route('admin.content.preview', $entry) }}" target="_blank" rel="noopener">{{ __('Preview') }}</a>@endif @if($entry->publicUrl()) <a class="egh-button secondary" href="{{ $entry->publicUrl() }}" target="_blank" rel="noopener">{{ __('View') }}</a>@endif</x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
<x-admin.form :action="$entry->exists ? route('admin.content.update', $entry) : route('admin.content.store')" :method="$entry->exists ? 'PATCH' : 'POST'">
@unless($entry->exists)<input type="hidden" name="type" value="{{ $type->value }}">@endunless
@if($type->requiresOfficialSource())<p><strong>{{ __('State only facts you can confirm from the official sources listed below (for example ICA, MOE or the institution). Do not state fees, approval rates or processing times unless the source says so.') }}</strong></p>@endif
@if($type->requiresConsent())<p>{{ __('The name is shown as the student agreed, the summary is their quote, and the photo is used only with their consent.') }} <strong>{{ __("Publish only with the student's written consent.") }}</strong></p>@endif
@if($type->requiresOwnerApproval())<p><strong>{{ __('Registration details, certificates and completed projects must be approved by the owner before publishing. Editing the text removes an earlier approval.') }}</strong></p>@endif
<div class="stu-form-grid">
@if($isFaq)
    <x-admin.form.field name="title" label="Question" :value="$entry->title" maxlength="200" required full />
    <x-admin.form.field name="body" label="Answer" hint="Needed before publishing" :value="$entry->body" rows="5" maxlength="30000" full />
@elseif($isSection)
    <x-admin.form.field name="slug" label="Page section" :value="$entry->slug" :options="collect($pageSections)->map(fn ($label) => __($label))" required full />
    <x-admin.form.field name="body" label="Text" hint="Plain text; blank lines start new paragraphs. For a list, start each line with a dash: - Title: text" :value="$entry->body" rows="10" maxlength="30000" full />
@else
    <x-admin.form.field name="title" :label="$isStory ? 'Student name' : 'Title'" :value="$entry->title" maxlength="200" required />
    @if($isStory)
    <x-admin.form.field name="location" label="University or college" :value="$entry->location" maxlength="200" />
    @elseif($type === $T::Guide)
    <x-admin.form.field name="country_id" label="Study country" hint="Which study page lists this guide" :value="$entry->country_id" :options="$studyCountries->pluck('name', 'id')" empty="Singapore (default)" />
    @elseif($type->hasLocation())
    <x-admin.form.field name="location" label="Location / address" :value="$entry->location" maxlength="200" />
    @elseif($type === $T::BusinessService)
    <x-admin.form.field name="category" label="Category" :value="$entry->category" maxlength="100" auto="export-import or civil-construction" />
    @endif
    <x-admin.form.field name="summary" :label="$isStory ? 'What the student said' : 'Summary'" hint="Needed before publishing" :value="$entry->summary" rows="2" maxlength="500" full />
    @if(! $isStory)<x-admin.form.field name="body" label="Text" hint="Plain text; blank lines start new paragraphs" :value="$entry->body" rows="8" maxlength="30000" full />@endif
    @if($type->requiresOfficialSource())<x-admin.form.field name="source_urls_text" label="Official sources" hint="One https link per line; needed before publishing" :value="implode(chr(10), $entry->source_urls ?? [])" rows="3" full />@endif
    <x-admin.form.photo name="cover_photo" idName="cover_media_id" :currentId="$entry->cover_media_id" removable />
@endif
</div>
@if($type->requiresConsent())
<x-admin.form.group title="Consent" hint="Needed before publishing" :fields="['consent_reference', 'consent_recorded_at']" :open="$entry->exists && $entry->consent_recorded_at === null">
    <x-admin.form.field name="consent_reference" label="Consent reference" :value="$entry->consent_reference" maxlength="200" auto="For example: signed form number" />
    <x-admin.form.field name="consent_recorded_at" type="date" label="Consent date" :value="$entry->consent_recorded_at?->format('Y-m-d')" max="{{ now()->toDateString() }}" />
</x-admin.form.group>
@endif
<x-admin.form.group title="Bengali" hint="English is shown while these are empty" :fields="$isFaq ? ['title_bn', 'body_bn'] : ($isSection ? ['body_bn'] : ['title_bn', 'summary_bn', 'body_bn'])">
    @unless($isSection)<x-admin.form.field name="title_bn" :label="$isFaq ? 'Question in Bengali' : 'Title in Bengali'" :value="$entry->title_bn" maxlength="200" bn full />@endunless
    @if($isArticle)<x-admin.form.field name="summary_bn" label="Summary in Bengali" :value="$entry->summary_bn" rows="2" maxlength="500" bn full />@endif
    <x-admin.form.field name="body_bn" :label="$isFaq ? 'Answer in Bengali' : 'Text in Bengali'" :value="$entry->body_bn" rows="6" maxlength="30000" bn full />
</x-admin.form.group>
@if($isArticle)
<x-admin.form.group title="More options" :fields="array_values(array_filter([$isStory ? 'body' : null, $type !== $T::BusinessService ? 'category' : null, $isStory ? 'intake' : null, ...($hasContact ? ['contact_phone', 'contact_email', 'website_url', 'latitude', 'longitude'] : []), $type->requiresOfficialSource() ? null : 'source_urls_text', 'related_destination_ids', 'related_entry_ids']))">
    @if($isStory)
    <x-admin.form.field name="body" label="The full story" :value="$entry->body" rows="6" maxlength="30000" full />
    <x-admin.form.field name="intake" label="Intake" :value="$entry->intake" maxlength="40" auto="For example: September 2025" />
    @endif
    @if($type !== $T::BusinessService)<x-admin.form.field name="category" :label="$isStory ? 'Programme' : 'Category'" :value="$entry->category" maxlength="100" />@endif
    @if($hasContact)
    @unless($type->hasLocation())<x-admin.form.field name="location" label="Location / address" :value="$entry->location" maxlength="200" />@endunless
    <x-admin.form.field name="contact_phone" type="tel" label="Contact phone" :value="$entry->contact_phone" maxlength="32" />
    <x-admin.form.field name="contact_email" type="email" label="Contact email" :value="$entry->contact_email" maxlength="254" />
    <x-admin.form.field name="website_url" type="url" label="Website" :value="$entry->website_url" maxlength="2048" auto="https://" />
    <x-admin.form.field name="latitude" label="Latitude (for the map)" :value="$entry->latitude" inputmode="decimal" auto="23.8103" />
    <x-admin.form.field name="longitude" label="Longitude" :value="$entry->longitude" inputmode="decimal" auto="90.4125" />
    @endif
    @unless($type->requiresOfficialSource())<x-admin.form.field name="source_urls_text" label="Sources" hint="One https link per line" :value="implode(chr(10), $entry->source_urls ?? [])" rows="2" full />@endunless
    <label><span class="admin-label">{{ __('Related destinations') }}</span><select name="related_destination_ids[]" multiple size="4">@foreach($destinations as $destination)<option value="{{ $destination->id }}" @selected(collect(old('related_destination_ids', $entry->related_destination_ids ?? []))->contains($destination->id))>{{ $destination->name }}</option>@endforeach</select></label>
    <label><span class="admin-label">{{ __('Related content') }}</span><select name="related_entry_ids[]" multiple size="4">@foreach($otherEntries as $other)@if($other->id !== $entry->id)<option value="{{ $other->id }}" @selected(collect(old('related_entry_ids', $entry->related_entry_ids ?? []))->contains($other->id))>{{ $other->title }} ({{ __($other->type->label()) }})</option>@endif @endforeach</select></label>
</x-admin.form.group>
<x-admin.form.group title="Photos" :fields="['gallery_uploads', 'gallery_media_ids']">
    <label class="stu-full"><span class="admin-label">{{ __('Add gallery photos') }}</span><small>{{ __('JPG, PNG or WebP, at most 4 MB') }}</small><input type="file" name="gallery_uploads[]" multiple accept="image/jpeg,image/png,image/webp"></label>
    @if($photoOptions->isNotEmpty())<label class="stu-full"><span class="admin-label">{{ __('Gallery photos from the library') }}</span><select name="gallery_media_ids[]" multiple size="5">@foreach($photoOptions as $id => $alt)<option value="{{ $id }}" @selected(collect(old('gallery_media_ids', $entry->exists ? $entry->gallery->pluck('id')->all() : []))->contains($id))>{{ $alt }}</option>@endforeach</select></label>@endif
</x-admin.form.group>
<x-admin.form.group title="SEO" hint="Filled in from the title and summary while empty" :fields="['slug', 'seo_title', 'seo_description', 'canonical_url']">
    <x-admin.form.field name="slug" label="Web address" :value="$entry->slug" maxlength="160" auto="made from the title" />
    <x-admin.form.field name="seo_title" label="Search title (at most 70 letters)" :value="$entry->seo_title" maxlength="70" />
    <x-admin.form.field name="seo_description" label="Search description (at most 170 letters)" :value="$entry->seo_description" maxlength="170" full />
    <x-admin.form.field name="canonical_url" type="url" label="Main address of this text (only if it is on another page)" :value="$entry->canonical_url" maxlength="2048" full />
</x-admin.form.group>
@endif
<x-admin.form.group title="Publishing" :fields="$isFaq ? ['sort_order', 'category', 'review_status', 'last_verified_at', 'review_notes'] : ['sort_order', 'review_status', 'last_verified_at', 'review_notes']">
    <x-admin.form.field name="sort_order" type="number" min="0" label="Display order" :value="$entry->sort_order ?? 0" required />
    @if($isFaq)<x-admin.form.field name="category" label="Category" :value="$entry->category" maxlength="100" />@endif
    <x-admin.form.field name="review_status" label="Review status" :value="$entry->review_status" :options="array_map('__', \App\Models\ContentEntry::REVIEW_STATUSES)" empty="Not tracked" />
    <x-admin.form.field name="last_verified_at" type="date" label="Facts last checked against sources" :value="$entry->last_verified_at?->format('Y-m-d')" max="{{ now()->toDateString() }}" />
    <x-admin.form.field name="review_notes" label="Internal review notes (never shown publicly)" :value="$entry->review_notes" rows="3" maxlength="5000" full />
</x-admin.form.group>
<x-admin.form.actions :published="$published" />
</x-admin.form>
@if($entry->exists)
<div class="egh-card"><h2>{{ __('Publishing') }}</h2>
<p>{{ __('Status') }}: <strong>{{ __(ucfirst($entry->status)) }}</strong></p>
@if($type->requiresOwnerApproval())<p>{{ __('Owner approval') }}: {{ $entry->owner_approved_at ? __('approved by :name on :date', ['name' => $entry->approvedBy?->name ?? __('owner'), 'date' => $entry->owner_approved_at->format('j M Y')]) : __('not approved') }}</p>
@can('content.approve')@if(! $entry->owner_approved_at)<form method="POST" action="{{ route('admin.content.approve', $entry) }}">@csrf<button class="egh-button secondary">{{ __('Approve claims as owner') }}</button></form>@endif @endcan @endif
@if(! $published && $entry->publishBlockers() !== [])<p>{{ __('Before publishing:') }}</p><ul>@foreach($entry->publishBlockers() as $blocker)<li>{{ $blocker }}</li>@endforeach</ul>@endif
<div class="stu-filter">
@if($entry->status !== 'archived')<form method="POST" action="{{ route('admin.content.status', $entry) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="archived"><button class="egh-button secondary">{{ __('Archive') }}</button></form>@endif
</div>
</div>
<details class="egh-card admin-group"><summary><strong>{{ __('Earlier versions') }}</strong> <span>{{ __('Go back to an earlier text') }}</span><i>{{ $entry->revisions->count() }}</i></summary>
<table class="stu-table"><thead><tr><th>{{ __('Saved') }}</th><th>{{ __('By') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
@foreach($entry->revisions->take(20) as $revision)<tr><td>{{ \App\Services\Billing\OfficeDate::time($revision->created_at) }}</td><td>{{ $revision->user?->name ?? '—' }}</td><td>{{ __(ucfirst($revision->status)) }}</td><td>@if(! $loop->first)<form method="POST" action="{{ route('admin.content.restore', $entry) }}">@csrf<input type="hidden" name="revision" value="{{ $revision->id }}"><button class="egh-button secondary">{{ __('Restore') }}</button></form>@endif</td></tr>@endforeach
</tbody></table></details>
@endif
@endsection
