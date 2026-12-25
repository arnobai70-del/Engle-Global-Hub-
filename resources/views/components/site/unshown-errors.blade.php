{{-- Safety net: a form that was refused must always say why, also on a page that prints no errors itself. --}}
@props(['content' => ''])
@php($errors ??= new \Illuminate\Support\ViewErrorBag) {{-- Error pages can render without a session. --}}
@if ($errors->any() && ! str_contains($content, e($errors->first())))
<div {{ $attributes->merge(['role' => 'alert', 'data-unshown-errors' => '']) }}><strong>{{ __('Not saved yet. Please correct this:') }}</strong><ul>@foreach (array_unique($errors->all()) as $message)<li>{{ $message }}</li>@endforeach</ul></div>
@endif
