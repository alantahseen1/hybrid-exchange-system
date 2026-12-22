@props(['label', 'selected' => ''])

<fieldset>
    <legend class="text-sm font-medium text-gray-700">{{ $label }}</legend>
    <div class="segment mt-1.5">
        @foreach (['buy' => __('Buy'), 'sell' => __('Sell')] as $value => $text)
            <label>
                <input type="radio" name="trade_type" value="{{ $value }}" class="sr-only" @checked($selected === $value) required>
                {{ $text }}
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('trade_type')" class="mt-2" />
</fieldset>
