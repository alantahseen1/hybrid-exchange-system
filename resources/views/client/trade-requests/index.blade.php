@extends('layouts.client-app')

@section('header')
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold leading-tight text-gray-800">{{ __('My requests') }}</h1>
        <a href="{{ route('client.trade-requests.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">
            {{ __('New request') }}
        </a>
    </div>
@endsection

@section('content')
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif

            <div class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Number') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Trade type') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Asset') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">{{ __('Quantity') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Counter asset') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($tradeRequests as $tradeRequest)
                                <tr>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('client.trade-requests.show', $tradeRequest) }}" class="text-indigo-600 hover:text-indigo-900">
                                            #{{ $tradeRequest->id }}
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">{{ $tradeRequest->created_at->format('Y-m-d H:i') }}</td>
                                    <td class="px-6 py-4">{{ ucwords($tradeRequest->trade_type->value) }}</td>
                                    <td class="px-6 py-4">{{ $tradeRequest->asset->name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">{{ \App\Support\AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</td>
                                    <td class="px-6 py-4">{{ $tradeRequest->counterAsset->name }}</td>
                                    <td class="px-6 py-4">@include('trade-requests._status', ['status' => $tradeRequest->status])</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-6 py-6 text-center text-gray-500">{{ __('No trade requests found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $tradeRequests->links() }}</div>
            </div>
        </div>
    </div>
@endsection
