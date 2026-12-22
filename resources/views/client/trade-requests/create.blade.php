@extends('layouts.client-app')

@section('title', __('New trade request'))
@section('back', route('client.trade-requests.index'))

@section('content')
    <x-alerts />

    <div class="grid items-start gap-6 lg:grid-cols-[1.2fr_1fr]">
        <x-card>
            <form method="POST" action="{{ route('client.trade-requests.store') }}" class="form-stack">
                @csrf
                <x-exchange-buttons :assets="$assets" />
                <x-trade-type-field :label="__('What do you want to do?')" :selected="old('trade_type', '')" />
                <x-asset-quantity-fields :assets="$assets" :balances="$balances" />
                <div>
                    <x-input-label for="counter_asset_id" :value="__('Counter asset (pay or receive in)')" />
                    <select id="counter_asset_id" name="counter_asset_id" class="field mt-1.5 block w-full" required>
                        <option value="">{{ __('Choose a counter asset') }}</option>
                        @foreach ($counterAssets as $counterAsset)
                            <option value="{{ $counterAsset->id }}" data-unit="{{ $counterAsset->unitLabel() }}" data-decimals="{{ $counterAsset->code === 'IQD' ? 0 : 2 }}" @selected(old('counter_asset_id') == $counterAsset->id)>{{ __($counterAsset->name) }} ({{ $counterAsset->code }})</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('counter_asset_id')" class="mt-2" />
                </div>
                {{-- forms.js calculates it while the client types. It is never sent to the server. --}}
                <div hidden data-estimate="{{ json_encode($referencePrices) }}" class="rounded-lg bg-brand-50 p-4">
                    <p class="text-sm text-gray-700">
                        <span data-estimate-label="buy">{{ __('You will pay about') }}</span>
                        <span data-estimate-label="sell">{{ __('You will receive about') }}</span>
                    </p>
                    <output data-estimate-total class="num mt-1 block !whitespace-normal break-words text-2xl font-semibold text-brand-700"></output>
                    <p class="mt-1 text-sm text-gray-600">{{ __('This is not the final price. It is calculated with the reference price.') }}</p>
                </div>
                <p class="text-sm text-gray-600">{{ __('The final price will be confirmed with you by the office after it checks the local bazaar price.') }}</p>
                <x-primary-button class="w-full sm:w-auto">{{ __('Send request') }}</x-primary-button>
            </form>
        </x-card>

        <x-reference-prices />
    </div>
@endsection
