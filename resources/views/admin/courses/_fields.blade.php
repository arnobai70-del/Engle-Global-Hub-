<div class="stu-form-grid">
    <x-admin.form.field name="institution_id" label="Institution" :value="$course?->institution_id" :options="$institutions->pluck('name', 'id')" required />
    <x-admin.form.field name="name" label="Course name" :value="$course?->name" maxlength="200" required />
    <x-admin.form.field name="study_level" label="Study level" :value="$course?->study_level" :options="array_map('__', $levels)" empty="Not specified" />
    <x-admin.form.field name="tuition_fee_myr" type="number" min="1" step="1" label="Yearly tuition (MYR)" hint="As published by the institution; used for the budget filter" :value="$course?->tuition_fee_myr" />
</div>
<x-admin.form.group title="More options" :fields="['subject', 'duration_months', 'tuition_note', 'source_url', 'is_active']">
    <x-admin.form.field name="subject" label="Subject area" :value="$course?->subject" maxlength="80" list="course-subjects" auto="For example: Business, Computing, Engineering" />
    <datalist id="course-subjects">@foreach(\App\Models\Course::query()->whereNotNull('subject')->distinct()->orderBy('subject')->pluck('subject') as $subject)<option value="{{ $subject }}">@endforeach</datalist>
    <x-admin.form.field name="duration_months" type="number" min="1" max="120" label="Duration (months)" :value="$course?->duration_months" />
    <x-admin.form.field name="tuition_note" label="Tuition note" hint="As published by the institution" :value="$course?->tuition_note" maxlength="300" full />
    <x-admin.form.field name="source_url" type="url" label="Source link (institution page)" :value="$course?->source_url" maxlength="2048" auto="https://" full />
    <x-admin.form.check name="is_active" label="Active" :checked="$course?->is_active ?? true" />
</x-admin.form.group>
<x-admin.form.actions />
