<input type="hidden" name="section" value="footer_link">
<div class="stu-form-grid">
    <x-admin.form.field name="title" label="Title" :value="$block?->title" maxlength="255" required />
    <x-admin.form.field name="url" label="Link" :value="$block?->url" maxlength="500" auto="/study-in-malaysia or https://…" required />
    <x-admin.form.field name="sort_order" type="number" min="0" label="Display order" :value="$block?->sort_order ?? 0" required />
</div>
<x-admin.form.check name="is_active" label="Shown on the website" :checked="$block?->is_active ?? true" />
<x-admin.form.actions />
