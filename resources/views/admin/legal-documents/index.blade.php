@extends('layouts.admin')
@section('title', 'Legal Documents')
@section('content')
<x-admin.page-header title="Legal Documents" description="Originals are stored privately. Only the owner can verify, approve, and publish company credentials." icon="L" eyebrow="Website CMS" />
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->has('document'))<div class="egh-alert is-error" role="alert">{{ $errors->first('document') }}</div>@endif

<div class="egh-card">
    <h2>Upload original government document (private)</h2>
    <p>This file is never public. Do not upload the original into the Media Library.</p>
    <x-admin.form :action="route('admin.legal-documents.store')" class="is-plain">
        @include('admin.legal-documents._fields', ['document' => null])
    </x-admin.form>
</div>

<div class="egh-card admin-table-card">
    <h2>Documents and approvals</h2>
    <table class="stu-table">
        <thead><tr><th>Document</th><th>Verification</th><th>Publication</th><th>Expiry</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($documents as $document)
            <tr>
                <td><strong>{{ $document->title }}</strong><p>{{ $types[$document->document_type] ?? $document->document_type }} · {{ $document->issuer }}</p><p>Reference: {{ $document->reference_number ?: '—' }}</p></td>
                <td>{{ ucfirst($document->verification_status) }}@if($document->approved_at)<p>Approved {{ $document->approved_at->format('Y-m-d') }}</p>@endif</td>
                <td>{{ ucfirst($document->publication_status) }}</td>
                <td>{{ $document->expires_at?->format('Y-m-d') ?? 'Not stated' }}@if($document->expires_at && $document->expires_at->isBefore(today()))<strong>Expired</strong>@elseif($document->expires_at && $document->expires_at->lte(today()->addDays(30)))<strong>Renewal due soon</strong>@endif</td>
                <td>
                    @role('super-admin')<p><a href="{{ route('admin.legal-documents.original', $document) }}">Download original (owner-only)</a></p>@endrole
                    @if($document->public_copy_path)<p><a href="{{ route('admin.legal-documents.redacted', $document) }}">Review redacted copy (private)</a></p>@endif
                    <details class="admin-group" @if(old('_form') === 'document-'.$document->id) open @endif><summary><strong>{{ __('Edit') }}</strong></summary><div class="admin-group-body">
                    <x-admin.form :action="route('admin.legal-documents.update', $document)" method="PATCH" :part="'document-'.$document->id" class="is-plain">
                        @include('admin.legal-documents._fields', ['document' => $document])
                    </x-admin.form></div></details>
                    @role('super-admin')
                    @if(!$document->approved_at)
                        <form method="POST" action="{{ route('admin.legal-documents.approve', $document) }}">
                            @csrf
                            <label><input type="checkbox" name="confirm_official_source" value="1" required> I verified the issuing authority and the details.</label>
                            @if($document->public_copy_path)
                                <label><input type="checkbox" name="confirm_redacted_copy" value="1" required> I inspected the redacted PDF, including embedded text, metadata, QR codes and signatures; it reveals no private information.</label>
                            @endif
                            <button class="egh-button" type="submit">Owner approve (does not publish)</button>
                        </form>
                    @endif
                    @if($document->publication_status === 'published')
                        <form method="POST" action="{{ route('admin.legal-documents.unpublish', $document) }}">@csrf<button class="egh-button danger" type="submit">Unpublish</button></form>
                    @elseif($document->approved_at)
                        <form method="POST" action="{{ route('admin.legal-documents.publish', $document) }}">@csrf<button class="egh-button" type="submit">Publish approved metadata</button></form>
                    @endif
                    @endrole
                </td>
            </tr>
        @empty
            <tr><td colspan="5">No legal documents uploaded. The public legal-document list will be empty.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $documents->links() }}
</div>
@endsection
