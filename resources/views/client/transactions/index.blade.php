@extends('layouts.client-app')

@section('title', __('Balances and transactions'))

@section('content')
    <x-card :title="__('My balances')">
        <x-balances :balances="$balances" />
    </x-card>

    <x-card :title="__('My transactions')" flush>
        @include('transactions._table', ['showRoute' => 'client.transactions.show', 'showCustomer' => false])
    </x-card>
@endsection
