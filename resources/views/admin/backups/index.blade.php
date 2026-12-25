@extends('layouts.admin')
@section('title', __('Backups'))
@section('content')
<x-admin.page-header :title="__('Backups')" :description="__('Encrypted daily copies of the database, private files and uploaded media. A restore is done on the server, never from this page.')" icon="B" :eyebrow="__('System')" />
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="egh-alert is-error" role="alert">{{ $errors->first() }}</div>@endif
@if($missing !== [])<div class="egh-alert is-error" role="alert"><strong>{{ __('Not configured') }}:</strong> {{ __('set these values in .env on the server') }}: <code>{{ implode(', ', $missing) }}</code></div>@endif
<div class="egh-card">
<p><strong>{{ __('Last good backup') }}:</strong> @if($last){{ \App\Models\BackupRun::officeTime($last->finished_at) }} · {{ \Illuminate\Support\Number::fileSize((int) $last->size_bytes, 1) }} @if(! $fresh)<strong style="color:#b42318">({{ __('too old') }})</strong>@endif @else<strong style="color:#b42318">{{ __('No backup yet') }}</strong>@endif</p>
<p><strong>{{ __('Storage') }}:</strong> @if($offsite){{ __('outside this server') }}@else<strong style="color:#b54708">{{ __('only on this server') }}</strong>@endif</p>
<p><strong>{{ __('Last restore test') }}:</strong> @if($lastRestore){{ \App\Models\BackupRun::officeTime($lastRestore->restore_tested_at) }} · {{ $lastRestore->restore_result }}@else{{ __('Never') }}@endif</p>
@role('super-admin')<form method="POST" action="{{ route('admin.backups.store') }}">@csrf<button class="egh-button" @disabled($current !== null)>{{ $current ? __($current->statusLabel()) : __('Back up now') }}</button></form>@endrole
</div>
<div class="egh-card admin-table-card"><table class="stu-table"><thead><tr><th>{{ __('Started') }}</th><th>{{ __('Status') }}</th><th>{{ __('Size') }}</th><th>{{ __('Storage') }}</th><th>{{ __('Started by') }}</th></tr></thead><tbody>
@forelse($runs as $run)<tr><td>{{ \App\Models\BackupRun::officeTime($run->started_at ?? $run->created_at) }}</td><td>{{ __($run->statusLabel()) }}@if($run->error)<br><span class="stu-muted">{{ $run->error }}</span>@endif</td><td>{{ $run->size_bytes ? \Illuminate\Support\Number::fileSize($run->size_bytes, 1) : '—' }}</td><td>{{ $run->disk === null ? '—' : ($run->disk === 'backup_offsite' ? __('outside this server') : __('only on this server')) }}</td><td>{{ $run->requester?->name ?? __('Automatic') }}</td></tr>@empty<tr><td colspan="5">{{ __('Nothing here yet.') }}</td></tr>@endforelse
</tbody></table></div>@if($runs->hasPages())<div class="admin-pagination">{{ $runs->links() }}</div>@endif
@endsection
