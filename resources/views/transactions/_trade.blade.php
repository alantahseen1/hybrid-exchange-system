@use('App\Support\AmountFormatter')
<x-fact :label="__('Total')" class="sm:col-span-2 [&>dd]:text-3xl [&>dd]:font-semibold">{{ AmountFormatter::amount($total, $counterAsset) }}</x-fact>
<x-fact :label="__('Trade type')">{{ __(ucwords($tradeType)) }}</x-fact>
<x-fact :label="__('Asset')">{{ __($asset->name) }} ({{ $asset->code }})</x-fact>
<x-fact :label="__('Quantity')">{{ AmountFormatter::amount($quantity, $asset) }}</x-fact>
<x-fact :label="__('Agreed price')">{{ AmountFormatter::price($agreedPrice, $asset, $counterAsset) }}</x-fact>
<x-fact :label="__('Counter asset')">{{ __($counterAsset->name) }} ({{ $counterAsset->code }})</x-fact>
