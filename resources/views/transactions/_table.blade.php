@use('App\Support\AmountFormatter')
<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Number') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Date') }}</th>
                @if ($showCustomer)
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Client') }}</th>
                @endif
                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Trade type') }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Asset') }}</th>
                <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">{{ __('Quantity') }}</th>
                <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">{{ __('Agreed price') }}</th>
                <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse ($transactions as $transaction)
                <tr>
                    <td class="px-6 py-4">
                        <a href="{{ route($showRoute, $transaction) }}" class="text-indigo-600 hover:text-indigo-900">#{{ $transaction->id }}</a>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4">{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                    @if ($showCustomer)
                        <td class="px-6 py-4">{{ $transaction->client?->full_name ?? __('Walk-in') }}</td>
                    @endif
                    <td class="px-6 py-4">{{ ucwords($transaction->trade_type->value) }}</td>
                    <td class="px-6 py-4">{{ $transaction->asset->name }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-right">{{ AmountFormatter::amount($transaction->quantity, $transaction->asset) }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-right">{{ AmountFormatter::price($transaction->agreed_price, $transaction->asset, $transaction->counterAsset) }}</td>
                    <td class="whitespace-nowrap px-6 py-4 text-right">{{ AmountFormatter::amount($transaction->total_amount, $transaction->counterAsset) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $showCustomer ? 8 : 7 }}" class="px-6 py-6 text-center text-gray-500">{{ __('No transactions found.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="p-4">{{ $transactions->links() }}</div>
