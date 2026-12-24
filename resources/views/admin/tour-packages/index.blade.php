@extends('layouts.admin')
@section('title', __('Tour packages'))
@section('content')
<x-admin.page-header :title="__('Tour packages')" :description="__('Packages with a price and a day-by-day plan. Only published packages are on the website.')" icon="T" :eyebrow="__('Travel')">@can('tour-packages.manage')<a class="egh-button" href="{{ route('admin.tour-packages.create') }}">{{ __('Add package') }}</a>@endcan</x-admin.page-header>
@error('quick')<div class="egh-alert is-error" role="alert">{{ $message }}</div>@enderror
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
<form method="GET" class="egh-card stu-filter"><input name="search" value="{{ $search }}" placeholder="{{ __('Package or destination') }}" aria-label="{{ __('Package or destination') }}"><button class="egh-button">{{ __('Filter') }}</button></form>
<div class="egh-card admin-table-card"><table class="stu-table"><thead><tr><th>{{ __('Package') }}</th><th>{{ __('Destination') }}</th><th>{{ __('Length') }}</th><th>{{ __('Price per adult') }}</th><th>{{ __('Enquiries') }}</th><th>{{ __('Status') }}</th><th>{{ __('Action') }}</th></tr></thead><tbody>
@forelse($packages as $package)<tr><td>{{ $package->title }}</td><td>{{ $package->destination }}</td><td>{{ $package->lengthLabel() }}</td><td>{{ \App\Models\TourPackage::priceLabel($package->price_adult) ?? '—' }}</td><td>{{ $package->enquiries_count }}</td><td>{{ $package->is_published ? __('Published') : __('Draft') }}</td><td>
@can('tour-packages.manage')<a class="stu-link" href="{{ route('admin.tour-packages.edit', $package) }}">{{ __('Edit') }}</a> · @endcan<a class="stu-link" href="{{ $package->is_published ? route('tour-packages.show', $package->slug) : route('admin.tour-packages.preview', $package) }}" target="_blank" rel="noopener">{{ $package->is_published ? __('View') : __('Preview') }}</a><x-admin.quick-edit type="tour-package" :record="$package" /></td></tr>@empty<tr><td colspan="7">{{ __('No tour packages yet.') }}</td></tr>@endforelse
</tbody></table></div>@if($packages->hasPages())<div class="admin-pagination">{{ $packages->links() }}</div>@endif
@endsection
