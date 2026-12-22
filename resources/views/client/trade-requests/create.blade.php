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
                <x-asset-quantity-fields :assets="$assets" />
                <div>
                    <x-input-label for="counter_asset_id" :value="__('Counter asset (pay or receive in)')" />
                    <select id="counter_asset_id" name="counter_asset_id" class="field mt-1.5 block w-full" required>
                        <option value="">{{ __('Choose a counter asset') }}</option>
                        @foreach ($counterAssets as $counterAsset)
                            <option value="{{ $counterAsset->id }}" @selected(old('counter_asset_id') == $counterAsset->id)>{{ __($counterAsset->name) }} ({{ $counterAsset->code }})</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('counter_asset_id')" class="mt-2" />
                </div>
                <p class="text-sm text-gray-600">{{ __('The final price will be confirmed with you by the office after it checks the local bazaar price.') }}</p>
                <x-primary-button class="w-full sm:w-auto">{{ __('Send request') }}</x-primary-button>
            </form>
        </x-card>

        <x-reference-prices />
    </div>
@endsection
