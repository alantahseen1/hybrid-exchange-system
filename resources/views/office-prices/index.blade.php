@use('App\Http\Requests\OfficePriceStoreRequest')
@use('App\Services\OfficeDollarPrices')
@use('App\Support\DecimalNumber')
@php
    $fields = [
        'office_buy' => [__('The office buys 100 dollars for'), $history->first()['buy'] ?? null],
        'office_sell' => [__('The office sells 100 dollars for'), $history->first()['sell'] ?? null],
    ];
@endphp

<x-app-layout :title="__('Office prices')">
    <x-alerts />

    <x-card :title="__('Office dollar prices')" class="max-w-2xl">
        <p class="text-sm text-gray-600">{{ __('These prices are shown on the website and filled in for staff when a dollar trade is paid in dinars. Gold and silver are calculated with the selling price. In a trade, the price is for 1 dollar, and staff can still change it.') }}</p>
        <form method="POST" action="{{ route('office-prices.store') }}" class="mt-5 space-y-5">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($fields as $name => [$label, $price])
                    <div>
                        <x-input-label :for="$name" :value="$label" />
                        <div class="mt-1.5 flex items-center gap-3">
                            <x-text-input :id="$name" :name="$name" type="number" inputmode="decimal" min="{{ OfficePriceStoreRequest::MIN_PRICE }}" max="{{ OfficePriceStoreRequest::MAX_PRICE }}" step="0.01" class="block w-full min-w-0" :value="old($name, $price === null ? '' : OfficeDollarPrices::inputValue(OfficeDollarPrices::forHundred($price)))" required />
                            <span class="font-medium text-gray-600">{{ __('IQD') }}</span>
                        </div>
                        <x-input-error :messages="$errors->get($name)" class="mt-2" />
                    </div>
                @endforeach
            </div>
            <x-primary-button>{{ __('Save prices') }}</x-primary-button>
        </form>
    </x-card>

    <x-card :title="__('Saved prices for 100 dollars')" class="max-w-2xl" flush>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('The office buys') }}</th>
                    <th>{{ __('The office sells') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($history as $row)
                    <tr>
                        <td data-label="{{ __('Date') }}" class="num"><x-date-time :value="$row['saved_at']" /></td>
                        <td data-label="{{ __('The office buys') }}" class="num">{{ DecimalNumber::formatWithThousands(OfficeDollarPrices::forHundred($row['buy'])) }} {{ __('IQD') }}</td>
                        <td data-label="{{ __('The office sells') }}" class="num">{{ DecimalNumber::formatWithThousands(OfficeDollarPrices::forHundred($row['sell'])) }} {{ __('IQD') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="is-empty py-10 text-center text-gray-500">{{ __('No office prices have been saved yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
</x-app-layout>
