{{--
    A closed group of optional fields. It opens by itself when one of its fields
    has an error. "fields" are the field names inside (patterns such as items.* work).
--}}
@props(['title', 'fields' => [], 'hint' => null, 'open' => false, 'count' => null, 'grid' => true])
@aware(['part' => null])
@php
    $hasError = old('_form') == $part && collect($errors->keys())->contains(fn (string $key): bool => \Illuminate\Support\Str::is([...$fields, ...array_map(fn (string $field): string => $field.'.*', $fields)], $key));
    $total = $count ?? count($fields);
@endphp
<details {{ $attributes->class(['admin-group']) }} @if ($open || $hasError) open @endif>
    <summary><strong>{{ __($title) }}</strong>@if ($hint) <span>{{ __($hint) }}</span>@endif @if ($total > 0)<i>{{ $total }}</i>@endif</summary>
    <div @class(['admin-group-body', 'stu-form-grid' => $grid])>{{ $slot }}</div>
</details>
