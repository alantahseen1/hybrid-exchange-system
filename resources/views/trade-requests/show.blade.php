@use('App\Support\AmountFormatter')
<x-app-layout :title="__('Trade request #:number', ['number' => $tradeRequest->id])" :back="route('trade-requests.index')">
    <x-slot name="actions">@include('trade-requests._status', ['status' => $tradeRequest->status])</x-slot>

    <x-alerts />
    @include('trade-requests._progress')

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            @if ($tradeRequest->status->value === 'new')
                <x-card :title="__('Send the bazaar price')" class="border-gold-300">
                    <p class="text-sm text-gray-600">
                        {{ __('Saved reference price') }}: <span class="font-medium text-gray-900">{{ AmountFormatter::price($tradeRequest->reference_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</span>.
                        {{ __('The price can be sent only once.') }}
                    </p>
                    <form method="POST" action="{{ route('trade-requests.price.store', $tradeRequest) }}" class="mt-4">
                        @csrf
                        @php($priceStep = $tradeRequest->asset->isGold() ? '0.001' : '0.0001')
                        <x-input-label for="bazaar_price" :value="__('Bazaar price')" />
                        <div class="mt-1.5 flex items-center gap-3">
                            <x-text-input id="bazaar_price" name="bazaar_price" type="number" inputmode="decimal" :min="$priceStep" max="1000000000" :step="$priceStep" class="block w-full min-w-0" :value="old('bazaar_price', $officePrice['price'] ?? '')" required />
                            <span class="whitespace-nowrap font-medium text-gray-600">{{ $tradeRequest->counterAsset->unitLabel() }} / {{ AmountFormatter::priceUnit($tradeRequest->asset) }}</span>
                        </div>
                        @if ($officePrice)
                            <p class="mt-2 text-sm text-gray-600">{!! __('Office price saved at :time. You can change it.', ['time' => '<time dir="ltr" class="whitespace-nowrap">'.e(\App\Support\LocalTime::format($officePrice['saved_at'])).'</time>']) !!}</p>
                        @endif
                        <x-input-error :messages="$errors->get('bazaar_price')" class="mt-2" />
                        <div class="mt-4">
                            <p class="text-sm text-gray-600">
                                {{ __('Total') }}:
                                <output data-live-total data-price="bazaar_price" data-quantity="{{ $tradeRequest->quantity }}" data-price-for="{{ $tradeRequest->asset->isGold() ? \App\Enums\GoldUnit::MITHQAL_GRAMS : 1 }}" data-unit="{{ $tradeRequest->counterAsset->unitLabel() }}" data-invalid="{{ __('The total is too small or too large. Check the quantity and the price.') }}" class="num text-base font-semibold text-gray-900">-</output>
                            </p>
                        </div>
                        <x-primary-button class="mt-4">{{ __('Send price') }}</x-primary-button>
                    </form>
                </x-card>
            @endif

            @if ($tradeRequest->status->value === 'accepted')
                <x-card :title="__('Complete the trade')" class="border-brand-300">
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <x-fact :label="__('Asset going out')" class="sm:col-span-2">{{ __($outgoingAsset->name) }} ({{ $outgoingAsset->code }})</x-fact>
                        <x-fact :label="__('Required amount')">{{ $tradeRequest->trade_type->value === 'buy' ? $priceTotal : AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</x-fact>
                        <x-fact :label="__('Current client balance')">{{ $outgoingBalance }}</x-fact>
                    </dl>
                    <form
                        method="POST"
                        action="{{ route('trade-requests.complete', $tradeRequest) }}"
                        class="mt-5"
                        data-confirm="{{ __('Complete this trade?') }}"
                        data-confirm-text="{{ __('The client balances will be updated. This cannot be undone.') }}"
                        data-confirm-button="{{ __('Yes, complete it') }}"
                    >
                        @csrf
                        <x-primary-button>{{ __('Complete trade') }}</x-primary-button>
                    </form>
                </x-card>
            @endif

            <x-card :title="__('Request information')">
                @if ($tradeRequest->transaction)
                    <x-slot name="actions"><a href="{{ route('transactions.show', $tradeRequest->transaction) }}" class="link text-sm">{{ __('View transaction #:number', ['number' => $tradeRequest->transaction->id]) }}</a></x-slot>
                @endif
                <dl class="grid grid-cols-2 gap-x-4 gap-y-5">
                    <x-fact :label="__('Client')"><a href="{{ route('clients.show', $tradeRequest->client) }}" class="link">{{ $tradeRequest->client->full_name }}</a></x-fact>
                    <x-fact :label="__('Trade type')">{{ __(ucwords($tradeRequest->trade_type->value)) }}</x-fact>
                    <x-fact :label="__('Asset')">{{ __($tradeRequest->asset->name) }} ({{ $tradeRequest->asset->code }})</x-fact>
                    <x-fact :label="__('Quantity')">{{ AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</x-fact>
                    <x-fact :label="__('Bazaar price')">{{ $tradeRequest->bazaar_price === null ? __('Not set') : AmountFormatter::price($tradeRequest->bazaar_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</x-fact>
                    <x-fact :label="__('Exact total')">{{ $priceTotal ?? __('Not set') }}</x-fact>
                    <x-fact :label="__('Reference price')">{{ AmountFormatter::price($tradeRequest->reference_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</x-fact>
                    <x-fact :label="__('Counter asset')">{{ __($tradeRequest->counterAsset->name) }} ({{ $tradeRequest->counterAsset->code }})</x-fact>
                    <x-fact :label="__('Client decision')">{{ __(ucwords($tradeRequest->client_decision->value)) }}</x-fact>
                    <x-fact :label="__('Decision at')">@if ($tradeRequest->decision_at)<x-date-time :value="$tradeRequest->decision_at" />@else{{ __('Not set') }}@endif</x-fact>
                    <x-fact :label="__('Price entered by')">{{ $tradeRequest->priceEnteredBy?->full_name ?? __('Not set') }}</x-fact>
                    <x-fact :label="__('Price sent at')">@if ($tradeRequest->price_sent_at)<x-date-time :value="$tradeRequest->price_sent_at" />@else{{ __('Not set') }}@endif</x-fact>
                    <x-fact :label="__('Created at')"><x-date-time :value="$tradeRequest->created_at" /></x-fact>
                </dl>

                @if (in_array($tradeRequest->status->value, ['new', 'price_sent', 'accepted'], true))
                    @include('trade-requests._cancel', ['cancelUrl' => route('trade-requests.cancel', $tradeRequest)])
                @endif
            </x-card>
        </div>

        @include('trade-requests._chat', [
            'viewer' => 'staff',
            'pollUrl' => route('trade-requests.messages.poll', $tradeRequest),
            'sendUrl' => route('trade-requests.messages.store', $tradeRequest),
        ])
    </div>
</x-app-layout>
