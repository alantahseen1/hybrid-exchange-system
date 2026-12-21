<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Transaction #:number', ['number' => $transaction->id]) }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Transaction information') }}</h3>
                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Client') }}</dt>
                        <dd>
                            @if ($transaction->client)
                                <a href="{{ route('clients.show', $transaction->client) }}" class="text-indigo-600 hover:text-indigo-900">{{ $transaction->client->full_name }}</a>
                            @else
                                {{ __('Walk-in') }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Trade request') }}</dt>
                        <dd>
                            @if ($transaction->trade_request_id)
                                <a href="{{ route('trade-requests.show', $transaction->trade_request_id) }}" class="text-indigo-600 hover:text-indigo-900">#{{ $transaction->trade_request_id }}</a>
                            @else
                                {{ __('None') }}
                            @endif
                        </dd>
                    </div>
                    @include('transactions._trade', [
                        'tradeType' => $transaction->trade_type->value,
                        'asset' => $transaction->asset,
                        'counterAsset' => $transaction->counterAsset,
                        'quantity' => $transaction->quantity,
                        'agreedPrice' => $transaction->agreed_price,
                        'total' => $transaction->total_amount,
                    ])
                    <div><dt class="text-sm text-gray-500">{{ __('Executed by') }}</dt><dd>{{ $transaction->executedBy->full_name }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Date') }}</dt><dd>{{ $transaction->created_at->format('Y-m-d H:i') }}</dd></div>
                </dl>
            </section>
        </div>
    </div>
</x-app-layout>
