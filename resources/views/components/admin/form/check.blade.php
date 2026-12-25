{{-- A yes/no field. The hidden zero makes "off" reach the server and survive a validation error. --}}
@props(['name', 'label', 'checked' => false, 'hint' => null])
@aware(['part' => null])
<label class="stu-full admin-check">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked((bool) (old('_form') == $part ? old($name, $checked) : $checked)) {{ $attributes }}>
    <span>{{ __($label) }}@if ($hint) <small>{{ __($hint) }}</small>@endif</span>
</label>
