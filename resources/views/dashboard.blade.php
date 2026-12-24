@extends('layouts.site')

@section('title', 'Dashboard')
@section('body_class', 'dashboard-body')
@section('page-class', 'admin-page')

@section('content')
    <x-site.portal active="dashboard">
        @include('dashboard._portal-summary')
        @include('dashboard.customer', ['inPortal' => true])
    </x-site.portal>
@endsection
