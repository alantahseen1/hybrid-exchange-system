<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\ExchangeRate;
use App\Support\DecimalNumber;
use LogicException;

class ReferencePriceResolver
{
    private const int CALCULATION_SCALE = 16;

    public function resolve(Asset $asset, Asset $counterAsset): ?string
    {
        if (! extension_loaded('bcmath')) {
            throw new LogicException('The BCMath PHP extension is required to resolve reference prices.');
        }

        $assetPrice = $asset->code === 'IQD'
            ? '1'
            : $this->latestPrice($asset);
        $counterPrice = $counterAsset->code === 'IQD'
            ? '1'
            : $this->latestPrice($counterAsset);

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

        $referencePrice = bcdiv($assetPrice, $counterPrice, self::CALCULATION_SCALE);
        $roundedPrice = bcadd($referencePrice, '0.00005', self::CALCULATION_SCALE);

        return bcadd($roundedPrice, '0', 4);
    }

    private function latestPrice(Asset $asset): ?string
    {
        return ExchangeRate::query()
            ->where('asset_id', $asset->id)
            ->latest('fetched_at')
            ->latest('id')
            ->value('price');
    }
}
