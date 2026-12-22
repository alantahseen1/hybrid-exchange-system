<?php

namespace App\View\Components;

use App\Enums\AssetType;
use App\Enums\AssetUnit;
use App\Enums\GoldUnit;
use App\Models\Asset;
use App\Services\OfficeDollarPrices;
use App\Services\ReferencePriceResolver;
use App\Support\AmountFormatter;
use App\Support\LocalTime;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

class ReferencePrices extends Component
{
    private const string CACHE_KEY = 'shown-prices-per-100:';

    /** The local market prices gold by the mithqal. Prices are saved for one gram. */

    /**
     * One row for each asset. The dollar has two amounts when the office has saved its prices.
     *
     * @var Collection<int, array{asset_name: string, unit: string|null, is_metal: bool, amounts: array<int, array{price: string, label: string}>, note: string|null, updated_at: string}>
     */
    public Collection $prices;

    /**
     * Set only when the office prices replace the internet dollar rate, which then moves to the small text.
     *
     * @var array{price: string, updated_at: string}|null
     */
    public ?array $internetDollar;

    public function __construct(ReferencePriceResolver $resolver, OfficeDollarPrices $officeDollarPrices)
    {
        // The prices change only when prices:fetch runs or staff save office prices, and both clear this cache.
        $shown = Cache::remember(
            self::cacheKey(App::getLocale()),
            now()->addMinutes(10),
            fn (): array => $this->shownPrices($resolver, $officeDollarPrices->latest()),
        );

        $this->prices = collect($shown['prices']);
        $this->internetDollar = $shown['internet_dollar'];
    }

    public static function clearCache(): void
    {
        foreach (array_keys(config('app.locales')) as $locale) {
            Cache::forget(self::cacheKey($locale));
        }
    }

    private static function cacheKey(string $locale): string
    {
        return self::CACHE_KEY.$locale;
    }

    public function render(): View
    {
        return view('components.reference-prices');
    }

    /**
     * @param  array{buy: string, sell: string, saved_at: Carbon}|null  $office
     * @return array{prices: array<int, array<string, mixed>>, internet_dollar: array{price: string, updated_at: string}|null}
     */
    private function shownPrices(ReferencePriceResolver $resolver, ?array $office): array
    {
        $assets = Asset::query()->orderBy('id')->get();
        // One small indexed query for each asset stays fast, however many old prices are saved.
        $latest = $resolver->latestPrices($assets);
        $internetDollar = $office === null ? null : $resolver->internetDollar();

        return [
            'prices' => $assets
                ->filter(static fn (Asset $asset): bool => isset($latest[$asset->code]))
                ->map(fn (Asset $asset): array => $this->row($asset, $latest[$asset->code], $office))
                ->values()
                ->all(),
            'internet_dollar' => $internetDollar === null ? null : [
                'price' => $this->hundredDollars($internetDollar->price),
                'updated_at' => LocalTime::format($internetDollar->fetched_at, 'Y-m-d H:i:s'),
            ],
        ];
    }

    /**
     * @param  array{price: string, updated_at: Carbon}  $latest
     * @param  array{buy: string, sell: string, saved_at: Carbon}|null  $office
     * @return array{asset_name: string, unit: string|null, is_metal: bool, amounts: array<int, array{price: string, label: string}>, note: string|null, updated_at: string}
     */
    private function row(Asset $asset, array $latest, ?array $office): array
    {
        $price = $this->dinars($latest['price']);

        // The unit is next to the name when it belongs to both amounts of a row.
        [$amounts, $note, $unit] = match (true) {
            $asset->asset_type === AssetType::Gold => [
                [[
                    'price' => $this->dinars(bcmul($latest['price'], GoldUnit::MITHQAL_GRAMS, 4)),
                    'label' => __('per mithqal (:grams g)', ['grams' => GoldUnit::MITHQAL_GRAMS]),
                ]],
                __(':price per gram', ['price' => $price]),
                null,
            ],
            $asset->asset_type === AssetType::Silver => [[['price' => $price, 'label' => __('per gram')]], null, null],
            $office === null => [[['price' => $this->hundredDollars($latest['price']), 'label' => __('per 100 USD, internet rate')]], null, null],
            default => [
                [
                    ['price' => $this->hundredDollars($office['buy']), 'label' => __('The office buys')],
                    ['price' => $this->hundredDollars($office['sell']), 'label' => __('The office sells')],
                ],
                null,
                __('per 100 USD'),
            ],
        };

        return [
            'asset_name' => __($asset->name),
            'unit' => $unit,
            'is_metal' => $asset->asset_type !== AssetType::Currency,
            'amounts' => $amounts,
            'note' => $note,
            'updated_at' => LocalTime::format($latest['updated_at'], 'Y-m-d H:i:s'),
        ];
    }

    /** The local market prices the dollar by the hundred. */
    private function hundredDollars(string $price): string
    {
        return $this->dinars(OfficeDollarPrices::forHundred($price));
    }

    /** Reference prices are always in IQD. */
    private function dinars(string $amount): string
    {
        return AmountFormatter::amount($amount, new Asset(['code' => 'IQD', 'unit' => AssetUnit::Currency]));
    }
}
