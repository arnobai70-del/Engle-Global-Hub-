{{--
    Upload a photo, or choose one from the media library, inside the form. Sends {name}
    (a file) or {idName} (a media id, normally {name}_library), and remove_{name}.
    See App\Services\Content\FormPhoto.
--}}
@props(['name', 'label' => 'Photo', 'current' => null, 'currentId' => null, 'idName' => null, 'full' => true, 'hint' => 'JPG, PNG or WebP, at most 4 MB', 'removable' => false, 'removeLabel' => 'Remove this photo'])
@aware(['part' => null])
@php
    $idName ??= $name.'_library';
    $library = app(\App\Services\Admin\AdminAccess::class)->allows(auth()->user(), 'admin.media.picker');
    $sent = old('_form') == $part;
    $chosen = (int) ($sent ? old($idName, $currentId) : $currentId);
    $preview = ($chosen > 0 ? \App\Models\MediaAsset::query()->find($chosen)?->url() : null) ?? $current;
    $fieldErrors = $sent ? [...$errors->get($name), ...$errors->get($idName)] : [];
@endphp
<div @class(['stu-full' => $full, 'admin-photo' => true, 'has-error' => $fieldErrors !== []]) data-photo-field>
    <span class="admin-label" id="photo-{{ $name }}">{{ __($label) }}</span>
    <div class="admin-photo-box">
        <img @if ($preview) src="{{ $preview }}" @else hidden @endif alt="{{ $preview ? __('Current photo') : '' }}" data-photo-preview>
        <div>
            <label class="egh-button admin-photo-upload">{{ __('Upload a photo') }}<input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-{{ $name }}"></label>
            <input type="hidden" name="{{ $idName }}" value="{{ $chosen ?: '' }}" data-photo-id>
            @if ($library)
                <button type="button" class="egh-button secondary" data-photo-open data-url="{{ route('admin.media.picker', [], false) }}" data-title="{{ __('Choose a photo') }}" data-close="{{ __('Close') }}" data-search="{{ __('Search photos') }}" data-empty="{{ __('No photo found.') }}" hidden>{{ __('Choose from the library') }}</button>
            @endif
            <p class="stu-muted" data-photo-name aria-live="polite">{{ __($hint) }}</p>
            @if ($removable && $preview)
                <label class="admin-check"><input type="checkbox" name="remove_{{ $name }}" value="1" @checked(old('remove_'.$name))> <span>{{ __($removeLabel) }}</span></label>
            @endif
            @if ($sent && $errors->any() && $fieldErrors === [])<p class="stu-muted">{{ __('If you had chosen a new file, please choose it again.') }}</p>@endif
            @if ($fieldErrors !== [])<span class="admin-field-error">{{ $fieldErrors[0] }}</span>@endif
        </div>
    </div>
</div>
