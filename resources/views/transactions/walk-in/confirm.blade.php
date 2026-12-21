<x-app-layout :title="__('Confirm walk-in trade')">
    <x-alerts />

    <x-card class="max-w-2xl" :title="__('Check the trade with the customer')">
        <dl class="grid gap-5 sm:grid-cols-2">
            @include('transactions._trade', [
                'tradeType' => $draft['trade_type'],
                'quantity' => $draft['quantity'],
                'agreedPrice' => $draft['agreed_price'],
            ])
        </dl>
        <p class="mt-6 text-sm text-gray-600">{{ __('A saved transaction cannot be edited or deleted.') }}</p>
        <div class="mt-5 flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('transactions.walk-in.store', $token) }}" x-data="{ sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false">
                @csrf
                <x-primary-button x-bind:disabled="sending">{{ __('Confirm and save') }}</x-primary-button>
            </form>
            <a href="{{ route('transactions.walk-in.create', ['draft' => $token]) }}" class="btn btn-secondary">{{ __('Change details') }}</a>
        </div>
    </x-card>
</x-app-layout>
