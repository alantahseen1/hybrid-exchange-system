<x-app-layout :title="__('Transaction #:number', ['number' => $transaction->id])" :back="route('transactions.index')">
    <x-alerts />

    <x-card class="max-w-3xl">
        <dl class="grid gap-5 sm:grid-cols-2">
            @include('transactions._trade', [
                'tradeType' => $transaction->trade_type->value,
                'asset' => $transaction->asset,
                'counterAsset' => $transaction->counterAsset,
                'quantity' => $transaction->quantity,
                'agreedPrice' => $transaction->agreed_price,
                'total' => $transaction->total_amount,
            ])
            <x-fact :label="__('Client')">
                @if ($transaction->client)
                    <a href="{{ route('clients.show', $transaction->client) }}" class="link">{{ $transaction->client->full_name }}</a>
                @else
                    {{ __('Walk-in') }}
                @endif
            </x-fact>
            @if ($transaction->trade_request_id)
                <x-fact :label="__('Trade request')"><a href="{{ route('trade-requests.show', $transaction->trade_request_id) }}" class="link">#{{ $transaction->trade_request_id }}</a></x-fact>
            @endif
            <x-fact :label="__('Executed by')">{{ $transaction->executedBy->full_name }}</x-fact>
            <x-fact :label="__('Date')">{{ $transaction->created_at->format('Y-m-d H:i') }}</x-fact>
        </dl>
    </x-card>
</x-app-layout>
