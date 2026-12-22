@use('App\Support\AmountFormatter')
<div class="overflow-x-auto">
    <table class="data-table">
        <thead>
            <tr>
                <th>{{ __('Number') }}</th>
                <th>{{ __('Date') }}</th>
                @if ($showCustomer)
                    <th>{{ __('Client') }}</th>
                @endif
                <th>{{ __('Trade') }}</th>
                <th class="is-number">{{ __('Quantity') }}</th>
                <th class="is-number">{{ __('Agreed price') }}</th>
                <th class="is-number">{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $transaction)
                <tr>
                    <td data-label="{{ __('Number') }}"><a href="{{ route($showRoute, $transaction) }}" class="link row-link">#{{ $transaction->id }}</a></td>
                    <td data-label="{{ __('Date') }}" class="num">{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                    @if ($showCustomer)
                        <td data-label="{{ __('Client') }}">{{ $transaction->client?->full_name ?? __('Walk-in') }}</td>
                    @endif
                    <td data-label="{{ __('Trade') }}"><span><span class="font-medium">{{ ucwords($transaction->trade_type->value) }}</span> {{ $transaction->asset->name }}</span></td>
                    <td data-label="{{ __('Quantity') }}" class="is-number">{{ AmountFormatter::amount($transaction->quantity, $transaction->asset) }}</td>
                    <td data-label="{{ __('Agreed price') }}" class="is-number">{{ AmountFormatter::price($transaction->agreed_price, $transaction->asset, $transaction->counterAsset) }}</td>
                    <td data-label="{{ __('Total') }}" class="is-number font-semibold">{{ AmountFormatter::amount($transaction->total_amount, $transaction->counterAsset) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $showCustomer ? 7 : 6 }}" class="is-empty py-10 text-center text-gray-500">{{ __('No transactions found.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $transactions->links() }}
