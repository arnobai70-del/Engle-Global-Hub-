{{--
    Save buttons. With "published" (true/false) there are two: one keeps the state, one
    changes it; both send "name" (is_published unless said otherwise). Without it there
    is one plain Save button.
--}}
@props(['published' => null, 'save' => null, 'canPublish' => true, 'name' => 'is_published', 'cancel' => null])
<div class="admin-form-actions admin-form-bar">
    <button class="egh-button" @if ($published !== null) name="{{ $name }}" value="{{ $published ? 1 : 0 }}" @endif>{{ $save !== null ? __($save) : ($published === false ? __('Save as draft') : __('Save')) }}</button>
    @if ($published !== null && $canPublish)
        <button class="egh-button secondary" name="{{ $name }}" value="{{ $published ? 0 : 1 }}">{{ $published ? __('Save and take off the website') : __('Save and publish') }}</button>
    @endif
    {{ $slot }}
    @if ($cancel)<a class="egh-button secondary" href="{{ $cancel }}">{{ __('Cancel') }}</a>@endif
    <span class="admin-unsaved" data-unsaved-note role="status"></span>
</div>
