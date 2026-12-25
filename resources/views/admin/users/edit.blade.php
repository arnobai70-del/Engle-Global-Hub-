@extends('layouts.admin')
@section('title', __('Edit User'))
@section('content')
    <x-admin.page-header :title="__('Edit User')" :description="__('Update account details, roles or the password.')" icon="U" :eyebrow="__('Account management')" />
    <x-admin.form :action="route('admin.users.update', $user)" method="PATCH">
        @include('admin.users._fields')
        <x-admin.form.actions save="Save Changes" :cancel="route('admin.users.show', $user)" />
    </x-admin.form>
@endsection
