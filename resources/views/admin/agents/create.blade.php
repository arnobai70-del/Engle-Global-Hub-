@extends('layouts.admin')

@section('title', __('Create Agent'))

@section('content')
<x-admin.page-header :title="__('Create Agent')" :description="__('Create an operational agent contact profile.')" icon="A" :eyebrow="__('Business profiles')" />
<div class="egh-card">
    <p>{{ __('Agent profiles are operational records only; no commission or financial terms are implied.') }}</p>
<x-admin.form :action="route('admin.agents.store')" class="is-plain">
@include('admin.agents._form')
</x-admin.form>
</div>
@endsection
