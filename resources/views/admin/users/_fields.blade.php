@php
    $mainRole = $user?->mainRole();
    $more = $user === null ? [] : $user->getRoleNames()->reject(fn ($name) => $name === $mainRole)->values()->all();
@endphp
<div class="stu-form-grid">
    <x-admin.form.field name="name" label="Name" :value="$user?->name" required autocomplete="name" />
    <x-admin.form.field name="email" type="email" label="Email" :value="$user?->email" required autocomplete="email" />
    <x-admin.form.field name="role" label="Role" :value="$mainRole" :options="$roles->mapWithKeys(fn ($role) => [$role->name => \App\Models\User::roleLabel($role->name)])->all()" required />
    <x-admin.form.field name="password" type="password" :label="$user === null ? 'Password' : 'New password (optional)'" :required="$user === null" autocomplete="new-password" />
    <x-admin.form.field name="password_confirmation" type="password" label="Confirm password" :required="$user === null" autocomplete="new-password" />
</div>
<x-admin.form.group title="More roles" hint="For a person who does more than one job" :fields="['extra_roles']" :count="0" :open="$more !== []" :grid="false">
    @foreach ($roles as $role)
        <label class="admin-check"><input type="checkbox" name="extra_roles[]" value="{{ $role->name }}" @checked(in_array($role->name, old('extra_roles', $more), true))> <span>{{ \App\Models\User::roleLabel($role->name) }}</span></label>
    @endforeach
</x-admin.form.group>
