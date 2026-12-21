<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Transactions') }}</h2>
            <a href="{{ route('transactions.walk-in.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">{{ __('New walk-in trade') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="GET" action="{{ route('transactions.index') }}" class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm">
                <x-text-input name="search" type="search" :value="request('search')" placeholder="{{ __('Search client name') }}" aria-label="{{ __('Search client name') }}" />
                <select name="customer" class="rounded-md border-gray-300 shadow-sm" aria-label="{{ __('Customer') }}">
                    <option value="">{{ __('Clients and walk-in') }}</option>
                    <option value="client" @selected(request('customer') === 'client')>{{ __('Clients only') }}</option>
                    <option value="walk_in" @selected(request('customer') === 'walk_in')>{{ __('Walk-in only') }}</option>
                </select>
                <select name="trade_type" class="rounded-md border-gray-300 shadow-sm" aria-label="{{ __('Trade type') }}">
                    <option value="">{{ __('Buy and sell') }}</option>
                    @foreach (\App\Enums\TradeType::cases() as $tradeType)
                        <option value="{{ $tradeType->value }}" @selected(request('trade_type') === $tradeType->value)>{{ ucwords($tradeType->value) }}</option>
                    @endforeach
                </select>
                <div>
                    <x-input-label for="date_from" :value="__('From')" />
                    <x-text-input id="date_from" name="date_from" type="date" :value="request('date_from')" />
                </div>
                <div>
                    <x-input-label for="date_to" :value="__('To')" />
                    <x-text-input id="date_to" name="date_to" type="date" :value="request('date_to')" />
                </div>
                <x-primary-button>{{ __('Search') }}</x-primary-button>
            </form>

            <div class="overflow-hidden rounded-lg bg-white shadow-sm">
                @include('transactions._table', ['showRoute' => 'transactions.show', 'showCustomer' => true])
            </div>
        </div>
    </div>
</x-app-layout>
