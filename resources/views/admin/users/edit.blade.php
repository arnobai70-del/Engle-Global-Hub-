@extends('layouts.admin')

@section('title', 'Edit User')

@section('content')
    <x-admin.page-header
        title="Edit User"
        description="Update account details, role assignment, or access credentials."
        icon="U"
        eyebrow="Account management"
    />

    <form
        method="POST"
        action="{{ route('admin.users.update', $user) }}"
        class="egh-card admin-form-card"
    >
        @csrf
        @method('PATCH')

        <p>
            <label>
                Name
                <br>
                <input
                    name="name"
                    value="{{ old('name', $user->name) }}"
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
                    value="{{ old('email', $user->email) }}"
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
                            @selected(
                                old(
                                    'role',
                                    $user->mainRole()
                                ) === $role->name
                            )
                        >
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </label>
        </p>

        <p>
            <label>
                New Password (optional)
                <br>
                <input
                    type="password"
                    name="password"
                    autocomplete="new-password"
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
                >
            </label>
        </p>

        <details class="admin-more" @if($errors->has('extra_roles*') || $user->getRoleNames()->reject(fn ($name) => $name === $user->mainRole())->all() !== []) open @endif>
            <summary><strong>{{ __('More roles') }}</strong> <span class="stu-muted">{{ __('For a person who does more than one job') }}</span></summary>
            @foreach ($roles as $role)
                <label class="admin-check"><input type="checkbox" name="extra_roles[]" value="{{ $role->name }}" @checked(in_array($role->name, old('extra_roles', $user->getRoleNames()->reject(fn ($name) => $name === $user->mainRole())->all()), true))> {{ ucwords(str_replace('-', ' ', $role->name)) }}</label>
            @endforeach
        </details>

        <div class="admin-form-actions">
            <button class="egh-button" type="submit">Save Changes</button>

            <a
                class="egh-button secondary"
                href="{{ route('admin.users.show', $user) }}"
            >Cancel</a>
        </div>
    </form>
@endsection
