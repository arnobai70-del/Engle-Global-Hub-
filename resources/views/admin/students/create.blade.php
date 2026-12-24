@extends('layouts.admin')
@section('title', __('Create Student'))
@section('content')
<x-admin.page-header :title="__('Create Student')" :description="__('Create a private operational student profile.')" icon="S" :eyebrow="__('Business profiles')" />
<div class="egh-card"><p>{{ __('This profile stores no passport, identity-document, admission, visa, enrollment, or financial data.') }}</p>
<x-admin.form :action="route('admin.students.store')" class="is-plain">
@include('admin.students._form')
</x-admin.form></div>
@endsection
