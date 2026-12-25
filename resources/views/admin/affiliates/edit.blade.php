@extends('layouts.admin')
@section('title', __('Edit Affiliate'))
@section('content')
<x-admin.page-header :title="__('Edit').' '.$affiliate->name" :description="__('Update this operational affiliate profile.')" icon="A" :eyebrow="__('Business profiles')" />
<div class="egh-card">
<x-admin.form :action="route('admin.affiliates.update', $affiliate)" method="PATCH" class="is-plain">
@include('admin.affiliates._form')
</x-admin.form></div>
@endsection
