{{--
    The one admin form frame: error summary, unsaved-changes warning and card.
    Inside it use x-admin.form.field, .check, .photo, .group and .actions.
    A page with more than one form names each extra form with "part", so that typed
    text and errors come back in the form that was sent.
--}}
@props(['action', 'method' => 'POST', 'part' => null])
@php $formErrors = old('_form') == $part ? $errors : new \Illuminate\Support\MessageBag; @endphp
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" data-admin-form data-unsaved="{{ __('Unsaved changes') }}" {{ $attributes->class(['egh-card', 'admin-form']) }} @if ($formErrors->any()) data-dirty @endif>
    @csrf
    @if ($part !== null)<input type="hidden" name="_form" value="{{ $part }}">@endif
    @if ($method !== 'POST') @method($method) @endif
    @if ($formErrors->any())
        <div class="egh-alert is-error" role="alert" tabindex="-1" data-form-errors>
            <strong>{{ __('Not saved yet. Please correct this:') }}</strong>
            <ul class="admin-error-list">@foreach (array_unique($formErrors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    {{ $slot }}
</form>
