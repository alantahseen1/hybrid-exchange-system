@props(['assets'])

@php
    $usd = $assets->firstWhere('code', 'USD');
    $iqd = $assets->firstWhere('code', 'IQD');
@endphp

{{-- Fills in the trade type, the asset, and the counter asset. The form still sends and checks every field. --}}
@if ($usd && $iqd)
    <div role="group" aria-label="{{ __('Quick exchange') }}" class="grid grid-cols-2 gap-3">
        @foreach (['sell' => [__('Dollar'), __('Dinar')], 'buy' => [__('Dinar'), __('Dollar')]] as $tradeType => [$from, $to])
            <button type="button" class="btn btn-secondary" data-exchange="{{ $tradeType }}" data-asset="{{ $usd->id }}" data-counter-asset="{{ $iqd->id }}">
                {{ $from }}<x-icon name="next" class="text-brand-600" /><span class="sr-only">{{ __('to') }}</span>{{ $to }}
            </button>
        @endforeach
    </div>
@endif
