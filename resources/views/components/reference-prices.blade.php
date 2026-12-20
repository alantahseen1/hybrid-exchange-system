<section class="rounded-lg bg-white p-6 shadow-sm">
    <h2 class="text-lg font-semibold text-gray-900">{{ __('Reference prices') }}</h2>

    @if ($prices->isEmpty())
        <p class="mt-4 text-sm text-gray-600">{{ __('Prices are not available yet.') }}</p>
    @else
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __('Asset') }}</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500">{{ __('Price (IQD)') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __('Unit') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __('Updated') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($prices as $price)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $price['asset_name'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">{{ $price['price'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $price['unit'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ __('Last updated: :time', ['time' => $price['fetched_at']]) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <p class="mt-4 text-sm text-gray-600">{{ __('Reference prices only. Trades use the real local bazaar price confirmed by the office.') }}</p>
    <p class="mt-2 text-sm text-gray-600">{{ __('Gold and silver markets close on weekends and holidays, so the last price may be from the previous trading day.') }}</p>
    <p class="mt-2 text-sm text-gray-600">
        {{ __('Exchange rates by') }}
        <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener noreferrer" class="underline hover:text-gray-900">ExchangeRate-API</a>
    </p>
</section>
