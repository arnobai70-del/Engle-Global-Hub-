@extends('layouts.admin')
@section('title', $item->exists ? __('Edit menu item') : __('Add menu item'))
@section('content')
@php
    $nested = in_array($item->location, \App\Models\MenuItem::NESTED_LOCATIONS, true);
    $currentType = ($item->target === null ? ($item->exists ? 'none' : 'route') : (str_starts_with((string) $item->target, 'url:') ? 'url' : 'route'));
    $linkTypes = ['route' => __('Page on this website'), 'url' => __('External https link')] + ($nested ? ['none' => __('Heading without a link (top level only)')] : []);
@endphp
<x-admin.page-header :title="$item->exists ? __('Edit menu item') : __('Add menu item')" :description="\App\Models\MenuItem::LOCATIONS[$item->location]" icon="M" :eyebrow="__('Website')"><a class="egh-button secondary" href="{{ route('admin.menus.index', ['location' => $item->location]) }}">{{ __('Back') }}</a></x-admin.page-header>
<x-admin.form :action="$item->exists ? route('admin.menus.update', $item) : route('admin.menus.store')" :method="$item->exists ? 'PATCH' : 'POST'">
    @unless($item->exists)<input type="hidden" name="location" value="{{ $item->location }}">@endunless
    <div class="stu-form-grid">
        @if($item->location === 'home_tiles')
        <x-admin.form.photo name="photo" label="Photo on the card" :current="$item->photo_path ? \App\Services\Content\PagePhotos::uploadedUrl($item->photo_path, true) : ($photoDefault ? asset(\App\Services\Content\PagePhotos::small($photoDefault)) : null)" :removable="$item->photo_path !== null" remove-label="Return to the built-in photo" />
        @endif
        <x-admin.form.field name="label_en" label="Label" :value="$item->label_en" maxlength="80" required />
        <x-admin.form.field name="link_type" label="Link type" :value="$currentType" :options="$linkTypes" required />
        <label class="stu-full" data-show-field="link_type" data-show-for="route"><span class="admin-label">{{ __('Page on this website') }}</span><select name="route_target"><option value="">{{ __('Choose a page') }}</option>@foreach($targetOptions as $group => $options)<optgroup label="{{ $group }}">@foreach($options as $value => $label)<option value="{{ $value }}" @selected(old('route_target', $item->target) === $value)>{{ $label }}</option>@endforeach</optgroup>@endforeach</select>@error('route_target')<span class="admin-field-error">{{ $message }}</span>@enderror</label>
        <div class="stu-full" data-show-field="link_type" data-show-for="url">
            <x-admin.form.field name="external_url" type="url" label="External link (https only)" :value="str_starts_with((string) $item->target, 'url:') ? substr((string) $item->target, 4) : ''" maxlength="290" auto="https://" />
        </div>
        @if($item->location === 'home_tiles')
        <x-admin.form.field name="icon" label="Icon" :value="$item->icon" :options="array_combine(\App\Models\MenuItem::ICONS, \App\Models\MenuItem::ICONS)" empty="Choose an icon" required />
        <x-admin.form.field name="description_en" label="Card description" hint="One or two sentences: what this service does for the student" :value="$item->description_en" rows="2" maxlength="300" full />
        @endif
    </div>
    <x-admin.form.group title="Bengali" hint="English is shown while these are empty" :fields="$item->location === 'home_tiles' ? ['label_bn', 'description_bn'] : ['label_bn']">
        <x-admin.form.field name="label_bn" label="Label in Bengali" :value="$item->label_bn" maxlength="80" bn />
        @if($item->location === 'home_tiles')<x-admin.form.field name="description_bn" label="Card description in Bengali" :value="$item->description_bn" rows="2" maxlength="300" bn full />@endif
    </x-admin.form.group>
    <x-admin.form.group title="More options" :fields="['parent_id', 'fragment', 'feature', 'visibility', 'roles', 'open_in_new_tab', 'sort_order', ...($item->location === 'home_tiles' ? ['photo_alt_en', 'photo_alt_bn'] : [])]">
        @if($item->location === 'home_tiles')
        <x-admin.form.field name="photo_alt_en" label="What the photo shows" :value="$item->photo_alt_en" maxlength="200" />
        <x-admin.form.field name="photo_alt_bn" label="What the photo shows, in Bengali" :value="$item->photo_alt_bn" maxlength="200" bn />
        @endif
        @if($nested)<x-admin.form.field name="parent_id" label="Parent (dropdown or footer column)" :value="$item->parent_id" :options="$parents->pluck('label_en', 'id')" empty="None: top level" />@endif
        <x-admin.form.field name="sort_order" type="number" min="0" max="65535" label="Display order" :value="$item->sort_order" required />
        <x-admin.form.field name="visibility" label="Shown to" :value="$item->visibility" :options="array_map('__', \App\Models\MenuItem::VISIBILITIES)" />
        <x-admin.form.field name="feature" label="Hide when this feature is switched off" :value="$item->feature" :options="array_combine($features, $features)" empty="No feature" />
        <x-admin.form.field name="fragment" label="Section on the page" :value="$item->fragment" maxlength="60" pattern="[A-Za-z0-9_\-]+" auto="For example: consultation" />
        <fieldset class="stu-full" data-show-field="visibility" data-show-for="roles"><legend>{{ __('Roles that see this item') }}</legend>@foreach($roles as $role)<label class="admin-inline-check"><input type="checkbox" name="roles[]" value="{{ $role }}" @checked(in_array($role, old('roles', $item->roles ?? []), true))> {{ \App\Models\User::roleLabel($role) }}</label>@endforeach</fieldset>
        <x-admin.form.check name="open_in_new_tab" label="Open external links in a new tab" :checked="$item->open_in_new_tab" />
    </x-admin.form.group>
    <x-admin.form.check name="is_active" label="Shown on the website" :checked="$item->is_active" />
    <x-admin.form.actions :cancel="route('admin.menus.index', ['location' => $item->location])" />
</x-admin.form>
@endsection
