@props(['label', 'selected' => ''])

<fieldset>
    <legend class="text-sm font-medium text-gray-700">{{ $label }}</legend>
    <div class="mt-1.5 grid grid-cols-2 gap-3">
        @foreach (['buy' => __('Buy'), 'sell' => __('Sell')] as $value => $text)
            <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-lg border border-gray-300 px-4 font-medium transition-colors hover:bg-gray-50 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-800">
                <input type="radio" name="trade_type" value="{{ $value }}" class="h-5 w-5 border-gray-300 text-brand-600 focus:ring-brand-500" @checked($selected === $value) required>
                {{ $text }}
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('trade_type')" class="mt-2" />
</fieldset>
