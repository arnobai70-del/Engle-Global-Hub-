{{-- Fields of a hotel / restaurant / experience listing. @var \App\Models\DestinationListing|null $listing --}}
<div class="stu-form-grid">
    <x-admin.form.field name="type" label="Type" :value="$listing?->type" :options="['hotel' => __('Hotel (Where to stay)'), 'restaurant' => __('Restaurant (Where to eat)'), 'experience' => __('Experience (Things to do)')]" required />
    <x-admin.form.field name="name" label="Name" :value="$listing?->name" maxlength="150" required />
    <x-admin.form.field name="area" label="Area" :value="$listing?->area" maxlength="150" auto="For example: Kolatoli" />
    <x-admin.form.field name="website_url" type="url" label="Official website" :value="$listing?->website_url" maxlength="2048" auto="https://" />
</div>
<x-admin.form.group title="More options" :fields="['price_range', 'description', 'map_url', 'sort_order']">
    <x-admin.form.field name="price_range" label="Price range" :value="$listing?->price_range" :options="\App\Models\DestinationListing::PRICE_RANGES" empty="Not shown" />
    <x-admin.form.field name="map_url" type="url" label="Map link (Google Maps or OpenStreetMap)" :value="$listing?->map_url" maxlength="2048" />
    <x-admin.form.field name="description" label="Short description" :value="$listing?->description" rows="3" maxlength="2000" full />
    <x-admin.form.field name="sort_order" type="number" label="Display order" :value="$listing?->sort_order ?? 0" min="0" max="65535" required />
</x-admin.form.group>
<x-admin.form.actions :published="(bool) $listing?->is_published" />
