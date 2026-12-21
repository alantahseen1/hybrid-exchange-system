<section class="overflow-hidden rounded-xl bg-brand-950 text-brand-100">
    <h2 class="px-5 pt-5 text-base font-semibold text-white">{{ __('Reference prices') }}</h2>

    @if ($prices->isEmpty())
        <p class="px-5 py-8 text-sm">{{ __('Prices are not available yet.') }}</p>
    @else
        <dl class="mt-4 divide-y divide-brand-800/70 border-y border-brand-800/70">
            @foreach ($prices as $price)
                <div class="flex items-baseline justify-between gap-4 px-5 py-3.5">
                    <dt class="min-w-0">
                        <span class="block font-medium text-white">{{ $price['asset_name'] }}</span>
                        <span class="block text-xs text-brand-200">{{ __('Last updated: :time', ['time' => $price['fetched_at']]) }}</span>
                    </dt>
                    <dd class="shrink-0 text-right">
                        <span class="num text-xl font-semibold text-gold-300">{{ $price['price'] }}</span>
                        <span class="block text-xs text-brand-200">{{ $price['unit'] }}</span>
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    <div class="space-y-1.5 px-5 py-4 text-xs leading-relaxed text-brand-200">
        <p>{{ __('Reference prices only. Trades use the real local bazaar price confirmed by the office.') }}</p>
        <p>{{ __('Gold and silver markets close on weekends and holidays, so the last price may be from the previous trading day.') }}</p>
        <p>
            {{ __('Exchange rates by') }}
            <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener noreferrer" class="underline underline-offset-2 hover:text-white">ExchangeRate-API</a>
        </p>
    </div>
</section>
