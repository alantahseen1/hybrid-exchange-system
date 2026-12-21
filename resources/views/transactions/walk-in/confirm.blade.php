<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Confirm walk-in trade') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Check the trade with the customer') }}</h3>
                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    @include('transactions._trade', [
                        'tradeType' => $draft['trade_type'],
                        'quantity' => $draft['quantity'],
                        'agreedPrice' => $draft['agreed_price'],
                    ])
                </dl>
                <p class="mt-6 text-sm text-gray-600">{{ __('A saved transaction cannot be edited or deleted.') }}</p>
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <form method="POST" action="{{ route('transactions.walk-in.store', $token) }}" x-data="{ sending: false }" x-on:submit="sending = true">
                        @csrf
                        <x-primary-button x-bind:disabled="sending">{{ __('Confirm and save') }}</x-primary-button>
                    </form>
                    <a href="{{ route('transactions.walk-in.create', ['draft' => $token]) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">{{ __('Change details') }}</a>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
