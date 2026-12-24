<div class="stu-form-grid">
    <x-admin.form.field name="name" label="Name" :value="$affiliate->name ?? null" maxlength="150" required />
    <x-admin.form.field name="email" type="email" label="Email" :value="$affiliate->email ?? null" maxlength="255" required />
    <x-admin.form.field name="phone" type="tel" label="Phone" :value="$affiliate->phone ?? null" maxlength="32" />
    <x-admin.form.field name="organization_name" label="Organization" :value="$affiliate->organization_name ?? null" maxlength="150" />
</div>
<x-admin.form.group title="More options" :fields="['referral_code', 'website_url', 'country_id', 'status', 'notes']">
    <x-admin.form.field name="referral_code" label="Referral code" :value="$affiliate->referral_code ?? null" maxlength="64" auto="made from the name" />
    <x-admin.form.field name="status" label="Status" :value="$affiliate->status ?? \App\Models\Affiliate::STATUS_PENDING" :options="collect($statuses)->mapWithKeys(fn ($status) => [$status => __(ucfirst($status))])" />
    <x-admin.form.field name="website_url" type="url" label="Website" :value="$affiliate->website_url ?? null" maxlength="2048" auto="https://" />
    <x-admin.form.field name="country_id" label="Country" :value="isset($affiliate) ? $affiliate->country_id : $countries->firstWhere('iso2', 'BD')?->id" :options="$countries->pluck('name', 'id')" empty="Not specified" />
    <x-admin.form.field name="notes" label="Internal notes" :value="$affiliate->notes ?? null" rows="4" maxlength="5000" full />
</x-admin.form.group>
<x-admin.form.actions :cancel="route('admin.affiliates.index')" />
