<div class="stu-form-grid">
    <x-admin.form.field name="name" label="Name" :value="$agent->name ?? null" maxlength="150" required />
    <x-admin.form.field name="email" type="email" label="Email" :value="$agent->email ?? null" maxlength="255" required />
    <x-admin.form.field name="phone" type="tel" label="Phone" :value="$agent->phone ?? null" maxlength="32" />
    <x-admin.form.field name="company_name" label="Company" :value="$agent->company_name ?? null" maxlength="150" />
</div>
@php $isExisting = isset($agent) && $agent->exists; @endphp
@if($isExisting)
    <x-admin.form.field name="status" label="Status" :value="$agent->status ?? \App\Models\Agent::STATUS_PENDING" :options="collect($statuses)->mapWithKeys(fn ($status) => [$status => __(ucfirst($status))])" />
@endif
<x-admin.form.group title="More options" :fields="['partner_type', 'website_url', 'registration_number', 'country_id', 'status', 'notes']">
    <x-admin.form.field name="partner_type" label="Partner type" :value="$agent->partner_type ?? \App\Models\Agent::TYPE_AGENT" :options="array_map('__', \App\Models\Agent::TYPES)" />
@if(! $isExisting)
    <x-admin.form.field name="status" label="Status" :value="$agent->status ?? \App\Models\Agent::STATUS_PENDING" :options="collect($statuses)->mapWithKeys(fn ($status) => [$status => __(ucfirst($status))])" />
@endif
    <x-admin.form.field name="website_url" type="url" label="Website" :value="$agent->website_url ?? null" maxlength="2048" auto="https://" />
    <x-admin.form.field name="registration_number" label="Registration number" :value="$agent->registration_number ?? null" maxlength="100" />
    <x-admin.form.field name="country_id" label="Country" :value="isset($agent) ? $agent->country_id : $countries->firstWhere('iso2', 'BD')?->id" :options="$countries->pluck('name', 'id')" empty="Not specified" />
    <x-admin.form.field name="notes" label="Internal notes" :value="$agent->notes ?? null" rows="4" maxlength="5000" full />
</x-admin.form.group>
<x-admin.form.actions :cancel="route('admin.agents.index')" />
