@extends('layouts.admin')
@section('title', $member->exists ? __('Edit Team Member') : __('Add Team Member'))
@section('content')
<x-admin.page-header :title="$member->exists ? __('Edit Team Member') : __('Add Team Member')" :description="__('Publish only after the owner has verified the details.')" icon="T" :eyebrow="__('Website')"><a class="egh-button secondary" href="{{ route('admin.team-members.index') }}">{{ __('Back') }}</a></x-admin.page-header>
<x-admin.form :action="$member->exists ? route('admin.team-members.update', $member) : route('admin.team-members.store')" :method="$member->exists ? 'PATCH' : 'POST'">
<div class="stu-form-grid">
<x-admin.form.field name="name" label="Name" :value="$member->name" maxlength="150" required />
<x-admin.form.field name="role_title" label="Role / designation" :value="$member->role_title" maxlength="150" required />
<x-admin.form.photo name="photo" hint="JPG, PNG or WebP, at most 2 MB" :current="$member->photo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($member->photo_path) : null" removable />
</div>
<x-admin.form.group title="More options" :fields="['bio', 'sort_order']">
<x-admin.form.field name="bio" label="Short biography" :value="$member->bio" rows="4" maxlength="3000" full />
<x-admin.form.field name="sort_order" type="number" min="0" label="Display order" :value="$member->sort_order" required />
</x-admin.form.group>
<p class="stu-muted">{{ __('Draft members never appear on About Us. Publish only after confirming the name, title and photo with the person. Without a photo, the first letter of the name is shown.') }}</p>
<x-admin.form.actions :published="(bool) $member->is_published" />
</x-admin.form>
@if($member->exists)
<form method="POST" action="{{ route('admin.team-members.destroy', $member) }}" class="admin-danger-zone" onsubmit="return confirm(@js(__('Delete this team member?')))">@csrf @method('DELETE')<button class="egh-button danger">{{ __('Delete') }}</button></form>
@endif
@endsection
