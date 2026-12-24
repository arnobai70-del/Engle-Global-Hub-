@extends('layouts.admin')
@section('title', 'Edit eligibility rule')
@section('content')
<x-admin.page-header title="Edit eligibility rule" description="Changes apply to the public eligibility checker right away." icon="E" eyebrow="Malaysia Consultancy"><a class="egh-button secondary" href="{{ route('admin.eligibility-rules.index') }}">Back</a></x-admin.page-header>
<x-admin.form :action="route('admin.eligibility-rules.update', $rule)" method="PATCH">
@include('admin.eligibility-rules._fields', ['rule' => $rule])
</x-admin.form>
@endsection
