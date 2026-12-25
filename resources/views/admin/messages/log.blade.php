@extends('layouts.admin')
@section('title', __('Delivery log'))
@section('content')
<x-admin.page-header :title="__('Delivery log')" :description="__('SMS and WhatsApp updates. Numbers are masked and message texts are not stored.')" icon="M" :eyebrow="__('Customer updates')"><a class="egh-button secondary" href="{{ route('admin.messages.index') }}">{{ __('Settings') }}</a></x-admin.page-header>
<div class="egh-card stu-filter"><a class="egh-button {{ $status === '' ? '' : 'secondary' }}" href="{{ route('admin.messages.log') }}">{{ __('All') }}</a>@foreach(\App\Models\MessageDelivery::STATUSES as $value => $label) <a class="egh-button {{ $status === $value ? '' : 'secondary' }}" href="{{ route('admin.messages.log', ['status' => $value]) }}">{{ __($label) }}</a>@endforeach</div>
<div class="egh-card admin-table-card"><table class="stu-table"><thead><tr><th>{{ __('Time') }}</th><th>{{ __('Update') }}</th><th>{{ __('Channel') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Status') }}</th></tr></thead><tbody>
@forelse($deliveries as $delivery)<tr><td>{{ \App\Models\BackupRun::officeTime($delivery->created_at) }}</td><td>{{ __(config('messaging.events.'.$delivery->event.'.label', $delivery->event)) }}<br><span class="stu-muted">{{ $delivery->about }}</span></td><td>{{ \App\Models\MessageDelivery::CHANNELS[$delivery->channel] ?? $delivery->channel }}</td><td>{{ $delivery->recipient }}</td><td>{{ __($delivery->statusLabel()) }}@if($delivery->error)<br><span class="stu-muted">{{ __($delivery->error) }}</span>@endif</td></tr>@empty<tr><td colspan="5">{{ __('Nothing here yet.') }}</td></tr>@endforelse
</tbody></table></div>@if($deliveries->hasPages())<div class="admin-pagination">{{ $deliveries->links() }}</div>@endif
@endsection
