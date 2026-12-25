{{-- @var \App\Models\LegalDocument|null $document --}}
<div class="stu-form-grid">
    <x-admin.form.field name="title" label="Document title" :value="$document?->title" maxlength="180" required />
    <x-admin.form.field name="document_type" label="Type" :value="$document?->document_type" :options="array_map('__', $types)" empty="Select type" required />
    <x-admin.form.field name="issuer" label="Issuing authority" :value="$document?->issuer" maxlength="180" required />
    @unless($document)
    <label @class(['stu-full', 'has-error' => old('_form') === null && $errors->has('original_pdf')])><span class="admin-label">{{ __('Original PDF, at most 8 MB') }}<em>{{ __('required') }}</em></span><input type="file" name="original_pdf" accept="application/pdf,.pdf" required>@if(old('_form') === null) @error('original_pdf')<span class="admin-field-error">{{ $message }}</span>@enderror @endif</label>
    @endunless
</div>
<x-admin.form.group title="More options" :fields="$document ? ['reference_number', 'issued_at', 'expires_at', 'redacted_pdf'] : ['reference_number', 'issued_at', 'expires_at']">
    <x-admin.form.field name="reference_number" label="Registration / licence number" :value="$document?->reference_number" maxlength="120" full />
    <x-admin.form.field name="issued_at" type="date" label="Issue date" :value="$document?->issued_at?->format('Y-m-d')" />
    <x-admin.form.field name="expires_at" type="date" label="Expiry date" :value="$document?->expires_at?->format('Y-m-d')" />
    @if($document)
    <label class="stu-full"><span class="admin-label">{{ __('Separately redacted PDF for the public, at most 8 MB') }}</span><input type="file" name="redacted_pdf" accept="application/pdf,.pdf"></label>
    @if($document->public_copy_path)<label class="stu-full admin-check"><input type="checkbox" name="remove_redacted_copy" value="1"> <span>{{ __('Remove public copy') }}</span></label>@endif
    @endif
</x-admin.form.group>
<x-admin.form.actions :save="$document ? 'Save revisions (resets approval)' : 'Save as private draft'" />
