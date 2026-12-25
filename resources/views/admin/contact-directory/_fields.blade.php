{{-- @var \App\Models\ContactDirectoryEntry|null $entry --}}
<div class="stu-form-grid">
    @unless($entry)<x-admin.form.field name="kind" label="Type" :options="['phone' => __('Phone number'), 'ip_24x7' => __('24/7 IP calling number')]" required />@endunless
    <x-admin.form.field name="label" label="Label" :value="$entry?->label" maxlength="80" auto="For example: Student visa desk" required />
    <x-admin.form.field name="phone" type="tel" label="Number" :value="$entry?->phone" maxlength="32" required />
    <x-admin.form.check name="is_public" label="Show publicly" hint="On the Support page" :checked="$entry?->is_public ?? false" />
</div>
<x-admin.form.group title="More options" :fields="['contact_name', 'department', 'availability', 'sort_order', 'is_active']">
    <x-admin.form.field name="contact_name" label="Contact name" :value="$entry?->contact_name" maxlength="120" />
    <x-admin.form.field name="department" label="Department" :value="$entry?->department" maxlength="120" />
    <x-admin.form.field name="availability" label="Availability" :value="$entry?->availability" maxlength="120" auto="For example: Sun–Thu 10am–6pm" />
    <x-admin.form.field name="sort_order" type="number" min="0" label="Display order" :value="$entry?->sort_order ?? $entries->max('sort_order') + 1" required />
    <x-admin.form.check name="is_active" label="Active" :checked="$entry?->is_active ?? true" />
</x-admin.form.group>
<x-admin.form.actions />
