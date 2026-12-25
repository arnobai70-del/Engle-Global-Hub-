@extends('layouts.admin')
@section('title', __('Rewards'))
@section('content')
<x-admin.page-header :title="__('Rewards')" :description="__('Loyalty programmes stay hidden until their terms and earning rules are written and published. Points carry no cash value unless the terms say so.')" icon="R" :eyebrow="__('Website')" />
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@foreach($programs as $program)
@php($part = 'program-'.$program->id)
<details class="egh-card admin-group" @if(old('_form') === $part || $errors->has('terms') && ! old('_form') || $programs->count() === 1) open @endif>
<summary><strong>{{ $program->name }}</strong> <span>{{ $program->is_published ? __('Published') : __('Unpublished') }} · {{ __(':count ledger entries', ['count' => $program->transactions_count]) }}</span></summary>
<div class="admin-group-body">
<x-admin.form :action="route('admin.rewards.update', $program)" method="PATCH" :part="$part" class="is-plain">
<div class="stu-form-grid">
<x-admin.form.field name="name" label="Name" :value="$program->name" maxlength="150" required full />
<x-admin.form.field name="earning_rules" label="Earning rules" hint="Needed before publishing" :value="$program->earning_rules" rows="3" maxlength="5000" full />
<x-admin.form.field name="terms" label="Terms and conditions" hint="Needed before publishing" :value="$program->terms" rows="5" maxlength="10000" full />
</div>
<x-admin.form.group title="More options" :fields="['description', 'starts_on', 'ends_on', 'points_expire_after_days', 'slug']">
<x-admin.form.field name="description" label="Description" :value="$program->description" rows="2" maxlength="1000" full />
<x-admin.form.field name="starts_on" type="date" label="Starts" :value="$program->starts_on?->format('Y-m-d')" />
<x-admin.form.field name="ends_on" type="date" label="Ends" :value="$program->ends_on?->format('Y-m-d')" />
<x-admin.form.field name="points_expire_after_days" type="number" min="1" label="Points expire after (days)" :value="$program->points_expire_after_days" />
<x-admin.form.field name="slug" label="Web address" :value="$program->slug" maxlength="160" auto="made from the name" />
</x-admin.form.group>
<x-admin.form.actions :published="(bool) $program->is_published" />
</x-admin.form>
</div></details>
@endforeach
<div class="egh-card"><h2>{{ __('New programme') }}</h2>
<x-admin.form :action="route('admin.rewards.store')" part="new-program" class="is-plain">
<div class="stu-form-grid">
<x-admin.form.field name="name" label="Name" maxlength="150" required full />
<x-admin.form.field name="description" label="Description" rows="2" maxlength="1000" full />
</div>
<x-admin.form.actions save="Create (unpublished)" />
</x-admin.form></div>
@if($programs->where('is_published', true)->isNotEmpty())
<div class="egh-card"><h2>{{ __('Award or deduct points') }}</h2>
<x-admin.form :action="route('admin.rewards.adjust')" part="points" class="is-plain">
<div class="stu-form-grid">
<x-admin.form.field name="reward_program_id" label="Programme" :options="$programs->where('is_published', true)->pluck('name', 'id')" required />
<x-admin.form.field name="customer_email" type="email" label="Customer email" required />
<x-admin.form.field name="points" type="number" label="Points" hint="A minus number deducts points" required />
<x-admin.form.field name="reason" label="Reason" maxlength="200" required />
</div>
<x-admin.form.actions save="Record" />
</x-admin.form></div>
@endif
<div class="egh-card admin-table-card"><h2>{{ __('Recent ledger entries') }}</h2><table class="stu-table"><thead><tr><th>{{ __('When') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Programme') }}</th><th>{{ __('Points') }}</th><th>{{ __('Reason') }}</th><th>{{ __('By') }}</th></tr></thead><tbody>
@forelse($recent as $entry)<tr><td>{{ $entry->created_at->format('Y-m-d') }}</td><td>{{ $entry->user?->email }}</td><td>{{ $entry->program?->name }}</td><td>{{ $entry->points }}</td><td>{{ $entry->reason }}</td><td>{{ $entry->createdBy?->name }}</td></tr>@empty<tr><td colspan="6">{{ __('No entries.') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
