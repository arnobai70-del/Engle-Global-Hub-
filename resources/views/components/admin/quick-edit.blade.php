{{-- Price, order and on/off straight in an admin list, plus "duplicate". See App\Services\Admin\QuickEdit. --}}
@props(['type', 'record'])
@php
    $columns = \App\Services\Admin\QuickEdit::TYPES[$type];
    $id = $record->getKey();
    $isOn = \App\Services\Admin\QuickEdit::isOn($type, $record);
@endphp
@if (\App\Services\Admin\QuickEdit::allowed(auth()->user(), $type))
<div class="admin-quick" data-quick="{{ $type }}-{{ $id }}">
    <form method="POST" action="{{ route('admin.quick.update', [$type, $id]) }}" class="admin-quick">@csrf @method('PATCH')
        @if ($columns['price'])<label>{{ __('Price') }} <input type="number" name="price" step="{{ $type === 'course' ? 1 : 0.01 }}" min="1" value="{{ $record->getAttribute($columns['price']) }}"></label>@endif
        @if ($columns['order'])<label>{{ __('Order') }} <input type="number" name="order" min="0" max="65535" value="{{ $record->getAttribute($columns['order']) }}" class="is-short" required></label>@endif
        @if ($columns['price'] || $columns['order'])<button class="egh-button secondary">{{ __('Save') }}</button>@endif
    </form>
    <form method="POST" action="{{ route('admin.quick.update', [$type, $id]) }}">@csrf @method('PATCH')<input type="hidden" name="on" value="{{ $isOn ? 0 : 1 }}"><button class="egh-button secondary">{{ $columns['on'] === 'is_active' ? ($isOn ? __('Turn off') : __('Turn on')) : ($isOn ? __('Take off the website') : __('Publish')) }}</button></form>
    @if ($columns['copy'])<form method="POST" action="{{ route('admin.quick.duplicate', [$type, $id]) }}">@csrf<button class="egh-button secondary">{{ __('Duplicate') }}</button></form>@endif
</div>
@endif
