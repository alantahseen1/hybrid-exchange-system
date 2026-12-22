<section class="overflow-hidden rounded-xl bg-brand-950 text-brand-100">
    <h2 class="px-5 pt-5 text-base font-semibold text-white">{{ __('Reference prices') }}</h2>

    @if ($prices->isEmpty())
        <p class="px-5 py-8 text-sm">{{ __('Prices are not available yet.') }}</p>
    @else
        <dl class="mt-4 divide-y divide-brand-800/70 border-y border-brand-800/70">
            @foreach ($prices as $price)
                {{-- Two amounts move below the name when the space is small. One amount does so only on very small phones. --}}
                @php($hasTwoAmounts = count($price['amounts']) > 1)
                <div @class(['flex items-baseline justify-between gap-x-4 gap-y-2 px-5 py-3.5', 'flex-wrap' => $hasTwoAmounts, 'max-[350px]:flex-wrap' => ! $hasTwoAmounts])>
                    <dt class="min-w-0">
                        <span class="block font-medium text-white">
                            {{ $price['asset_name'] }}
                            @if ($price['unit'])
                                <span class="ms-1 text-xs font-normal text-brand-200">{{ $price['unit'] }}</span>
                            @endif
                        </span>
                        <span class="block text-xs text-brand-200">{!! __('Last updated: :time', ['time' => '<time dir="ltr" class="whitespace-nowrap">'.e($price['updated_at']).'</time>']) !!}</span>
                    </dt>
                    <dd @class(['ms-auto text-end', 'shrink-0' => ! $hasTwoAmounts])>
                        <div class="flex flex-wrap justify-end gap-x-6 gap-y-2">
                            @foreach ($price['amounts'] as $amount)
                                <div>
                                    <span class="num block text-xl font-semibold text-gold-300">{{ $amount['price'] }}</span>
                                    <span class="block text-xs text-brand-200">{{ $amount['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        @if ($price['note'])
                            <span class="num block text-xs text-brand-200">{{ $price['note'] }}</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    @if ($prices->contains('is_metal', true))
        <div class="mx-5 mt-4 flex items-start gap-3 rounded-lg border border-gold-400/40 bg-gold-300/10 p-3 text-xs leading-relaxed text-gold-100">
            <x-icon name="alert" class="text-gold-300" />
            <div class="space-y-1.5">
                <p>{{ __('Gold is shown at the world price of the metal. A jeweller asks for more, because the making cost and a profit are added.') }}</p>
                @if ($internetDollar)
                    <p>{{ __('Gold and silver are calculated with the world price and the office selling price of the dollar.') }}</p>
                @else
                    <p>{{ __('The internet dollar rate is usually lower than the bazaar rate, so gold and silver look cheaper too.') }}</p>
                @endif
            </div>
        </div>
    @endif

    <div class="space-y-1.5 px-5 py-4 text-xs leading-relaxed text-brand-200">
        <p>{{ __('Reference prices only. Trades use the real local bazaar price confirmed by the office.') }}</p>
        <p>{{ __('Gold and silver markets close on weekends and holidays, so the last price may be from the previous trading day.') }}</p>
        @if ($internetDollar)
            <p>{!! __('Internet rate for 100 dollars: :price (:time)', ['price' => e($internetDollar['price']), 'time' => '<time dir="ltr" class="whitespace-nowrap">'.e($internetDollar['updated_at']).'</time>']) !!}</p>
        @endif
        <p>
            {{ __('Exchange rates by') }}
            <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener noreferrer" class="underline underline-offset-2 hover:text-white">ExchangeRate-API</a>
        </p>
    </div>
</section>
