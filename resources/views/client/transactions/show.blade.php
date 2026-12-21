@extends('layouts.client-app')

@section('header')
    <h1 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Transaction #:number', ['number' => $transaction->id]) }}</h1>
@endsection

@section('content')
    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h2 class="text-lg font-medium text-gray-900">{{ __('Transaction information') }}</h2>
                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    @include('transactions._trade', [
                        'tradeType' => $transaction->trade_type->value,
                        'asset' => $transaction->asset,
                        'counterAsset' => $transaction->counterAsset,
                        'quantity' => $transaction->quantity,
                        'agreedPrice' => $transaction->agreed_price,
                        'total' => $transaction->total_amount,
                    ])
                    @if ($transaction->trade_request_id)
                        <div>
                            <dt class="text-sm text-gray-500">{{ __('Trade request') }}</dt>
                            <dd><a href="{{ route('client.trade-requests.show', $transaction->trade_request_id) }}" class="text-indigo-600 hover:text-indigo-900">#{{ $transaction->trade_request_id }}</a></dd>
                        </div>
                    @endif
                    <div><dt class="text-sm text-gray-500">{{ __('Date') }}</dt><dd>{{ $transaction->created_at->format('Y-m-d H:i') }}</dd></div>
                </dl>
            </section>
        </div>
    </div>
@endsection
