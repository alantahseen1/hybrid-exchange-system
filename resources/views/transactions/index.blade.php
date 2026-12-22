<x-app-layout :title="__('Transactions')">
    <x-slot name="actions">
        <a href="{{ route('transactions.walk-in.create') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('New walk-in trade') }}</a>
    </x-slot>

    <x-alerts />

    <x-card flush>
        <form method="GET" action="{{ route('transactions.index') }}" class="grid grid-cols-2 items-end gap-3 border-b border-gray-200 p-4 lg:grid-cols-[minmax(0,1fr)_auto_auto_auto_auto_auto]">
            <div class="col-span-2 lg:col-span-1">
                <x-input-label for="search" :value="__('Client name')" />
                <x-text-input id="search" name="search" type="search" class="mt-1.5 w-full" :value="request('search')" />
            </div>
            <div>
                <x-input-label for="customer" :value="__('Customer')" />
                <select id="customer" name="customer" class="field mt-1.5 w-full">
                    <option value="">{{ __('All') }}</option>
                    <option value="client" @selected(request('customer') === 'client')>{{ __('Clients') }}</option>
                    <option value="walk_in" @selected(request('customer') === 'walk_in')>{{ __('Walk-in') }}</option>
                </select>
            </div>
            <div>
                <x-input-label for="trade_type" :value="__('Trade type')" />
                <select id="trade_type" name="trade_type" class="field mt-1.5 w-full">
                    <option value="">{{ __('All') }}</option>
                    @foreach (\App\Enums\TradeType::cases() as $tradeType)
                        <option value="{{ $tradeType->value }}" @selected(request('trade_type') === $tradeType->value)>{{ __(ucwords($tradeType->value)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <x-input-label for="date_from" :value="__('From')" />
                <x-text-input id="date_from" name="date_from" type="date" class="mt-1.5 w-full" :value="request('date_from')" />
            </div>
            <div class="min-w-0">
                <x-input-label for="date_to" :value="__('To')" />
                <x-text-input id="date_to" name="date_to" type="date" class="mt-1.5 w-full" :value="request('date_to')" />
            </div>
            <x-secondary-button type="submit" class="col-span-2 lg:col-span-1">{{ __('Search') }}</x-secondary-button>
        </form>

        @include('transactions._table', ['showRoute' => 'transactions.show', 'showCustomer' => true])
    </x-card>
</x-app-layout>
