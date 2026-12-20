@php
    $isEditingSelf = $staff?->is(Auth::guard('web')->user()) ?? false;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="full_name" :value="__('Full name')" />
        <x-text-input id="full_name" name="full_name" type="text" class="mt-1 block w-full" :value="old('full_name', $staff?->full_name)" required autofocus />
        <x-input-error :messages="$errors->get('full_name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Email')" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $staff?->email)" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="role_id" :value="__('Role')" />
        @if ($isEditingSelf)
            <input type="hidden" name="role_id" value="{{ $staff->role_id }}">
            <select id="role_id" disabled class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 shadow-sm">
        @else
            <select id="role_id" name="role_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        @endif
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" @selected((string) old('role_id', $staff?->role_id) === (string) $role->id)>{{ $role->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('role_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="status" :value="__('Status')" />
        @if ($isEditingSelf)
            <input type="hidden" name="status" value="{{ $staff->status->value }}">
            <select id="status" disabled class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 shadow-sm">
        @else
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        @endif
            @foreach (['active' => __('Active'), 'inactive' => __('Inactive')] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $staff?->status->value ?? 'active') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="password" :value="$staff ? __('New password (leave blank to keep current)') : __('Initial password')" />
        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :required="! $staff" autocomplete="new-password" />
        <x-input-error :messages="$errors->get('password')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="password_confirmation" :value="__('Confirm password')" />
        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" :required="! $staff" autocomplete="new-password" />
        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>{{ $staff ? __('Save changes') : __('Create staff account') }}</x-primary-button>
        <x-input-error :messages="$errors->all()" />
    </div>
</form>
