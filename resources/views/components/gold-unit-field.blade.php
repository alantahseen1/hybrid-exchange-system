@props(['shown' => false, 'selected' => null])

@php($current = old('quantity_unit', $selected) === 'gram' ? 'gram' : 'mithqal')

{{-- Only for gold. forms.js shows it and turns it on when the chosen asset is gold. --}}
<fieldset data-gold-unit {{ $attributes }} @if (! $shown) hidden disabled @endif>
    <legend class="sr-only">{{ __('Unit') }}</legend>
    <div class="segment">
        @foreach (\App\Enums\GoldUnit::cases() as $unit)
            <label>
                <input type="radio" name="quantity_unit" value="{{ $unit->value }}" data-unit="{{ $unit->value === 'gram' ? __('g') : __('mithqal') }}" class="sr-only" @checked($current === $unit->value)>
                {{ $unit->label() }}
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('quantity_unit')" class="mt-2" />
</fieldset>
