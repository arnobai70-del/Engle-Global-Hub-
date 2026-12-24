@extends('layouts.admin')
@section('title', 'Open Student Application')
@section('content')
<x-admin.page-header title="Open Student Application" :description="'For '.$student->first_name.' '.$student->last_name.' ('.$student->reference_code.')'" icon="S" eyebrow="Singapore Consultancy"><a class="egh-button secondary" href="{{ route('admin.students.show', $student) }}">Back</a></x-admin.page-header>
<x-admin.form :action="route('admin.student-applications.store', $student)">
@include('admin.student-applications._fields', ['application' => null])
<x-admin.form.actions save="Open application" :cancel="route('admin.students.show', $student)" />
</x-admin.form>
@endsection
