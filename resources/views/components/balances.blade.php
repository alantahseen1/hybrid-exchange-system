@props(['balances'])

@if ($balances->isEmpty())
    <p class="rounded-lg bg-gray-50 p-6 text-center text-gray-500">{{ __('No balances recorded.') }}</p>
@else
    <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($balances as $balance)
            <div class="rounded-lg bg-gray-50 p-4">
                <dt class="flex items-center gap-2 text-sm text-gray-600">
                    <span @class([
                        'h-2.5 w-2.5 rounded-full',
                        'bg-brand-500' => $balance->asset->asset_type->value === 'currency',
                        'bg-gold-400' => $balance->asset->asset_type->value === 'gold',
                        'bg-gray-400' => $balance->asset->asset_type->value === 'silver',
                    ])></span>
                    {{ __($balance->asset->name) }}
                </dt>
                <dd class="mt-1.5 break-words text-2xl font-semibold tabular-nums text-gray-900">{{ \App\Support\AmountFormatter::amount($balance->amount, $balance->asset) }}</dd>
            </div>
        @endforeach
    </dl>
@endif
