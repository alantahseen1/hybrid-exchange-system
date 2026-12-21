@props(['assets', 'assetId' => null, 'quantity' => null])

@php
    $selectedId = (string) old('asset_id', $assetId ?? '');
    $assetRules = $assets->mapWithKeys(static fn (\App\Models\Asset $asset): array => [
        (string) $asset->id => ['unit' => $asset->unitLabel(), 'max' => $asset->maxTradeQuantity()],
    ]);
    $selectedRules = $assetRules->get($selectedId, ['unit' => '', 'max' => \App\Models\Asset::MAX_TRADE_QUANTITY]);
@endphp

<div {{ $attributes }} x-data="{ rules: @js($assetRules), selected: @js($selectedRules) }">
    <x-input-label for="asset_id" :value="__('Asset')" />
    <select
        id="asset_id"
        name="asset_id"
        class="field mt-1.5 block w-full"
        required
        x-on:change="selected = rules[$event.target.value] ?? { unit: '', max: '{{ \App\Models\Asset::MAX_TRADE_QUANTITY }}' }"
    >
        <option value="">{{ __('Choose an asset') }}</option>
        @foreach ($assets as $asset)
            <option value="{{ $asset->id }}" @selected($selectedId === (string) $asset->id)>{{ $asset->name }} ({{ $asset->code }})</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />

    <div class="mt-5">
        <x-input-label for="quantity" :value="__('Quantity')" />
        <div class="mt-1.5 flex items-center gap-3">
            <x-text-input id="quantity" name="quantity" type="number" inputmode="decimal" min="0.0001" max="{{ $selectedRules['max'] }}" x-bind:max="selected.max" step="0.0001" class="block w-full" :value="old('quantity', $quantity)" required />
            <span class="whitespace-nowrap font-medium text-gray-600 empty:hidden" x-text="selected.unit">{{ $selectedRules['unit'] }}</span>
        </div>
        <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
    </div>
</div>
