@extends('layouts.admin')
@section('title', __('Create User'))
@section('content')
    <x-admin.page-header :title="__('Create User')" :description="__('Create an account and choose its role.')" icon="U" :eyebrow="__('Account management')" />
    <x-admin.form :action="route('admin.users.store')">
        @include('admin.users._fields', ['user' => null])
        <x-admin.form.actions save="Create User" :cancel="route('admin.users.index')" />
    </x-admin.form>
@endsection
