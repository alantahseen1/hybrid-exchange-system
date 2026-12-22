<div class="overflow-x-auto">
    <table class="data-table">
        <thead>
            <tr>
                <th>{{ __('Number') }}</th>
                <th>{{ __('Date') }}</th>
                @if ($showClient)
                    <th>{{ __('Client') }}</th>
                @endif
                <th>{{ __('Trade') }}</th>
                <th class="is-number">{{ __('Quantity') }}</th>
                <th>{{ __('Counter asset') }}</th>
                <th>{{ __('Status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tradeRequests as $tradeRequest)
                <tr>
                    <td data-label="{{ __('Number') }}"><a href="{{ route($showRoute, $tradeRequest) }}" class="link row-link">#{{ $tradeRequest->id }}</a></td>
                    <td data-label="{{ __('Date') }}" class="num"><x-date-time :value="$tradeRequest->created_at" /></td>
                    @if ($showClient)
                        <td data-label="{{ __('Client') }}">{{ $tradeRequest->client->full_name }}</td>
                    @endif
                    <td data-label="{{ __('Trade') }}">{{ __(ucwords($tradeRequest->trade_type->value).' :asset', ['asset' => __($tradeRequest->asset->name)]) }}</td>
                    <td data-label="{{ __('Quantity') }}" class="is-number">{{ \App\Support\AmountFormatter::amount($tradeRequest->quantity, $tradeRequest->asset) }}</td>
                    <td data-label="{{ __('Counter asset') }}">{{ __($tradeRequest->counterAsset->name) }}</td>
                    <td data-label="{{ __('Status') }}">@include('trade-requests._status', ['status' => $tradeRequest->status])</td>
                </tr>
            @empty
                <tr><td colspan="{{ $showClient ? 7 : 6 }}" class="is-empty py-10 text-center text-gray-500">{{ __('No trade requests found.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $tradeRequests->links() }}
