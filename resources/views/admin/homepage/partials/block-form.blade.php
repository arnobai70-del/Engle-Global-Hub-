@php($metaValue = $block?->meta ? json_encode($block->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '')
<div class="stu-form-grid">
    <x-admin.form.field name="section" label="Section" :value="$block?->section ?? 'footer_link'" :options="array_map('__', $sections)" required />
    <x-admin.form.field name="title" label="Title" :value="$block?->title" maxlength="255" />
    <x-admin.form.field name="url" label="Link" :value="$block?->url" maxlength="500" auto="/study-in-malaysia or https://…" full />
</div>
<x-admin.form.group title="More options" :fields="['subtitle', 'cta_label', 'body', 'icon', 'sort_order', 'image', 'image_url', 'image_alt', 'key', 'meta']">
    <x-admin.form.field name="subtitle" label="Subtitle" :value="$block?->subtitle" maxlength="255" />
    <x-admin.form.field name="cta_label" label="Button text" :value="$block?->cta_label" maxlength="120" />
    <x-admin.form.field name="body" label="Text" :value="$block?->body" rows="3" maxlength="5000" full />
    <x-admin.form.photo name="image" :current="app(\App\Services\HomepageContentService::class)->mediaUrl($block?->image_path)" />
    <x-admin.form.field name="image_alt" label="Photo description" :value="$block?->image_alt" maxlength="255" auto="Filled in from the title" />
    <x-admin.form.field name="image_url" type="url" label="Or a photo address" maxlength="500" auto="https://" />
    <x-admin.form.field name="icon" label="Icon" :value="$block?->icon" :options="collect(['plane', 'hotel', 'globe', 'document', 'briefcase', 'gift', 'train', 'bus', 'car', 'shield', 'star', 'user', 'check', 'card', 'headset', 'lock', 'list'])->mapWithKeys(fn ($icon) => [$icon => str($icon)->headline()])" empty="Default" />
    <x-admin.form.field name="sort_order" type="number" min="0" label="Display order" :value="$block?->sort_order ?? 0" required />
    <x-admin.form.field name="key" label="Key" :value="$block?->key" maxlength="120" auto="made from the title" />
    <x-admin.form.field name="meta" label="Extra data (JSON)" hint='For example {"badge":"Flights","feature":"flights"}' :value="$metaValue" rows="3" maxlength="10000" full />
</x-admin.form.group>
<x-admin.form.check name="is_active" label="Shown on the website" :checked="$block?->is_active ?? true" />
<x-admin.form.actions />
