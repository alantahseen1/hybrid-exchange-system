@extends('layouts.client-app')

@section('header')
    <h1 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Balances and transactions') }}</h1>
@endsection

@section('content')
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-lg font-medium text-gray-900">{{ __('My balances') }}</h2>
                <x-balances :balances="$balances" />
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h2 class="text-lg font-medium text-gray-900">{{ __('My transactions') }}</h2>
                </div>
                @include('transactions._table', ['showRoute' => 'client.transactions.show', 'showCustomer' => false])
            </section>
        </div>
    </div>
@endsection
