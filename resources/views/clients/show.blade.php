<x-app-layout :title="$client->full_name" :back="route('clients.index')">
    <x-slot name="actions">
        <a href="{{ route('clients.edit', $client) }}" class="btn btn-secondary">{{ __('Edit client') }}</a>
    </x-slot>

    <x-alerts />

    <x-card :title="__('Current balances')">
        <x-balances :balances="$client->balances" />
    </x-card>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <x-card :title="__('Client information')">
            <x-slot name="actions"><x-account-status :status="$client->status" /></x-slot>
            <dl class="grid gap-4 sm:grid-cols-2">
                <x-fact :label="__('Full name')">{{ $client->full_name }}</x-fact>
                <x-fact :label="__('Phone')">{{ $client->phone }}</x-fact>
                <x-fact :label="__('Email')" class="sm:col-span-2">{{ $client->email }}</x-fact>
                <x-fact :label="__('Address')" class="sm:col-span-2">{{ $client->address ?: __('Not provided') }}</x-fact>
            </dl>
        </x-card>

        <x-card :title="__('Add balance')">
            @if ($client->status->value === 'active')
                <form
                    method="POST"
                    action="{{ route('clients.balances.store', $client) }}"
                    class="grid gap-4 sm:grid-cols-2"
                    data-confirm-template="{{ __('Add :amount?') }}"
                    data-confirm-text="{{ __('It will be added to the balance of :client. A balance cannot be reduced later.', ['client' => $client->full_name]) }}"
                    data-confirm-button="{{ __('Yes, add it') }}"
                >
                    @csrf
                    <div>
                        <x-input-label for="asset_id" :value="__('Asset')" />
                        <select id="asset_id" name="asset_id" class="field mt-1.5 block w-full" required>
                            <option value="">{{ __('Choose an asset') }}</option>
                            @foreach ($assets as $asset)
                                <option value="{{ $asset->id }}" data-unit="{{ $asset->unitLabel() }}" @if ($asset->isGold()) data-gold @endif @selected(old('asset_id') == $asset->id)>{{ __($asset->name) }} ({{ $asset->code }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="amount" :value="__('Amount')" />
                        <x-text-input id="amount" name="amount" type="number" inputmode="decimal" min="0.0001" max="{{ \App\Http\Requests\ClientBalanceStoreRequest::MAX_AMOUNT }}" step="0.0001" class="mt-1.5 block w-full" :value="old('amount')" required />
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>
                    <x-gold-unit-field class="sm:col-span-2" :shown="$assets->contains(fn ($asset) => $asset->isGold() && old('asset_id') == $asset->id)" />
                    <output for="amount asset_id" data-readable-amount class="num block !whitespace-normal text-2xl font-semibold text-brand-700 empty:hidden sm:col-span-2"></output>
                    <div class="sm:col-span-2">
                        <x-input-label for="note" :value="__('Note (optional)')" />
                        <textarea id="note" name="note" rows="2" maxlength="500" class="field mt-1.5 block w-full">{{ old('note') }}</textarea>
                        <x-input-error :messages="$errors->get('note')" class="mt-2" />
                    </div>
                    <div class="sm:col-span-2"><x-primary-button>{{ __('Add to balance') }}</x-primary-button></div>
                </form>
            @else
                <p class="text-sm text-gray-600">{{ __('Balance entries are unavailable for inactive clients.') }}</p>
            @endif
        </x-card>
    </div>

    <x-card :title="__('Transaction history')" flush>
        @include('transactions._table', ['showRoute' => 'transactions.show', 'showCustomer' => false])
    </x-card>
</x-app-layout>
