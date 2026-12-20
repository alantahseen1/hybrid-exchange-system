<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="full_name" :value="__('Full name')" />
        <x-text-input id="full_name" name="full_name" type="text" class="mt-1 block w-full" :value="old('full_name', $client?->full_name)" required autofocus />
        <x-input-error :messages="$errors->get('full_name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="phone" :value="__('Phone')" />
        <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $client?->phone)" required />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Email')" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $client?->email)" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="address" :value="__('Address (optional)')" />
        <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address', $client?->address)" />
        <x-input-error :messages="$errors->get('address')" class="mt-2" />
    </div>

    @if ($client)
        <div>
            <x-input-label for="status" :value="__('Status')" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                <option value="active" @selected(old('status', $client->status->value) === 'active')>{{ __('Active') }}</option>
                <option value="inactive" @selected(old('status', $client->status->value) === 'inactive')>{{ __('Inactive') }}</option>
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-2" />
        </div>
    @endif

    <div>
        <x-input-label for="password" :value="$client ? __('New password (leave blank to keep current)') : __('Initial password')" />
        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :required="! $client" autocomplete="new-password" />
        <x-input-error :messages="$errors->get('password')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="password_confirmation" :value="__('Confirm password')" />
        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" :required="! $client" autocomplete="new-password" />
        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
    </div>

    <x-primary-button>{{ $client ? __('Save changes') : __('Create client') }}</x-primary-button>
</form>
