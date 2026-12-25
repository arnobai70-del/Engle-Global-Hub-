@extends('layouts.admin')
@section('title', __('Contact Directory'))
@section('content')
<x-admin.page-header :title="__('Contact Directory')" :description="__('Up to ten phone numbers and one 24/7 IP calling number. Public, active numbers appear on the Support page.')" icon="C" :eyebrow="__('Website')" />
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
<div class="egh-card"><p>{{ __('Phone numbers: :count of :max', ['count' => $phoneCount, 'max' => \App\Models\ContactDirectoryEntry::MAX_PHONES]) }} · {{ __('24/7 IP line: :count of 1', ['count' => $ipCount]) }}. {{ __('Enter only numbers the business actually operates.') }}</p>
@forelse($entries as $entry)
<details class="admin-group" @if(old('_form') === 'contact-'.$entry->id) open @endif>
    <summary><strong>{{ $entry->label }}</strong> <span>{{ $entry->phone }} · {{ $entry->kind === 'ip_24x7' ? __('24/7 IP calling') : __('Phone') }} · {{ $entry->is_active ? __('Active') : __('Inactive') }}, {{ $entry->is_public ? __('public') : __('internal') }}</span></summary>
    @can('content.manage')
    <div class="admin-group-body">
        <x-admin.form :action="route('admin.contact-directory.update', $entry)" method="PATCH" :part="'contact-'.$entry->id" class="is-plain">
            @include('admin.contact-directory._fields', ['entry' => $entry])
        </x-admin.form>
        <form method="POST" action="{{ route('admin.contact-directory.destroy', $entry) }}" onsubmit="return confirm(@js(__('Remove this number?')))">@csrf @method('DELETE')<button class="egh-button danger">{{ __('Remove') }}</button></form>
    </div>
    @endcan
</details>
@empty<p>{{ __('No numbers yet.') }}</p>@endforelse
</div>
@can('content.manage')
<div class="egh-card"><h2>{{ __('Add number') }}</h2>
<x-admin.form :action="route('admin.contact-directory.store')" class="is-plain">
    @include('admin.contact-directory._fields', ['entry' => null])
</x-admin.form></div>
@endcan
@endsection
