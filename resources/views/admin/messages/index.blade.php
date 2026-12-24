@extends('layouts.admin')
@section('title', __('SMS and WhatsApp'))
@section('content')
<x-admin.page-header :title="__('SMS and WhatsApp')" :description="__('Short customer updates. Each one goes out only when it is switched on here, the provider is configured and the customer agreed.')" icon="M" :eyebrow="__('Customer updates')"><a class="egh-button secondary" href="{{ route('admin.messages.log') }}">{{ __('Delivery log') }}</a></x-admin.page-header>
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="egh-alert is-error" role="alert">{{ $errors->first() }}</div>@endif
<div class="egh-card"><p><strong>SMS:</strong> {{ $smsReady ? __('configured') : __('not configured') }} · <strong>WhatsApp:</strong> {{ $whatsAppReady ? __('configured') : __('not configured') }}</p>
<p class="stu-muted">{{ __('A link to stop the messages is added to every SMS. One Bengali SMS part holds about 67 characters, so short texts cost less.') }}</p></div>
@foreach($events as $key => $event)
<div class="egh-card" id="{{ $key }}"><h2>{{ __($event['label']) }}</h2>
<form method="POST" action="{{ route('admin.messages.update', $key) }}">@csrf @method('PATCH')
<div class="stu-form-grid">
<label><span><input type="checkbox" name="sms" value="1" @checked($event['sms'])> {{ __('Send by SMS') }}</span></label>
<label><span><input type="checkbox" name="whatsapp" value="1" @checked($event['whatsapp'])> {{ __('Send by WhatsApp') }}</span></label>
<label class="stu-full">{{ __('SMS text in Bengali') }}<textarea name="bn" rows="2" maxlength="300" lang="bn">{{ $event['bn'] }}</textarea></label>
<label class="stu-full">{{ __('SMS text in English') }}<textarea name="en" rows="2" maxlength="300">{{ $event['en'] }}</textarea></label>
</div>
<p class="stu-muted">{{ __('These words are filled in automatically') }}: <code>:{{ implode(' :', $event['values']) }}</code></p>
<details class="admin-more"><summary><strong>{{ __('More options') }}</strong></summary>
<div class="stu-form-grid"><label class="stu-full">{{ __('WhatsApp template name') }}<input name="template" value="{{ $event['template'] }}" maxlength="200" pattern="[a-z0-9_]+"></label></div>
<p class="stu-muted">{{ __('Make this template in WhatsApp Manager in Bengali and English and wait for approval. Its values, in this order:') }} @foreach([...$event['values'], __('link to stop the messages')] as $position => $value)<code>{{ '{'.'{'.($position + 1).'}'.'}' }}</code> {{ $value }}@if(! $loop->last), @endif @endforeach</p>
</details>
@can('messages.manage')<div class="admin-form-actions"><button class="egh-button">{{ __('Save') }}</button></div>@endcan
</form></div>
@endforeach
@endsection
