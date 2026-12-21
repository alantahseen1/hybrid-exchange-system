@extends('layouts.client-app')

@section('title', __('Transaction #:number', ['number' => $transaction->id]))
@section('back', route('client.transactions.index'))

@section('content')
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
            @if ($transaction->trade_request_id)
                <x-fact :label="__('Trade request')"><a href="{{ route('client.trade-requests.show', $transaction->trade_request_id) }}" class="link">#{{ $transaction->trade_request_id }}</a></x-fact>
            @endif
            <x-fact :label="__('Date')">{{ $transaction->created_at->format('Y-m-d H:i') }}</x-fact>
        </dl>
    </x-card>
@endsection
