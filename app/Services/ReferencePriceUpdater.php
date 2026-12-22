<?php

namespace App\Services;

use App\Enums\AssetType;
use App\Enums\PriceType;
use App\Models\Asset;
use App\Models\ExchangeRate;
use App\View\Components\ReferencePrices;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class ReferencePriceUpdater
{
    private const int CALCULATION_SCALE = 16;

    private const string TROY_OUNCE_GRAMS = '31.1034768';

    private const int GOLD_BASE_PURITY = 24;

    private const int SILVER_BASE_PURITY = 999;

    private const int USD_RATE_HOURS = 6;

    private const string MAX_DECIMAL_VALUE = '9999999999999999.9999';

    public function __construct(
        private readonly RealMarketClient $realMarketClient,
        private readonly ExchangeRateClient $exchangeRateClient,
    ) {}

    public function update(): int
    {
        if (! extension_loaded('bcmath')) {
            throw new LogicException('The BCMath PHP extension is required to fetch reference prices.');
        }

        $usd = Asset::query()
            ->where('code', 'USD')
            ->where('asset_type', AssetType::Currency->value)
            ->first();
        $goldAssets = Asset::query()->where('asset_type', AssetType::Gold->value)->get();
        $silverAssets = Asset::query()->where('asset_type', AssetType::Silver->value)->get();

        $goldBase = $goldAssets->firstWhere('purity', self::GOLD_BASE_PURITY);
        $silverBase = $silverAssets->firstWhere('purity', self::SILVER_BASE_PURITY);

        if (
            $usd === null
            || $goldBase === null
            || $silverBase === null
            || ! $this->hasPurities($goldAssets, [24, 21, 18])
            || ! $this->hasPurities($silverAssets, [999, 925])
        ) {
            throw new ReferencePriceException(null, 'asset_configuration_error');
        }

        // The dollar rate changes only once a day, so a recent saved rate is used again and keeps its own time.
        $savedUsdToIqd = ExchangeRate::query()
            ->reference()
            ->where('asset_id', $usd->id)
            ->where('fetched_at', '>', now()->subHours(self::USD_RATE_HOURS))
            ->latest('fetched_at')
            ->latest('id')
            ->value('price');
        $usdToIqd = $savedUsdToIqd ?? $this->exchangeRateClient->usdToIqd();
        $goldClosePrice = $this->realMarketClient->closePrice('XAUUSD');
        $silverClosePrice = $this->realMarketClient->closePrice('XAGUSD');

        $gold24Price = bcdiv(
            bcmul($goldClosePrice, $usdToIqd, self::CALCULATION_SCALE),
            self::TROY_OUNCE_GRAMS,
            self::CALCULATION_SCALE,
        );
        $silver999Price = bcdiv(
            bcmul($silverClosePrice, $usdToIqd, self::CALCULATION_SCALE),
            self::TROY_OUNCE_GRAMS,
            self::CALCULATION_SCALE,
        );

        $prices = [
            ...($savedUsdToIqd === null ? [[$usd, $usdToIqd]] : []),
            ...$this->pricesForPurities($goldAssets, $gold24Price, (string) $goldBase->purity),
            ...$this->pricesForPurities($silverAssets, $silver999Price, (string) $silverBase->purity),
        ];

        $rows = [];
        foreach ($prices as [$asset, $price]) {
            $roundedPrice = $this->roundPrice($price);
            if (bccomp($roundedPrice, self::MAX_DECIMAL_VALUE, 4) > 0) {
                throw new ReferencePriceException(null, 'calculated_price_out_of_range');
            }

            $rows[] = [
                'asset_id' => $asset->id,
                'price' => $roundedPrice,
            ];
        }

        $fetchedAt = now();

        DB::transaction(function () use ($rows, $fetchedAt): void {
            foreach ($rows as $row) {
                ExchangeRate::query()->create([
                    ...$row,
                    'price_type' => PriceType::Reference,
                    'fetched_at' => $fetchedAt,
                ]);
            }
        });

        ReferencePrices::clearCache();

        return count($rows);
    }

    /**
     * @param  Collection<int, Asset>  $assets
     * @return array<int, array{0: Asset, 1: string}>
     */
    private function pricesForPurities(Collection $assets, string $basePrice, string $basePurity): array
    {
        return $assets
            ->map(static function (Asset $asset) use ($basePrice, $basePurity): array {
                if ($asset->purity === null || $asset->purity <= 0) {
                    throw new ReferencePriceException(null, 'asset_configuration_error');
                }

                $price = bcdiv(
                    bcmul($basePrice, (string) $asset->purity, self::CALCULATION_SCALE),
                    $basePurity,
                    self::CALCULATION_SCALE,
                );

                return [$asset, $price];
            })
            ->all();
    }

    private function roundPrice(string $price): string
    {
        $rounded = bcadd($price, '0.00005', self::CALCULATION_SCALE);

        return bcadd($rounded, '0', 4);
    }

    /**
     * @param  Collection<int, Asset>  $assets
     * @param  array<int, int>  $purities
     */
    private function hasPurities(Collection $assets, array $purities): bool
    {
        foreach ($purities as $purity) {
            if ($assets->firstWhere('purity', $purity) === null) {
                return false;
            }
        }

        return true;
    }
}
