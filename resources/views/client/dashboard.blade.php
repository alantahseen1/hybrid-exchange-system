@extends('layouts.client-app')

@section('title', __('Welcome, :full_name', ['full_name' => $client->full_name]))

@section('actions')
    <a href="{{ route('client.trade-requests.create') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('New request') }}</a>
@endsection

@section('content')
    <x-card :title="__('My balances')">
        <x-slot name="actions"><a href="{{ route('client.transactions.index') }}" class="link text-sm">{{ __('See transactions') }}</a></x-slot>
        <x-balances :balances="$balances" />
    </x-card>

    <x-reference-prices />
@endsection
