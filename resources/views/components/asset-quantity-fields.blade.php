@props(['assets', 'assetId' => null, 'quantity' => null, 'unit' => null, 'balances' => null])

@php
    $selectedId = (string) old('asset_id', $assetId ?? '');
    // The dinar is only a payment, so it is not in this list.
    $tradedAssets = $assets->filter->canBeTraded();
    $selectedAsset = $tradedAssets->first(static fn (\App\Models\Asset $asset): bool => (string) $asset->id === $selectedId);
@endphp

<div {{ $attributes }}>
    <x-input-label for="asset_id" :value="__('Asset')" />
    <select id="asset_id" name="asset_id" class="field mt-1.5 block w-full" required>
        <option value="">{{ __('Choose an asset') }}</option>
        @foreach ($tradedAssets as $asset)
            <option value="{{ $asset->id }}" data-unit="{{ $asset->unitLabel() }}" data-decimals="{{ $asset->code === 'USD' ? 2 : 4 }}" @if ($asset->isGold()) data-gold @endif @selected($selectedId === (string) $asset->id)>{{ __($asset->name) }} ({{ $asset->code }})</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />

    <div class="mt-5">
        <x-input-label for="quantity" :value="__('Quantity')" />
        <x-gold-unit-field class="mt-1.5" :shown="$selectedAsset?->isGold() ?? false" :selected="$unit" />
        <div class="mt-1.5 flex items-center gap-3">
            <div class="relative w-full min-w-0">
                <x-text-input id="quantity" name="quantity" type="number" inputmode="decimal" min="0.0001" max="{{ \App\Models\Asset::MAX_TRADE_QUANTITY }}" step="0.0001" :class="'block w-full min-w-0'.($balances === null ? '' : ' !pe-24')" :value="old('quantity', $quantity)" required />
                @if ($balances !== null)
                    {{-- forms.js fills in the most that the client can trade. The server checks the real balance when the trade is completed. --}}
                    <button type="button" data-max="{{ json_encode($balances) }}" class="absolute inset-y-1 end-1 rounded-md bg-brand-50 px-3 text-sm font-semibold text-brand-700 hover:bg-brand-100">{{ __('Max') }}</button>
                @endif
            </div>
            <span data-asset-unit class="whitespace-nowrap font-medium text-gray-600 empty:hidden"></span>
        </div>
        <output for="quantity asset_id" data-in-grams="quantity" class="num mt-1.5 block text-sm text-gray-600 empty:hidden"></output>
        @if ($balances !== null)
            <p hidden data-max-balance class="mt-1.5 text-sm text-gray-600">{{ __('Your balance') }}: <span class="num font-medium text-gray-900"></span></p>
            <p hidden data-max-note="limit" class="mt-1.5 text-sm text-gray-600">{{ __('This is the most you can buy at the reference price. If the bazaar price is higher, your balance may not be enough.') }}</p>
            <p hidden data-max-note="empty" role="alert" class="mt-1.5 text-sm text-red-700">{{ __('You do not have enough balance for this trade.') }}</p>
            <p hidden data-max-note="price" role="alert" class="mt-1.5 text-sm text-red-700">{{ __('Prices are not available yet. Please try again later.') }}</p>
        @endif
        <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
    </div>
</div>
