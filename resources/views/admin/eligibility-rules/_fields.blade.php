<div class="stu-form-grid">
    <x-admin.form.field name="study_level" label="Course level shown to the student" :value="$rule?->study_level" :options="array_map('__', $levels)" required />
    <x-admin.form.field name="min_gpa" type="number" step="0.01" min="0" max="5" label="Minimum result (GPA/CGPA, on the scale of that qualification)" :value="$rule?->min_gpa" auto="Empty = no minimum" />
    <fieldset class="stu-full"><legend>{{ __('Applies to students whose highest qualification is') }}</legend>@foreach($qualifications as $value => $label)<label class="admin-inline-check"><input type="checkbox" name="qualifications[]" value="{{ $value }}" @checked(in_array($value, old('qualifications', $rule?->qualifications ?? []), true))> {{ __($label) }}</label>@endforeach @error('qualifications')<span class="admin-field-error">{{ $message }}</span>@enderror</fieldset>
    <x-admin.form.field name="min_english" type="number" step="0.5" min="0" max="9" label="Minimum English score (IELTS band or equivalent)" :value="$rule?->min_english" auto="Empty = no English test needed" />
    <x-admin.form.field name="max_gap_years" type="number" min="0" max="30" label="Maximum years since last study" :value="$rule?->max_gap_years" auto="Empty = any gap" />
</div>
<x-admin.form.group title="More options" :fields="['note_en', 'note_bn', 'sort_order', 'is_active']">
    <x-admin.form.field name="note_en" label="Note shown with the result" :value="$rule?->note_en" maxlength="300" auto="For example: most institutions also ask for an interview." full />
    <x-admin.form.field name="note_bn" label="Note in Bengali" :value="$rule?->note_bn" maxlength="300" bn full />
    <x-admin.form.field name="sort_order" type="number" min="0" max="65535" label="Display order" :value="$rule?->sort_order ?? 10" required />
    <x-admin.form.check name="is_active" label="Active" :checked="$rule?->is_active ?? true" />
</x-admin.form.group>
<x-admin.form.actions />
