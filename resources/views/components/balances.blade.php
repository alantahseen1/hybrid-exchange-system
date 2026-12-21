@props(['balances'])

@if ($balances->isEmpty())
    <p class="rounded-md bg-gray-50 p-6 text-center text-gray-500">{{ __('No balances recorded.') }}</p>
@else
    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($balances as $balance)
            <div class="rounded-md border border-gray-200 bg-gray-50 p-4">
                <dt class="text-sm text-gray-500">{{ $balance->asset->name }}</dt>
                <dd class="mt-1 break-words text-2xl font-semibold text-gray-900">{{ \App\Support\AmountFormatter::amount($balance->amount, $balance->asset) }}</dd>
            </div>
        @endforeach
    </dl>
@endif
