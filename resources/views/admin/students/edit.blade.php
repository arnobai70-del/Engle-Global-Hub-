@extends('layouts.admin')
@section('title', __('Edit Student'))
@section('content')
<x-admin.page-header :title="__('Edit').' '.$student->first_name.' '.$student->last_name" :description="__('Update this private operational student profile.')" icon="S" :eyebrow="__('Business profiles')" />
<div class="egh-card">
<x-admin.form :action="route('admin.students.update', $student)" method="PATCH" class="is-plain">
@include('admin.students._form')
</x-admin.form></div>
@endsection
