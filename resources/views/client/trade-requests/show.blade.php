@extends('layouts.client-app')

@section('header')
    <h1 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Trade request #:number', ['number' => $tradeRequest->id]) }}</h1>
@endsection

@section('content')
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
                    <h2 class="text-lg font-medium text-gray-900">{{ __('Request information') }}</h2>
                    @include('trade-requests._status', ['status' => $tradeRequest->status])
                </div>

                @if ($tradeRequest->status->value === 'new')
                    <p class="mt-4 text-sm text-blue-700">{{ __('Waiting for the office to check the bazaar price.') }}</p>
                @endif

                @if ($tradeRequest->status->value === 'accepted')
                    <p class="mt-4 text-sm text-green-700">{{ __('You accepted the price. The office will complete the trade.') }}</p>
                @elseif ($tradeRequest->status->value === 'rejected')
                    <p class="mt-4 text-sm text-red-700">{{ __('You rejected the price. You can send a new request.') }}</p>
                @endif

                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div><dt class="text-sm text-gray-500">{{ __('Trade type') }}</dt><dd>{{ ucwords($tradeRequest->trade_type->value) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Asset') }}</dt><dd>{{ $tradeRequest->asset->name }} ({{ $tradeRequest->asset->code }})</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Quantity') }}</dt><dd>{{ \App\Support\AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Counter asset') }}</dt><dd>{{ $tradeRequest->counterAsset->name }} ({{ $tradeRequest->counterAsset->code }})</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Reference price') }}</dt><dd>{{ \App\Support\AmountFormatter::price($tradeRequest->reference_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Client decision') }}</dt><dd>{{ ucwords($tradeRequest->client_decision->value) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Bazaar price') }}</dt><dd>{{ $tradeRequest->bazaar_price === null ? __('Not set') : \App\Support\AmountFormatter::price($tradeRequest->bazaar_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Exact total') }}</dt><dd>{{ $priceTotal ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Price sent at') }}</dt><dd>{{ $tradeRequest->price_sent_at?->format('Y-m-d H:i') ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Decision at') }}</dt><dd>{{ $tradeRequest->decision_at?->format('Y-m-d H:i') ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Created at') }}</dt><dd>{{ $tradeRequest->created_at->format('Y-m-d H:i') }}</dd></div>
                </dl>

                @if (
                    $tradeRequest->status->value === 'price_sent'
                    && $tradeRequest->client_decision->value === 'pending'
                )
                    <section class="mt-6 rounded-md border border-indigo-200 bg-indigo-50 p-5">
                        <h3 class="font-medium text-gray-900">{{ __('Confirm the bazaar price') }}</h3>
                        <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                            <div>
                                <dt class="text-sm text-gray-500">{{ __('Price per unit') }}</dt>
                                <dd>{{ \App\Support\AmountFormatter::price($tradeRequest->bazaar_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">{{ __('Quantity') }}</dt>
                                <dd>{{ \App\Support\AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">{{ __('Exact total') }}</dt>
                                <dd>{{ $priceTotal }}</dd>
                            </div>
                        </dl>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <form method="POST" action="{{ route('client.trade-requests.accept', $tradeRequest) }}" onsubmit="return confirm('{{ __('Accept this exact price and total?') }}')">
                                @csrf
                                <x-primary-button>{{ __('Accept') }}</x-primary-button>
                            </form>
                            <form method="POST" action="{{ route('client.trade-requests.reject', $tradeRequest) }}" onsubmit="return confirm('{{ __('Reject this exact price and total?') }}')">
                                @csrf
                                <x-danger-button>{{ __('Reject') }}</x-danger-button>
                            </form>
                        </div>
                    </section>
                @endif

                @if (
                    in_array($tradeRequest->status->value, ['new', 'price_sent'], true)
                    && $tradeRequest->client_decision->value === 'pending'
                )
                    <form method="POST" action="{{ route('client.trade-requests.cancel', $tradeRequest) }}" class="mt-6" onsubmit="return confirm('{{ __('Cancel this trade request?') }}')">
                        @csrf
                        <x-danger-button>{{ __('Cancel request') }}</x-danger-button>
                    </form>
                @endif
            </section>

            @include('trade-requests._chat', [
                'pollUrl' => route('client.trade-requests.messages.poll', $tradeRequest),
                'sendUrl' => route('client.trade-requests.messages.store', $tradeRequest),
            ])
        </div>
    </div>
@endsection
