@extends('layouts.admin')

@section('title', 'Create User')

@section('content')
    <x-admin.page-header
        title="Create User"
        description="Create an account and assign its initial authorization role."
        icon="U"
        eyebrow="Account management"
    />

    <form
        method="POST"
        action="{{ route('admin.users.store') }}"
        class="egh-card admin-form-card"
    >
        @csrf

        <p>
            <label>
                Name
                <br>
                <input
                    name="name"
                    value="{{ old('name') }}"
                    autocomplete="name"
                    required
                >
            </label>
        </p>

        <p>
            <label>
                Email
                <br>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                >
            </label>
        </p>

        <p>
            <label>
                Role
                <br>
                <select name="role" required>
                    @foreach ($roles as $role)
                        <option
                            value="{{ $role->name }}"
                            @selected(old('role') === $role->name)
                        >
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </label>
        </p>

        <p>
            <label>
                Password
                <br>
                <input
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    required
                >
            </label>
        </p>

        <p>
            <label>
                Confirm Password
                <br>
                <input
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                >
            </label>
        </p>

        <details class="admin-more" @if($errors->has('extra_roles*')) open @endif>
            <summary><strong>{{ __('More roles') }}</strong> <span class="stu-muted">{{ __('For a person who does more than one job') }}</span></summary>
            @foreach ($roles as $role)
                <label class="admin-check"><input type="checkbox" name="extra_roles[]" value="{{ $role->name }}" @checked(in_array($role->name, old('extra_roles', []), true))> {{ ucwords(str_replace('-', ' ', $role->name)) }}</label>
            @endforeach
        </details>

        <div class="admin-form-actions">
            <button class="egh-button" type="submit">Create User</button>

            <a
                class="egh-button secondary"
                href="{{ route('admin.users.index') }}"
            >Cancel</a>
        </div>
    </form>
@endsection
