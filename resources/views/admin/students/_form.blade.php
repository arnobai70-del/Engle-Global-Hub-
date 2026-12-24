<div class="stu-form-grid">
    <x-admin.form.field name="first_name" label="First name" :value="$student->first_name ?? null" maxlength="100" required />
    <x-admin.form.field name="last_name" label="Last name" :value="$student->last_name ?? null" maxlength="100" required />
    <x-admin.form.field name="email" type="email" label="Email" :value="$student->email ?? null" maxlength="255" required />
    <x-admin.form.field name="phone" type="tel" label="Phone" :value="$student->phone ?? null" maxlength="32" />
</div>
<x-admin.form.group title="More options" :fields="['reference_code', 'date_of_birth', 'country_id', 'status', 'notes']">
    <x-admin.form.field name="reference_code" label="Reference code" :value="$student->reference_code ?? null" maxlength="64" auto="Filled in by the system" />
    <x-admin.form.field name="date_of_birth" type="date" label="Date of birth" :value="isset($student) ? $student->date_of_birth?->format('Y-m-d') : null" min="1900-01-01" max="{{ now()->format('Y-m-d') }}" />
    <x-admin.form.field name="country_id" label="Country" :value="isset($student) ? $student->country_id : $countries->firstWhere('iso2', 'BD')?->id" :options="$countries->pluck('name', 'id')" empty="Not specified" />
    <x-admin.form.field name="status" label="Status" :value="$student->status ?? \App\Models\Student::STATUS_ACTIVE" :options="collect($statuses)->mapWithKeys(fn ($status) => [$status => __(ucfirst($status))])" />
    <x-admin.form.field name="notes" label="Private admin notes" :value="$student->notes ?? null" rows="4" maxlength="5000" full />
</x-admin.form.group>
<x-admin.form.actions :cancel="route('admin.students.index')" />
