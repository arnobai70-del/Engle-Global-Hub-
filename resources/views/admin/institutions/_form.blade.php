<div class="stu-form-grid">
    <x-admin.form.field name="name" label="Name" :value="$institution->name ?? null" maxlength="200" required full />
    <x-admin.form.field name="country_id" label="Country" :value="$institution->country_id ?? null" :options="$countries->pluck('name', 'id')" empty="Not specified" />
    <x-admin.form.field name="website_url" type="url" label="Website" :value="$institution->website_url ?? null" maxlength="2048" auto="https://" />
    <x-admin.form.photo name="logo" idName="logo_media_id" label="Logo" hint="Shown in the partner strip once the institution is publicly listed" :currentId="$institution->logo_media_id ?? null" removable />
</div>
<x-admin.form.group title="More options" :fields="['email', 'phone', 'registration_number', 'status', 'address', 'notes']">
    <x-admin.form.field name="email" type="email" label="Email" :value="$institution->email ?? null" maxlength="255" />
    <x-admin.form.field name="phone" type="tel" label="Phone" :value="$institution->phone ?? null" maxlength="32" />
    <x-admin.form.field name="registration_number" label="Registration number" :value="$institution->registration_number ?? null" maxlength="100" />
    <x-admin.form.field name="status" label="Status" :value="$institution->status ?? \App\Models\Institution::STATUS_ACTIVE" :options="collect($statuses)->mapWithKeys(fn ($status) => [$status => __(ucfirst($status))])" />
    <x-admin.form.field name="address" label="Address" :value="$institution->address ?? null" rows="2" maxlength="500" full />
    <x-admin.form.field name="notes" label="Internal notes" :value="$institution->notes ?? null" rows="4" maxlength="5000" full />
</x-admin.form.group>
@can('content.approve')
<x-admin.form.group title="Publishing" hint="Owner only" :fields="['is_public']" :open="! empty($institution->is_public)">
    <x-admin.form.check name="is_public" label="Show on the public Institutions page" :checked="$institution->is_public ?? false" hint="Tick only after checking the name, country and website against the institution's official site. Only the name, country, website and active courses with open intakes are shown publicly; email, phone, registration number and notes stay private. Listing an institution does not state a partnership." />
    @if(! empty($institution->publicly_verified_at))<p class="stu-muted">{{ __('Verified for public listing on :date.', ['date' => $institution->publicly_verified_at->format('d M Y')]) }}</p>@endif
</x-admin.form.group>
@endcan
<x-admin.form.actions :cancel="route('admin.institutions.index')" />
