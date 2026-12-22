<?php

namespace App\Services;

use App\Enums\TradeType;
use App\Models\Asset;
use App\Models\ExchangeRate;
use App\Support\DecimalNumber;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Turns the saved internet prices into the prices that people see.
 * When the office has saved its dollar prices, they replace the internet dollar rate everywhere.
 * The saved internet prices themselves never change.
 */
class ReferencePriceResolver
{
    private const int CALCULATION_SCALE = 16;

    public function __construct(private readonly OfficeDollarPrices $officeDollarPrices) {}

    /** The reference price of a new request: one unit of the asset, in the counter asset. */
    public function resolve(Asset $asset, Asset $counterAsset, TradeType $tradeType): ?string
    {
        // Dollars paid in dinars have an office price for each side of the trade.
        $officePrice = $this->officeDollarPrices->suggestion($tradeType, $asset, $counterAsset);

        if ($officePrice !== null) {
            return $officePrice['price'];
        }

        return $this->crossPrice($asset, $counterAsset, $this->latestPrices([$asset, $counterAsset]));
    }

    /**
     * The reference prices of every possible request, for the approximate total on the request form.
     *
     * @param  iterable<Asset>  $assets
     * @param  iterable<Asset>  $counterAssets
     * @return array<int, array<int, array{buy: string|null, sell: string|null}>> asset id, then counter asset id
     */
    public function forEveryTrade(iterable $assets, iterable $counterAssets): array
    {
        $latestPrices = $this->latestPrices($assets);
        $prices = [];

        foreach ($assets as $asset) {
            foreach ($counterAssets as $counterAsset) {
                if (! $asset->canBeTraded() || $asset->is($counterAsset)) {
                    continue;
                }

                foreach (TradeType::cases() as $tradeType) {
                    $prices[$asset->id][$counterAsset->id][$tradeType->value] =
                        $this->officeDollarPrices->suggestion($tradeType, $asset, $counterAsset)['price']
                        ?? $this->crossPrice($asset, $counterAsset, $latestPrices);
                }
            }
        }

        return $prices;
    }

    /**
     * @param  array<string, array{price: string, updated_at: Carbon}>  $prices
     */
    private function crossPrice(Asset $asset, Asset $counterAsset, array $prices): ?string
    {
        $assetPrice = $asset->code === 'IQD' ? '1' : ($prices[$asset->code]['price'] ?? null);
        $counterPrice = $counterAsset->code === 'IQD' ? '1' : ($prices[$counterAsset->code]['price'] ?? null);

        if ($assetPrice === null || $counterPrice === null) {
            return null;
        }

        $assetPrice = DecimalNumber::normalize($assetPrice);
        $counterPrice = DecimalNumber::normalize($counterPrice);

        if (
            $assetPrice === null
            || $counterPrice === null
            || ! DecimalNumber::isPositive($assetPrice)
            || ! DecimalNumber::isPositive($counterPrice)
        ) {
            return null;
        }

        return $this->divideAndRound($assetPrice, $counterPrice);
    }

    /**
     * The latest price of one dollar or one gram, in dinars, for each asset that has a price.
     * Gold and silver use the office selling price: it is what a client pays for the dollars that the metal costs.
     *
     * @param  iterable<Asset>  $assets
     * @return array<string, array{price: string, updated_at: Carbon}>
     */
    public function latestPrices(iterable $assets): array
    {
        $office = $this->officeDollarPrices->latest();
        $internetDollar = $office === null ? null : $this->internetDollar();
        $prices = [];

        foreach ($assets as $asset) {
            if ($office !== null && $asset->code === 'USD') {
                $prices[$asset->code] = ['price' => $office['sell'], 'updated_at' => $office['saved_at']];

                continue;
            }

            $rate = $asset->exchangeRates()->reference()->latest('fetched_at')->latest('id')->first();

            if ($rate !== null) {
                $prices[$asset->code] = [
                    // The saved price has the internet dollar rate inside it, so that is taken out first.
                    'price' => $office === null || $internetDollar === null
                        ? $rate->price
                        : $this->divideAndRound(
                            bcmul($rate->price, $office['sell'], self::CALCULATION_SCALE),
                            $internetDollar->price,
                        ),
                    'updated_at' => $rate->fetched_at,
                ];
            }
        }

        return $prices;
    }

    /** The latest internet dollar rate, which is also the rate inside the latest gold and silver prices. */
    public function internetDollar(): ?ExchangeRate
    {
        return ExchangeRate::query()->dollar()->reference()->latest('fetched_at')->latest('id')->first();
    }

    private function divideAndRound(string $dividend, string $divisor): string
    {
        if (! extension_loaded('bcmath')) {
            throw new LogicException('The BCMath PHP extension is required to resolve reference prices.');
        }

        $rounded = bcadd(bcdiv($dividend, $divisor, self::CALCULATION_SCALE), '0.00005', self::CALCULATION_SCALE);

        return bcadd($rounded, '0', 4);
    }
}
