<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('New walk-in trade') }}</h2>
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
                <form method="POST" action="{{ route('transactions.walk-in.preview') }}" class="grid gap-5 sm:grid-cols-2">
                    @csrf
                    <div>
                        <x-input-label for="trade_type" :value="__('Trade type (what the customer does)')" />
                        <select id="trade_type" name="trade_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            <option value="">{{ __('Choose trade type') }}</option>
                            <option value="buy" @selected(old('trade_type', $draft['trade_type'] ?? '') === 'buy')>{{ __('Customer buys') }}</option>
                            <option value="sell" @selected(old('trade_type', $draft['trade_type'] ?? '') === 'sell')>{{ __('Customer sells') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('trade_type')" class="mt-2" />
                    </div>
                    <x-asset-quantity-fields :assets="$assets" :asset-id="$draft['asset_id'] ?? null" :quantity="$draft['quantity'] ?? null" />
                    <div>
                        <x-input-label for="counter_asset_id" :value="__('Counter asset')" />
                        <select id="counter_asset_id" name="counter_asset_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            <option value="">{{ __('Choose a counter asset') }}</option>
                            @foreach ($counterAssets as $counterAsset)
                                <option value="{{ $counterAsset->id }}" @selected(old('counter_asset_id', $draft['counter_asset_id'] ?? '') == $counterAsset->id)>{{ $counterAsset->name }} ({{ $counterAsset->code }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('counter_asset_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="agreed_price" :value="__('Agreed price per unit (in the counter asset)')" />
                        <x-text-input id="agreed_price" name="agreed_price" type="number" min="0.0001" max="1000000000" step="0.0001" class="mt-1 block w-full" :value="old('agreed_price', $draft['agreed_price'] ?? '')" required />
                        <x-input-error :messages="$errors->get('agreed_price')" class="mt-2" />
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-sm text-gray-600">{{ __('The next page shows the total. Nothing is saved until you confirm it.') }}</p>
                    </div>
                    <div class="sm:col-span-2"><x-primary-button>{{ __('Show total') }}</x-primary-button></div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
