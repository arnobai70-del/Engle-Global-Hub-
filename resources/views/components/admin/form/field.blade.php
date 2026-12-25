{{--
    One labelled field. The label and the hint are translation keys. "auto" says what
    the system fills in when the field stays empty.
--}}
@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'auto' => null, 'required' => false, 'full' => false, 'rows' => null, 'options' => null, 'empty' => null, 'bn' => false])
@aware(['part' => null])
@php
    $dotted = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $sent = old('_form') == $part;
    $fieldErrors = $sent ? $errors->get($dotted) : [];
    $current = $sent ? old($dotted, $value) : $value;
    $id = 'f-'.($part === null ? '' : $part.'-').str_replace('.', '-', $dotted);
    $shared = $attributes->except(['class'])->merge(array_filter([
        'id' => $id, 'name' => $name, 'required' => $required ?: null, 'lang' => $bn ? 'bn' : null,
        'placeholder' => $auto === null ? null : __($auto),
        'aria-invalid' => $fieldErrors === [] ? null : 'true',
        'aria-describedby' => $fieldErrors === [] ? null : $id.'-error',
    ], fn ($item) => $item !== null));
@endphp
<label @class(['stu-full' => $full, 'has-error' => $fieldErrors !== []]) for="{{ $id }}">
    <span class="admin-label">{{ __($label) }}@if ($required) <em>{{ __('required') }}</em>@endif</span>
    @if ($hint) <small>{{ __($hint) }}</small>@endif
    @if ($options !== null)
        <select {{ $shared->except('placeholder') }}>
            @if ($empty !== null)<option value="">{{ __($empty) }}</option>@endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($rows !== null)
        <textarea rows="{{ $rows }}" {{ $shared }}>{{ $current }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ $current }}" {{ $shared }}>
    @endif
    @if ($fieldErrors !== [])<span class="admin-field-error" id="{{ $id }}-error">{{ $fieldErrors[0] }}</span>@endif
</label>
