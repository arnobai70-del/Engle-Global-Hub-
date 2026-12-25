@extends('layouts.admin')
@section('title', __('Edit Institution'))
@section('content')
<x-admin.page-header :title="__('Edit').' '.$institution->name" :description="__('Update this education institution contact profile.')" icon="I" :eyebrow="__('Business profiles')" />
<div class="egh-card">
<x-admin.form :action="route('admin.institutions.update', $institution)" method="PATCH" class="is-plain">
@include('admin.institutions._form')
</x-admin.form></div>
@endsection
