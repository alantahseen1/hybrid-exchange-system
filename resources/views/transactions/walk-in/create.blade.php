@php
    $tradeType = old('trade_type', $draft['trade_type'] ?? '');
@endphp

<x-app-layout :title="__('New walk-in trade')" :back="route('transactions.index')">
    <x-alerts />

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('transactions.walk-in.preview') }}" class="form-stack">
            @csrf
            <x-exchange-buttons :assets="$assets" />
            <x-trade-type-field :label="__('What does the customer do?')" :selected="$tradeType" />
            <x-asset-quantity-fields :assets="$assets" :asset-id="$draft['asset_id'] ?? null" :quantity="$draft['quantity'] ?? null" />
            <div>
                <x-input-label for="counter_asset_id" :value="__('Counter asset (paid in)')" />
                <select id="counter_asset_id" name="counter_asset_id" class="field mt-1.5 block w-full" required>
                    <option value="">{{ __('Choose a counter asset') }}</option>
                    @foreach ($counterAssets as $counterAsset)
                        <option value="{{ $counterAsset->id }}" data-unit="{{ $counterAsset->unitLabel() }}" @selected(old('counter_asset_id', $draft['counter_asset_id'] ?? '') == $counterAsset->id)>{{ $counterAsset->name }} ({{ $counterAsset->code }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('counter_asset_id')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="agreed_price" :value="__('Agreed price per unit (in the counter asset)')" />
                <x-text-input id="agreed_price" name="agreed_price" type="number" inputmode="decimal" min="0.0001" max="1000000000" step="0.0001" class="mt-1.5 block w-full" :value="old('agreed_price', $draft['agreed_price'] ?? '')" required />
                <x-input-error :messages="$errors->get('agreed_price')" class="mt-2" />
            </div>
            <p class="text-sm text-gray-600">
                {{ __('Total') }}:
                <output data-live-total data-price="agreed_price" data-invalid="{{ __('The total is too small or too large. Check the quantity and the price.') }}" class="num text-base font-semibold text-gray-900">-</output>
            </p>
            <p class="text-sm text-gray-600">{{ __('Nothing is saved until you confirm the trade on the next page.') }}</p>
            <x-primary-button>{{ __('Continue') }}</x-primary-button>
        </form>
    </x-card>
</x-app-layout>
