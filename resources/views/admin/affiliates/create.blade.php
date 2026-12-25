@extends('layouts.admin')
@section('title', __('Create Affiliate'))
@section('content')
<x-admin.page-header :title="__('Create Affiliate')" :description="__('Create an operational affiliate contact profile.')" icon="A" :eyebrow="__('Business profiles')" />
<div class="egh-card"><p>{{ __('This profile does not create commission, balance, payout, or referral transaction records.') }}</p>
<x-admin.form :action="route('admin.affiliates.store')" class="is-plain">
@include('admin.affiliates._form')
</x-admin.form></div>
@endsection
