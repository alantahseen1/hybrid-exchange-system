@extends('layouts.client-app')

@section('header')
    <h1 class="text-xl font-semibold leading-tight text-gray-800">{{ __('New trade request') }}</h1>
@endsection

@section('content')
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <form method="POST" action="{{ route('client.trade-requests.store') }}" class="grid gap-5 sm:grid-cols-2">
                    @csrf

                    <div>
                        <x-input-label for="trade_type" :value="__('Trade type')" />
                        <select id="trade_type" name="trade_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            <option value="">{{ __('Choose trade type') }}</option>
                            <option value="buy" @selected(old('trade_type') === 'buy')>{{ __('Buy') }}</option>
                            <option value="sell" @selected(old('trade_type') === 'sell')>{{ __('Sell') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('trade_type')" class="mt-2" />
                    </div>

                    <div x-data="{ unit: 'currency units', assetUnits: @js($assetUnits) }">
                        <x-input-label for="asset_id" :value="__('Asset')" />
                        <select
                            id="asset_id"
                            name="asset_id"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                            required
                            x-on:change="unit = assetUnits[$event.target.value] ?? 'currency units'"
                        >
                            <option value="">{{ __('Choose an asset') }}</option>
                            @foreach ($assets as $asset)
                                <option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>
                                    {{ $asset->name }} ({{ $asset->code }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />

                        <div class="mt-4">
                            <x-input-label for="quantity" :value="__('Quantity')" />
                            <div class="mt-1 flex items-center gap-3">
                                <x-text-input id="quantity" name="quantity" type="number" min="0.0001" max="1000000" step="0.0001" class="block w-full" :value="old('quantity')" required />
                                <span class="whitespace-nowrap text-sm text-gray-600" x-text="unit"></span>
                            </div>
                            <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="counter_asset_id" :value="__('Counter asset')" />
                        <select id="counter_asset_id" name="counter_asset_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            <option value="">{{ __('Choose a counter asset') }}</option>
                            @foreach ($counterAssets as $counterAsset)
                                <option value="{{ $counterAsset->id }}" @selected(old('counter_asset_id') == $counterAsset->id)>
                                    {{ $counterAsset->name }} ({{ $counterAsset->code }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('counter_asset_id')" class="mt-2" />
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-sm text-gray-600">
                            {{ __('The final price will be confirmed with you by the office after it checks the local bazaar price.') }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <x-primary-button>{{ __('Send request') }}</x-primary-button>
                    </div>
                </form>
            </section>

            <x-reference-prices />
        </div>
    </div>
@endsection
