@extends('layouts.admin')
@section('title', __('Create Institution'))
@section('content')
<x-admin.page-header :title="__('Create Institution')" :description="__('Create an education institution contact profile.')" icon="I" :eyebrow="__('Business profiles')" />
<div class="egh-card"><p>{{ __('This profile creates no admission, student assignment, contract, or financial workflow.') }}</p>
<x-admin.form :action="route('admin.institutions.store')" class="is-plain">
@include('admin.institutions._form')
</x-admin.form></div>
@endsection
