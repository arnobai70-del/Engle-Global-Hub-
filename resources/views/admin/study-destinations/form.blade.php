@extends('layouts.admin')
@section('title', __('Study in :country', ['country' => $destination->country?->name]))
@section('content')
@php
    $blockers = $destination->publishBlockers();
    $isPublished = $destination->status === \App\Models\StudyDestination::STATUS_PUBLISHED;
    $maxRows = \App\Http\Requests\Admin\UpdateStudyDestinationRequest::MAX_ROWS;
    $sent = old('_form');
    $sectionHelp = [
        'why' => __('Short reasons, in your own words. No rankings or claims you cannot prove.'),
        'subject' => __('Subjects and study levels Bangladeshi students often choose.'),
        'requirement' => __('Academic, English or other language test requirements. Title = the requirement (for example "English test"), text = what is needed.'),
        'document' => __('One document per row. Title only.'),
        'visa_step' => __('One step per row, in order.'),
        'cost' => __('Tuition and living cost ranges per year or month, in the local currency. Write the period in the title, for example "Tuition per year".'),
        'work_rule' => __('What the student visa allows, for example hours per week during term.'),
        'faq' => __('Question as the title, answer as the text.'),
        'source' => __('Official pages this page is based on. Suggested links are marked "verify before publishing": open them, check they are the right official page, then untick it.'),
    ];
    $action = route('admin.study-destinations.update', $destination);
@endphp
<x-admin.page-header :title="__('Study in :country', ['country' => $destination->country?->name])" :description="'/study-in-'.$destination->slug.' · '.($destination->isPublic() ? __('Public') : ($isPublished ? __('Published, hidden until complete') : __('Draft')))" icon="S" :eyebrow="__('Study destinations')">
    <a class="egh-button secondary" href="{{ route('admin.study-destinations.index') }}">{{ __('All destinations') }}</a>
    @if($destination->isPublic())<a class="egh-button secondary" href="{{ route('study-destinations.show', $destination->slug) }}" target="_blank" rel="noopener">{{ __('View') }}</a>@endif
</x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@error('status')<div class="egh-alert is-error" role="alert">{{ $message }}</div>@enderror

<div class="egh-card" data-publish-panel>
    @if($blockers === [])
        <p><strong>{{ __('Complete.') }}</strong> {{ $isPublished ? __('This page is public.') : __('You can publish it.') }}</p>
    @else
        <p><strong>{{ __('Hidden until these are done:') }}</strong></p>
        <ul class="admin-error-list" data-publish-blockers>@foreach($blockers as $blocker)<li>{{ $blocker }}</li>@endforeach</ul>
    @endif
    @if($destination->factsWithoutSource()->isNotEmpty())
        <p class="egh-alert is-error" role="status" data-missing-sources>{{ __(':count fact(s) have no source: :names. Add the official link for each fact.', ['count' => $destination->factsWithoutSource()->count(), 'names' => $destination->factsWithoutSource()->pluck('title')->implode(', ')]) }}</p>
    @endif
    <form method="POST" action="{{ route('admin.study-destinations.status', $destination) }}">@csrf @method('PATCH')
        @if($isPublished)
            <button class="egh-button secondary" name="status" value="draft">{{ __('Unpublish') }}</button>
        @else
            <button class="egh-button" name="status" value="published" @disabled($blockers !== [])>{{ __('Publish') }}</button>
        @endif
    </form>
</div>

<p class="stu-muted admin-section-note">{{ __('Open a section, change it and save it. Each section saves by itself.') }}</p>

<details class="egh-card admin-group" id="page" @if($sent === 'page' || blank($destination->intro)) open @endif>
<summary><strong>{{ __('Introduction and photo') }}</strong> <span>{{ __('The introduction is needed before publishing') }}</span></summary><div class="admin-group-body">
<x-admin.form :action="$action" method="PATCH" part="page" class="is-plain">
    <div class="stu-form-grid">
        <x-admin.form.field name="intro" label="Introduction" hint="Plain text; blank lines start new paragraphs" :value="$destination->intro" rows="4" maxlength="3000" full />
        <x-admin.form.field name="hero_title" label="Page title" :value="$destination->hero_title" maxlength="160" auto="Filled in from the country name" />
        <x-admin.form.field name="intakes" label="Intakes" :value="$destination->intakes" maxlength="200" auto="For example: April · October" />
        <x-admin.form.photo name="hero_photo" idName="hero_media_id" :currentId="$destination->hero_media_id" removable />
    </div>
    <x-admin.form.group title="More options" :fields="['hero_alt', 'name_in_sentence', 'slug']">
        <x-admin.form.field name="hero_alt" label="Photo description" :value="$destination->hero_alt" maxlength="200" auto="Filled in from the country name" full />
        <x-admin.form.field name="name_in_sentence" label="Name in sentences" hint='Only for countries that need "the", for example "the United Kingdom"' :value="$destination->name_in_sentence" maxlength="120" />
        <x-admin.form.field name="slug" label="Web address (/study-in-…)" :value="$destination->slug" maxlength="80" required />
    </x-admin.form.group>
    <x-admin.form.group title="Bengali" hint="English is shown while these are empty" :fields="['name_bn', 'name_bn_locative', 'hero_title_bn', 'intro_bn', 'hero_alt_bn', 'intakes_bn']">
        <x-admin.form.field name="name_bn" label="Country name in Bengali" :value="$destination->name_bn" maxlength="120" bn />
        <x-admin.form.field name="name_bn_locative" label='Bengali name for "in …" sentences' hint="For example জাপান → জাপানে, বুলগেরিয়া → বুলগেরিয়ায়" :value="$destination->name_bn_locative" maxlength="120" bn />
        <x-admin.form.field name="intro_bn" label="Introduction in Bengali" :value="$destination->intro_bn" rows="4" maxlength="3000" bn full />
        <x-admin.form.field name="hero_title_bn" label="Page title in Bengali" :value="$destination->hero_title_bn" maxlength="160" bn />
        <x-admin.form.field name="intakes_bn" label="Intakes in Bengali" :value="$destination->intakes_bn" maxlength="200" bn />
        <x-admin.form.field name="hero_alt_bn" label="Photo description in Bengali" :value="$destination->hero_alt_bn" maxlength="200" bn full />
    </x-admin.form.group>
    <x-admin.form.actions save="Save this section" />
</x-admin.form></div></details>

<details class="egh-card admin-group" id="visa" @if($sent === 'visa') open @endif>
<summary><strong>{{ __('Student visa') }}</strong> <span>{{ __('Name, authority and processing time') }}</span></summary><div class="admin-group-body">
<x-admin.form :action="$action" method="PATCH" part="visa" class="is-plain">
    <div class="stu-form-grid">
        <x-admin.form.field name="visa_name" label="Visa name" :value="$destination->visa_name" maxlength="120" />
        <x-admin.form.field name="visa_authority" label="Deciding authority" :value="$destination->visa_authority" maxlength="160" />
        <x-admin.form.field name="processing_time" label="Processing time" :value="$destination->processing_time" maxlength="200" />
        <x-admin.form.field name="processing_source_url" type="url" label="Official source of the processing time" :value="$destination->processing_source_url" maxlength="2048" auto="https://" />
        @if(filled($destination->processing_time) && blank($destination->processing_source_url))<p class="stu-full egh-alert is-error">{{ __('The processing time has no source.') }}</p>@endif
    </div>
    <x-admin.form.group title="More options" :fields="['processing_source_label']">
        <x-admin.form.field name="processing_source_label" label="Name of the source" :value="$destination->processing_source_label" maxlength="160" auto="For example: GOV.UK" />
    </x-admin.form.group>
    <x-admin.form.group title="Bengali" hint="English is shown while these are empty" :fields="['visa_name_bn', 'visa_authority_bn', 'processing_time_bn']">
        <x-admin.form.field name="visa_name_bn" label="Visa name in Bengali" :value="$destination->visa_name_bn" maxlength="120" bn />
        <x-admin.form.field name="visa_authority_bn" label="Deciding authority in Bengali" :value="$destination->visa_authority_bn" maxlength="160" bn />
        <x-admin.form.field name="processing_time_bn" label="Processing time in Bengali" :value="$destination->processing_time_bn" maxlength="200" bn />
    </x-admin.form.group>
    <x-admin.form.actions save="Save this section" />
</x-admin.form></div></details>

<details class="egh-card admin-group" id="money" @if($sent === 'money') open @endif>
<summary><strong>{{ __('Currency and Taka rate') }}</strong> <span>{{ $destination->currency_code }}</span></summary><div class="admin-group-body">
<x-admin.form :action="$action" method="PATCH" part="money" class="is-plain">
    <div class="stu-form-grid">
        <x-admin.form.field name="currency_code" label="Currency code (3 letters)" :value="$destination->currency_code" maxlength="3" auto="For example: GBP" />
        <x-admin.form.field name="bdt_rate" label="One unit in Taka (BDT)" :value="$destination->bdt_rate" inputmode="decimal" auto="Empty = no Taka estimate" />
        <x-admin.form.field name="bdt_rate_checked_on" type="date" label="Rate checked on" :value="$destination->bdt_rate_checked_on?->format('Y-m-d')" max="{{ now()->toDateString() }}" />
    </div>
    <x-admin.form.actions save="Save this section" />
</x-admin.form></div></details>

@foreach(\App\Models\StudyDestination::SECTIONS as $section => [$heading, $isFact, $fields])
    @php
        $saved = $destination->section($section)->map(fn ($item) => $item->toArray())->values()->all();
        $rows = $sent === $section && is_array(old('items.'.$section)) ? array_values(old('items.'.$section)) : [...$saved, []];
        $name = fn (int $index, string $field): string => 'items['.$section.']['.$index.']['.$field.']';
    @endphp
    <details class="egh-card admin-group" id="{{ $section }}" data-admin-section="{{ $section }}" @if($sent === $section) open @endif>
    <summary><strong>{{ __($heading) }}</strong><i>{{ count($saved) }}</i></summary><div class="admin-group-body">
    <x-admin.form :action="$action" method="PATCH" :part="$section" class="is-plain">
        <p class="stu-muted">{{ $sectionHelp[$section] }} {{ __('Empty rows are ignored.') }}</p>
        @foreach($rows as $index => $row)
            @if(! $loop->first)<hr>@endif
            <div class="stu-form-grid" data-item-row data-row-index="{{ $index }}">
                @if(filled($row['id'] ?? null))<input type="hidden" name="{{ $name($index, 'id') }}" value="{{ $row['id'] }}">@endif
                <label @class(['stu-full' => ! in_array('amount', $fields, true)])><span class="admin-label">{{ $section === 'faq' ? __('Question') : __('Title') }}</span><input name="{{ $name($index, 'title') }}" value="{{ $row['title'] ?? '' }}" maxlength="300"></label>
                @if(in_array('amount', $fields, true))<label><span class="admin-label">{{ __('Amount (local currency, for example 8,000–12,000)') }}</span><input name="{{ $name($index, 'amount') }}" value="{{ $row['amount'] ?? '' }}" maxlength="80"></label>@endif
                @if(in_array('body', $fields, true))<label class="stu-full"><span class="admin-label">{{ $section === 'faq' ? __('Answer') : __('Text') }}</span><textarea name="{{ $name($index, 'body') }}" rows="2" maxlength="3000">{{ $row['body'] ?? '' }}</textarea></label>@endif
                @if($isFact || $section === 'source')
                    <label><span class="admin-label">{{ $isFact ? __('Official source link') : __('Link') }}</span><input type="url" name="{{ $name($index, 'source_url') }}" value="{{ $row['source_url'] ?? '' }}" maxlength="2048" placeholder="https://"></label>
                    <label><span class="admin-label">{{ __('Name of the source') }}</span><input name="{{ $name($index, 'source_label') }}" value="{{ $row['source_label'] ?? '' }}" maxlength="160"></label>
                    @if($isFact && filled($row['title'] ?? null) && blank($row['source_url'] ?? null))<p class="stu-full egh-alert is-error" data-missing-source>{{ __('No source for this fact yet.') }}</p>@endif
                @endif
                <details class="stu-full"><summary>{{ __('Bengali') }}</summary>
                    <label><span class="admin-label">{{ __('Title in Bengali') }}</span><input name="{{ $name($index, 'title_bn') }}" lang="bn" value="{{ $row['title_bn'] ?? '' }}" maxlength="300"></label>
                    @if(in_array('body', $fields, true))<label><span class="admin-label">{{ __('Text in Bengali') }}</span><textarea name="{{ $name($index, 'body_bn') }}" lang="bn" rows="2" maxlength="3000">{{ $row['body_bn'] ?? '' }}</textarea></label>@endif
                </details>
                @if($section === 'source')
                    <label class="stu-full admin-check"><input type="checkbox" name="{{ $name($index, 'needs_verification') }}" value="1" @checked((bool) ($row['needs_verification'] ?? false))> <span>{{ __('Verify before publishing (does not count as a checked source)') }}</span></label>
                @endif
                @if(filled($row['id'] ?? null))<label class="stu-full admin-check"><input type="checkbox" name="{{ $name($index, 'remove') }}" value="1"> <span>{{ __('Remove this row') }}</span></label>@endif
            </div>
        @endforeach
        <p><button type="button" class="egh-button secondary" data-add-row data-max-rows="{{ $maxRows }}" hidden>{{ __('Add row') }}</button></p>
        <x-admin.form.actions save="Save this section" />
    </x-admin.form></div></details>
@endforeach
@endsection
