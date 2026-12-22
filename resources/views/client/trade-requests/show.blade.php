@use('App\Support\AmountFormatter')
@extends('layouts.client-app')

@section('title', __('Trade request #:number', ['number' => $tradeRequest->id]))
@section('back', route('client.trade-requests.index'))

@section('actions')
    @include('trade-requests._status', ['status' => $tradeRequest->status])
@endsection

@section('content')
    <x-alerts />
    @include('trade-requests._progress')

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            @if ($tradeRequest->status->value === 'new')
                <p class="rounded-xl bg-sky-50 p-4 text-sm font-medium text-sky-800">{{ __('Waiting for the office to check the bazaar price.') }}</p>
            @elseif ($tradeRequest->status->value === 'accepted')
                <p class="rounded-xl bg-brand-50 p-4 text-sm font-medium text-brand-800">{{ __('You accepted the price. The office will complete the trade.') }}</p>
            @elseif ($tradeRequest->status->value === 'rejected')
                <p class="rounded-xl bg-red-50 p-4 text-sm font-medium text-red-800">{{ __('You rejected the price. You can send a new request.') }}</p>
            @endif

            @if (
                $tradeRequest->status->value === 'price_sent'
                && $tradeRequest->client_decision->value === 'pending'
            )
                <section class="rounded-xl bg-brand-950 p-5 text-white sm:p-6">
                    <h2 class="text-base font-semibold">{{ __('Confirm the bazaar price') }}</h2>
                    <p class="mt-5 text-sm text-brand-200">{{ $tradeRequest->trade_type->value === 'buy' ? __('Exact total you pay') : __('Exact total you receive') }}</p>
                    <p class="mt-1 break-words text-4xl font-semibold tabular-nums text-gold-300">{{ $priceTotal }}</p>
                    <p class="mt-3 tabular-nums text-brand-100">{{ AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }} {{ __('at') }} {{ AmountFormatter::price($tradeRequest->bazaar_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</p>
                    <div class="mt-6 grid grid-cols-2 gap-3">
                        <form method="POST" action="{{ route('client.trade-requests.reject', $tradeRequest) }}" data-confirm="{{ __('Reject this exact price and total?') }}" data-confirm-text="{{ __('The request will be closed. You can send a new one.') }}" data-confirm-button="{{ __('Yes, reject') }}" data-confirm-danger>
                            @csrf
                            <button type="submit" class="btn min-h-12 w-full border border-brand-600 text-white hover:bg-brand-900">{{ __('Reject') }}</button>
                        </form>
                        <form method="POST" action="{{ route('client.trade-requests.accept', $tradeRequest) }}" data-confirm="{{ __('Accept this exact price and total?') }}" data-confirm-text="{{ __('Total: :total. You cannot change your answer later.', ['total' => $priceTotal]) }}" data-confirm-button="{{ __('Yes, accept') }}">
                            @csrf
                            <button type="submit" class="btn min-h-12 w-full bg-gold-300 text-brand-950 hover:bg-gold-200">{{ __('Accept') }}</button>
                        </form>
                    </div>
                </section>
            @endif

            <x-card :title="__('Request information')">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-5">
                    <x-fact :label="__('Trade type')">{{ __(ucwords($tradeRequest->trade_type->value)) }}</x-fact>
                    <x-fact :label="__('Asset')">{{ __($tradeRequest->asset->name) }} ({{ $tradeRequest->asset->code }})</x-fact>
                    <x-fact :label="__('Quantity')">{{ AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</x-fact>
                    <x-fact :label="__('Counter asset')">{{ __($tradeRequest->counterAsset->name) }} ({{ $tradeRequest->counterAsset->code }})</x-fact>
                    <x-fact :label="__('Bazaar price')">{{ $tradeRequest->bazaar_price === null ? __('Not set') : AmountFormatter::price($tradeRequest->bazaar_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</x-fact>
                    <x-fact :label="__('Exact total')">{{ $priceTotal ?? __('Not set') }}</x-fact>
                    <x-fact :label="__('Reference price')">{{ AmountFormatter::price($tradeRequest->reference_price, $tradeRequest->asset, $tradeRequest->counterAsset) }}</x-fact>
                    <x-fact :label="__('Client decision')">{{ __(ucwords($tradeRequest->client_decision->value)) }}</x-fact>
                    <x-fact :label="__('Price sent at')">@if ($tradeRequest->price_sent_at)<x-date-time :value="$tradeRequest->price_sent_at" />@else{{ __('Not set') }}@endif</x-fact>
                    <x-fact :label="__('Decision at')">@if ($tradeRequest->decision_at)<x-date-time :value="$tradeRequest->decision_at" />@else{{ __('Not set') }}@endif</x-fact>
                    <x-fact :label="__('Created at')"><x-date-time :value="$tradeRequest->created_at" /></x-fact>
                </dl>

                @if (
                    in_array($tradeRequest->status->value, ['new', 'price_sent'], true)
                    && $tradeRequest->client_decision->value === 'pending'
                )
                    @include('trade-requests._cancel', ['cancelUrl' => route('client.trade-requests.cancel', $tradeRequest)])
                @endif
            </x-card>
        </div>

        @include('trade-requests._chat', [
            'viewer' => 'client',
            'pollUrl' => route('client.trade-requests.messages.poll', $tradeRequest),
            'sendUrl' => route('client.trade-requests.messages.store', $tradeRequest),
        ])
    </div>
@endsection
