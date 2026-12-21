@use('App\Support\AmountFormatter')
<div><dt class="text-sm text-gray-500">{{ __('Trade type') }}</dt><dd>{{ ucwords($tradeType) }}</dd></div>
<div><dt class="text-sm text-gray-500">{{ __('Asset') }}</dt><dd>{{ $asset->name }} ({{ $asset->code }})</dd></div>
<div><dt class="text-sm text-gray-500">{{ __('Counter asset') }}</dt><dd>{{ $counterAsset->name }} ({{ $counterAsset->code }})</dd></div>
<div><dt class="text-sm text-gray-500">{{ __('Quantity') }}</dt><dd>{{ AmountFormatter::amount($quantity, $asset) }}</dd></div>
<div>
    <dt class="text-sm text-gray-500">{{ __('Agreed price') }}</dt>
    <dd>{{ AmountFormatter::price($agreedPrice, $asset, $counterAsset) }}</dd>
</div>
<div><dt class="text-sm text-gray-500">{{ __('Total') }}</dt><dd class="font-semibold">{{ AmountFormatter::amount($total, $counterAsset) }}</dd></div>
