<?php

namespace App\Support;

use App\Models\Asset;

/**
 * The only place that formats balances, quantities, prices, and totals for people.
 * Adds thousands separators and the unit, and removes trailing zeros. It never rounds.
 */
class AmountFormatter
{
    /** Example: "1,250.5 USD" or "10 g". */
    public static function amount(string $amount, Asset $asset): string
    {
        return (DecimalNumber::formatWithThousands($amount) ?? $amount).' '.$asset->unitLabel();
    }

    /** The price of one unit of an asset. Example: "1,455 IQD / USD" or "150,000 IQD / g". */
    public static function price(string $price, Asset $asset, Asset $counterAsset): string
    {
        return self::amount($price, $counterAsset).' / '.$asset->unitLabel();
    }
}
