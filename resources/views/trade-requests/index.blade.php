<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Trade requests') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('trade-requests.index') }}" class="flex flex-wrap gap-3 rounded-lg bg-white p-4 shadow-sm">
                <x-text-input name="search" type="search" :value="request('search')" placeholder="{{ __('Search client name') }}" />
                <select name="status" class="rounded-md border-gray-300 shadow-sm">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach (\App\Enums\TradeRequestStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                            {{ ucwords(str_replace('_', ' ', $status->value)) }}
                        </option>
                    @endforeach
                </select>
                <x-primary-button>{{ __('Search') }}</x-primary-button>
            </form>

            <div class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Number') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Client') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Trade type') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Asset') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">{{ __('Quantity') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Counter asset') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($tradeRequests as $tradeRequest)
                                <tr @class(['bg-blue-50' => $tradeRequest->status->value === 'new'])>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('trade-requests.show', $tradeRequest) }}" class="text-indigo-600 hover:text-indigo-900">
                                            #{{ $tradeRequest->id }}
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">{{ $tradeRequest->created_at->format('Y-m-d H:i') }}</td>
                                    <td class="px-6 py-4">{{ $tradeRequest->client->full_name }}</td>
                                    <td class="px-6 py-4">{{ ucwords($tradeRequest->trade_type->value) }}</td>
                                    <td class="px-6 py-4">{{ $tradeRequest->asset->name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">{{ \App\Support\AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</td>
                                    <td class="px-6 py-4">{{ $tradeRequest->counterAsset->name }}</td>
                                    <td class="px-6 py-4">@include('trade-requests._status', ['status' => $tradeRequest->status])</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-6 py-6 text-center text-gray-500">{{ __('No trade requests found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $tradeRequests->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
