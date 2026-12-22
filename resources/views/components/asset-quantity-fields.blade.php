@props(['assets', 'assetId' => null, 'quantity' => null])

@php
    $selectedId = (string) old('asset_id', $assetId ?? '');
    // The dinar is only a payment, so it is not in this list.
    $tradedAssets = $assets->filter->canBeTraded();
    $units = $tradedAssets->mapWithKeys(static fn (\App\Models\Asset $asset): array => [(string) $asset->id => $asset->unitLabel()]);
    $selectedUnit = $units->get($selectedId, '');
@endphp

<div {{ $attributes }} x-data="{ units: @js($units), unit: @js($selectedUnit) }">
    <x-input-label for="asset_id" :value="__('Asset')" />
    <select
        id="asset_id"
        name="asset_id"
        class="field mt-1.5 block w-full"
        required
        x-on:change="unit = units[$event.target.value] ?? ''"
    >
        <option value="">{{ __('Choose an asset') }}</option>
        @foreach ($tradedAssets as $asset)
            <option value="{{ $asset->id }}" @selected($selectedId === (string) $asset->id)>{{ __($asset->name) }} ({{ $asset->code }})</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />

    <div class="mt-5">
        <x-input-label for="quantity" :value="__('Quantity')" />
        <div class="mt-1.5 flex items-center gap-3">
            <x-text-input id="quantity" name="quantity" type="number" inputmode="decimal" min="0.0001" max="{{ \App\Models\Asset::MAX_TRADE_QUANTITY }}" step="0.0001" class="block w-full" :value="old('quantity', $quantity)" required />
            <span class="whitespace-nowrap font-medium text-gray-600 empty:hidden" x-text="unit">{{ $selectedUnit }}</span>
        </div>
        <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
    </div>
</div>
