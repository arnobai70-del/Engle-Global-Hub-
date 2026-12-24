@extends('layouts.admin')
@section('title', __('Website pages'))
@section('content')
<x-admin.page-header :title="__('Website pages')" :description="__('Change the texts, photos, buttons and sections of every page of the website.')" icon="W" :eyebrow="__('Website')" />
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@foreach($groups as $group => $pages)
    <section class="egh-card">
        <h2>{{ __($group) }}</h2>
        <ul class="admin-page-list">
            @foreach($pages as $page)
                <li>
                    <strong>{{ __($page['label']) }}</strong>
                    @if($drafts->has($page['key']))<span class="admin-status-badge">{{ __('Draft waiting') }}</span>@endif
                    <span class="admin-row-actions">
                        @if($page['url'] && $page['route'] !== null)<a class="admin-action-link" href="{{ $page['url'] }}" target="_blank" rel="noopener">{{ __('View') }}</a>@endif
                        @can('content.manage')<a class="admin-action-link" href="{{ route('admin.pages.edit', $page['key']) }}" aria-label="{{ __('Edit') }}: {{ __($page['label']) }}">{{ __('Edit') }}</a>@endcan
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
@endforeach
@endsection
