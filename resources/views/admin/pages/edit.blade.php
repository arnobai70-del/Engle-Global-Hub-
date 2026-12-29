@extends('layouts.admin')
@section('title', __($entry['label']))
@section('content')
@php
    $locales = config('localization.supported');
    $access = app(\App\Services\Admin\AdminAccess::class);
    $editors = array_filter($editors, fn (array $editor): bool => $access->allows(auth()->user(), $editor['route']));
@endphp
<x-admin.page-header :title="__($entry['label'])" :description="__('Clear a field to return to the built-in text. Nothing changes on the website until you publish.')" icon="W" :eyebrow="__('Website pages')">
    <a class="egh-button secondary" href="{{ route('admin.pages.index') }}">{{ __('All pages') }}</a>
    @if($url)<a class="egh-button secondary" href="{{ $url }}" target="_blank" rel="noopener">{{ __('View live page') }}</a>@endif
</x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@if($waiting)<div class="egh-alert" role="note">{{ __('This page has nothing published yet, so visitors are sent to the homepage. Your changes are kept and show as soon as the first item is published.') }}</div>@endif
@if($draft)
    <div class="egh-alert" role="note">{{ __('You are editing a draft. It is not on the website yet.') }}
        <form method="POST" action="{{ route('admin.pages.discard', $page) }}" class="admin-inline-form">@csrf @method('DELETE')<button class="egh-button secondary">{{ __('Remove the draft') }}</button></form>
    </div>
@endif

@if($editors !== [])
<div class="egh-card"><h2>{{ __('Other parts of this page') }}</h2>
    <ul class="admin-link-list">@foreach($editors as $editor)<li><a class="stu-link" href="{{ route($editor['route'], $editor['params']) }}">{{ __($editor['label']) }}</a></li>@endforeach</ul>
</div>
@endif

<x-admin.form :action="route('admin.pages.update', $page)" method="PATCH">
    @if($images !== [])
    <x-admin.form.group title="Photos" :fields="array_map(fn ($key) => 'photo_'.$key, array_keys($images))" open>
        @foreach($images as $key => $image)
            <x-admin.form.photo :name="'photo_'.$key" :label="$image['label']" :current="isset($payload['images'][$key]) ? \App\Services\Content\PagePhotos::uploadedUrl($payload['images'][$key], true) : asset(\App\Services\Content\PagePhotos::small($image['default']))" :removable="isset($payload['images'][$key])" remove-label="Return to the built-in photo" />
        @endforeach
        @foreach($options as $key => $label)
            <x-admin.form.check :name="'options['.$key.']'" :label="$label" :checked="! in_array($key, $payload['off'] ?? [], true)" />
        @endforeach
        <p class="stu-muted stu-full">{{ __('A photo becomes WebP and gets a smaller copy for phones by itself.') }}</p>
    </x-admin.form.group>
    <x-admin.form.group title="What the photos show" hint="Read aloud to people who cannot see the photo" :fields="['alts.*']" :count="count($images)">
        @foreach($images as $key => $image)
            @foreach($locales as $locale => $name)
                @php($builtIn = isset($payload['images'][$key]) || $image['alt'] === '' ? null : ($locale === 'en' ? $image['alt'] : ($defaults[$locale][$image['alt']] ?? $image['alt'])))
                <x-admin.form.field :name="'alts['.$key.']['.$locale.']'" :label="__($image['label']).' · '.($locale === 'en' ? 'English' : 'বাংলা')" :value="$payload['alts'][$key][$locale] ?? null" :auto="$builtIn" maxlength="200" :bn="$locale === 'bn'" />
            @endforeach
        @endforeach
    </x-admin.form.group>
    @endif

    @if(str_contains(implode('', $catalog->sources($page)), '*'))<p class="stu-muted">{{ __('Words between two stars (*) are shown in red. Keep the stars around the words that should be red.') }}</p>@endif
    @foreach($groups as $index => $group)
        @php($names = array_map(fn (string $source): string => 'texts.'.md5($source), $group['texts']))
        <x-admin.form.group :title="$group['label']" :fields="$names" :open="$loop->first" :grid="false">
            @foreach($group['texts'] as $source)
                @php($others = $catalog->alsoOn($page, $source))
                <fieldset class="admin-text-pair">
                    <legend>{{ \Illuminate\Support\Str::limit($source, 90) }}</legend>
                    @foreach($locales as $locale => $name)
                        @php($default = $locale === 'en' ? $source : ($defaults[$locale][$source] ?? ''))
                        <x-admin.form.field :name="'texts['.md5($source).']['.$locale.']'" :label="$locale === 'en' ? 'English' : 'বাংলা'" :value="$payload['texts'][$locale][$source] ?? $default" :rows="min(6, max(1, (int) ceil(mb_strlen($default ?: $source) / 60)))" :bn="$locale === 'bn'" maxlength="2000" />
                    @endforeach
                    @if($others > 0)<p class="stu-muted">{{ trans_choice('This text is also on :count other page and changes there too.|This text is also on :count other pages and changes there too.', $others, ['count' => $others]) }}</p>@endif
                </fieldset>
            @endforeach
        </x-admin.form.group>
    @endforeach

    @if($links !== [])
    <x-admin.form.group title="Where the buttons go" hint="Empty = the normal page" :fields="['links']" :count="count($links)">
        @foreach($links as $key => $label)
            <x-admin.form.field :name="'links['.$key.']'" :label="$label" :value="$payload['links'][$key] ?? null" auto="/support or https://…" maxlength="500" />
        @endforeach
    </x-admin.form.group>
    @endif

    @if($blocks !== [])
    <x-admin.form.group title="Sections" hint="Show, hide and change the order" :fields="['order', 'shown']" :count="count($blocks)" :grid="false">
        <p class="stu-muted">{{ __('The top of the page and the enquiry form always stay in their place. A section without content is hidden by itself.') }}</p>
        <ol class="admin-sections" data-sortable data-up="{{ __('Move up') }}" data-down="{{ __('Move down') }}">
            @foreach(array_keys($blocks) as $key)
                <li>
                    <label class="admin-section-order"><span class="sg-visually-hidden">{{ __('Order') }}</span><input type="number" min="1" max="999" name="order[{{ $key }}]" value="{{ old('order.'.$key, $loop->iteration) }}" aria-label="{{ __('Order') }}: {{ __($catalog->blocks($page)[$key]) }}"></label>
                    <label class="admin-check"><input type="hidden" name="shown[{{ $key }}]" value="0"><input type="checkbox" name="shown[{{ $key }}]" value="1" @checked(old('shown.'.$key, in_array($key, $payload['hidden'], true) ? 0 : 1))> <span>{{ __($catalog->blocks($page)[$key]) }}</span></label>
                </li>
            @endforeach
        </ol>
    </x-admin.form.group>
    @endif

    <div class="admin-form-actions admin-form-bar">
        <button class="egh-button" name="action" value="draft">{{ __('Save as draft') }}</button>
        @if($url)<button class="egh-button secondary" name="action" value="preview">{{ __('Save draft and preview') }}</button>@endif
        <button class="egh-button secondary" name="action" value="publish">{{ __('Save and publish') }}</button>
        <span class="admin-unsaved" data-unsaved-note role="status"></span>
    </div>
</x-admin.form>

@if(array_filter($retired) !== [])
<details class="egh-card admin-group"><summary><strong>{{ __('Saved earlier, not shown in the new design') }}</strong> <span>{{ __('Nothing is deleted. Copy what you still need.') }}</span></summary><div class="admin-group-body">
    <table class="admin-data-table"><thead><tr><th>{{ __('Before') }}</th><th>{{ __('Your text, photo or link') }}</th></tr></thead><tbody>
    @foreach($retired['texts'] as $text)<tr><td>{{ \Illuminate\Support\Str::limit($text['source'], 90) }} · {{ $text['locale'] === 'en' ? 'English' : 'বাংলা' }}</td><td>{{ $text['value'] }}</td></tr>@endforeach
    @foreach($retired['photos'] as $photo)<tr><td>{{ __($photo['label']) }}</td><td><a class="stu-link" href="{{ $photo['url'] }}" target="_blank" rel="noopener"><img src="{{ $photo['url'] }}" alt="{{ __($photo['label']) }}" width="120" height="80" loading="lazy" style="object-fit: cover"></a></td></tr>@endforeach
    @foreach($retired['links'] as $key => $url)<tr><td>{{ __('Button') }}: {{ \Illuminate\Support\Str::headline($key) }}</td><td>{{ $url }}</td></tr>@endforeach
    </tbody></table>
</div></details>
@endif

@if($versions->count() > 1)
<details class="egh-card admin-group"><summary><strong>{{ __('Earlier versions') }}</strong> <span>{{ __('Go back to an earlier page') }}</span></summary><div class="admin-group-body">
    <table class="admin-data-table"><thead><tr><th>{{ __('Saved') }}</th><th>{{ __('By') }}</th><th></th></tr></thead><tbody>
    @foreach($versions as $version)
        <tr><td>{{ $version->created_at->timezone('Asia/Dhaka')->format('d M Y H:i') }}</td><td>{{ $version->user?->name ?? __('Before the first change') }}</td>
            <td>@if($loop->first){{ __('On the website now') }}@else<form method="POST" action="{{ route('admin.pages.restore', [$page, $version]) }}">@csrf<button class="egh-button secondary">{{ __('Put back this version') }}</button></form>@endif</td></tr>
    @endforeach
    </tbody></table>
</div></details>
@endif
@endsection
