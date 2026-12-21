@extends('layouts.client-app')

@section('title', __('My requests'))

@section('actions')
    <a href="{{ route('client.trade-requests.create') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('New request') }}</a>
@endsection

@section('content')
    <x-alerts />

    <x-card flush>
        @include('trade-requests._table', ['showRoute' => 'client.trade-requests.show', 'showClient' => false])
    </x-card>
@endsection
