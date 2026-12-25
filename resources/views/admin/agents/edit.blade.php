@extends('layouts.admin')

@section('title', __('Edit Agent'))

@section('content')
<x-admin.page-header :title="__('Edit').' '.$agent->name" :description="__('Update this operational agent contact profile.')" icon="A" :eyebrow="__('Business profiles')" />
<div class="egh-card">
<x-admin.form :action="route('admin.agents.update', $agent)" method="PATCH" class="is-plain">
@include('admin.agents._form')
</x-admin.form>
</div>
@endsection
