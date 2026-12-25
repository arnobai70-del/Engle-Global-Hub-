@extends('layouts.admin')
@section('title', $page['title'])
@section('content')
<div class="admin-home" data-dashboard="{{ $page['role'] }}">
    <header class="admin-home-head">
        <div>
            <h1>{{ $page['title'] }}</h1>
            <p>{{ $page['intro'] }}</p>
        </div>
        @if (count($roles) > 1)
            <form method="POST" action="{{ route('dashboard.switch') }}" class="admin-home-roles">
                @csrf
                <span>{{ __('Show dashboard for') }}</span>
                @foreach ($roles as $role)
                    <button name="role" value="{{ $role }}" @if ($role === $page['role']) aria-pressed="true" @else aria-pressed="false" @endif>{{ __(\App\Models\User::roleLabel($role)) }}</button>
                @endforeach
            </form>
        @endif
        @if ($page['actions'] !== [])
            <nav class="admin-home-actions" aria-label="{{ __('Quick actions') }}">
                @foreach ($page['actions'] as $action)
                    <a class="egh-button {{ $loop->first ? '' : 'secondary' }}" href="{{ $action['url'] }}">{{ $action['label'] }}</a>
                @endforeach
            </nav>
        @endif
    </header>

    @if ($page['health'] !== [])
        <section class="admin-home-health" aria-label="{{ __('System health') }}">
            @foreach ($page['health'] as $item)
                <a href="{{ $item['url'] }}" class="{{ $item['ok'] ? 'is-ok' : 'is-alert' }}"><strong>{{ $item['ok'] ? __('OK') : __('Look at this') }}</strong> <span>{{ $item['label'] }}: {{ $item['detail'] }}</span></a>
            @endforeach
        </section>
    @endif

    <section class="admin-home-numbers" aria-label="{{ __('Work and numbers') }}">
        @forelse ($page['numbers'] as $number)
            <a href="{{ $number['url'] }}" class="{{ $number['value'] === 0 ? 'is-zero' : '' }}" data-number="{{ $number['key'] }}"><strong>{{ number_format($number['value']) }}</strong> <span>{{ $number['label'] }}</span></a>
        @empty
            <p>{{ __('Nothing here yet.') }}</p>
        @endforelse
        @foreach ($page['money'] as $line)
            <a href="{{ $line['url'] }}" class="is-money"><strong>{{ $line['value'] }}</strong> <span>{{ $line['label'] }}</span></a>
        @endforeach
    </section>

    <div class="admin-home-lists">
        @foreach ($page['lists'] as $list)
            <section class="egh-card">
                <h2>{{ $list['label'] }}</h2>
                @if ($list['rows'] === [])
                    <p class="stu-muted">{{ __('Nothing is waiting. Well done.') }}</p>
                @else
                    <ul>
                        @foreach ($list['rows'] as $row)
                            <li><a href="{{ $row['url'] }}"><strong>{{ $row['title'] }}</strong> <span>{{ $row['note'] }}</span></a></li>
                        @endforeach
                    </ul>
                    <p><a class="stu-link" href="{{ $list['url'] }}">{{ __('See all') }}</a></p>
                @endif
            </section>
        @endforeach
    </div>
</div>
@endsection
