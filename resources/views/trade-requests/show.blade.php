<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Trade request #:number', ['number' => $tradeRequest->id]) }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Request information') }}</h3>
                    @include('trade-requests._status', ['status' => $tradeRequest->status])
                </div>

                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Client') }}</dt>
                        <dd><a href="{{ route('clients.show', $tradeRequest->client) }}" class="text-indigo-600 hover:text-indigo-900">{{ $tradeRequest->client->full_name }}</a></dd>
                    </div>
                    <div><dt class="text-sm text-gray-500">{{ __('Trade type') }}</dt><dd>{{ ucwords($tradeRequest->trade_type->value) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Asset') }}</dt><dd>{{ $tradeRequest->asset->name }} ({{ $tradeRequest->asset->code }})</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Quantity') }}</dt><dd>{{ \App\Support\AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Counter asset') }}</dt><dd>{{ $tradeRequest->counterAsset->name }} ({{ $tradeRequest->counterAsset->code }})</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Reference price') }}</dt><dd>{{ \App\Support\AmountFormatter::price($tradeRequest->reference_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Client decision') }}</dt><dd>{{ ucwords($tradeRequest->client_decision->value) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Bazaar price') }}</dt><dd>{{ $tradeRequest->bazaar_price === null ? __('Not set') : \App\Support\AmountFormatter::price($tradeRequest->bazaar_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Exact total') }}</dt><dd>{{ $priceTotal ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Price entered by') }}</dt><dd>{{ $tradeRequest->priceEnteredBy?->full_name ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Price sent at') }}</dt><dd>{{ $tradeRequest->price_sent_at?->format('Y-m-d H:i') ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Decision at') }}</dt><dd>{{ $tradeRequest->decision_at?->format('Y-m-d H:i') ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Created at') }}</dt><dd>{{ $tradeRequest->created_at->format('Y-m-d H:i') }}</dd></div>
                </dl>

                @if ($tradeRequest->status->value === 'new')
                    <section class="mt-6 rounded-md border border-blue-200 bg-blue-50 p-5">
                        <h4 class="font-medium text-gray-900">{{ __('Send the bazaar price') }}</h4>
                        <p class="mt-2 text-sm text-gray-600">
                            {{ __('Asset') }}: {{ $tradeRequest->asset->name }} ({{ $tradeRequest->asset->code }}),
                            {{ __('Counter asset') }}: {{ $tradeRequest->counterAsset->name }} ({{ $tradeRequest->counterAsset->code }}),
                            {{ __('Quantity') }}: {{ \App\Support\AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }},
                            {{ __('Saved reference price') }}: {{ \App\Support\AmountFormatter::price($tradeRequest->reference_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}
                        </p>
                        <form method="POST" action="{{ route('trade-requests.price.store', $tradeRequest) }}" class="mt-4">
                            @csrf
                            <x-input-label for="bazaar_price" :value="__('Bazaar price')" />
                            <div class="mt-1 flex items-center gap-3">
                                <x-text-input
                                    id="bazaar_price"
                                    name="bazaar_price"
                                    type="number"
                                    min="0.0001"
                                    max="1000000000"
                                    step="0.0001"
                                    class="block w-full"
                                    :value="old('bazaar_price')"
                                    required
                                />
                                <span class="whitespace-nowrap text-sm text-gray-600">
                                    {{ $tradeRequest->counterAsset->unitLabel() }} / {{ $tradeRequest->asset->unitLabel() }}
                                </span>
                            </div>
                            <x-input-error :messages="$errors->get('bazaar_price')" class="mt-2" />
                            <div class="mt-4"><x-primary-button>{{ __('Send price') }}</x-primary-button></div>
                        </form>
                    </section>
                @endif

                @if ($tradeRequest->status->value === 'accepted')
                    <section class="mt-6 rounded-md border border-indigo-200 bg-indigo-50 p-5">
                        <h4 class="font-medium text-gray-900">{{ __('Complete the trade') }}</h4>
                        <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                            <div><dt class="text-sm text-gray-500">{{ __('Asset going out') }}</dt><dd>{{ $outgoingAsset->name }} ({{ $outgoingAsset->code }})</dd></div>
                            <div>
                                <dt class="text-sm text-gray-500">{{ __('Required amount') }}</dt>
                                <dd>{{ $tradeRequest->trade_type->value === 'buy' ? $priceTotal : \App\Support\AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</dd>
                            </div>
                            <div><dt class="text-sm text-gray-500">{{ __('Current client balance') }}</dt><dd>{{ $outgoingBalance }}</dd></div>
                        </dl>
                        <form method="POST" action="{{ route('trade-requests.complete', $tradeRequest) }}" class="mt-5" onsubmit="return confirm('{{ __('Complete this trade and update the client balances? This cannot be undone.') }}')">
                            @csrf
                            <x-primary-button>{{ __('Complete trade') }}</x-primary-button>
                        </form>
                    </section>
                @endif

                @if ($tradeRequest->transaction)
                    <p class="mt-6 text-sm">
                        <a href="{{ route('transactions.show', $tradeRequest->transaction) }}" class="text-indigo-600 hover:text-indigo-900">{{ __('View transaction #:number', ['number' => $tradeRequest->transaction->id]) }}</a>
                    </p>
                @endif

                @if (in_array($tradeRequest->status->value, ['new', 'price_sent', 'accepted'], true))
                    <form method="POST" action="{{ route('trade-requests.cancel', $tradeRequest) }}" class="mt-6" onsubmit="return confirm('{{ __('Cancel this trade request?') }}')">
                        @csrf
                        <x-danger-button>{{ __('Cancel request') }}</x-danger-button>
                    </form>
                @endif
            </section>

            @include('trade-requests._chat', [
                'pollUrl' => route('trade-requests.messages.poll', $tradeRequest),
                'sendUrl' => route('trade-requests.messages.store', $tradeRequest),
            ])
        </div>
    </div>
</x-app-layout>
