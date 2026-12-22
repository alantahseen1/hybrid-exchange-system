<?php

namespace App\Support;

use App\Enums\GoldUnit;
use App\Models\Asset;

/**
 * The only place that formats balances, quantities, prices, and totals for people.
 * Adds thousands separators and the unit, and removes trailing zeros. It never rounds.
 * Gold is shown in mithqal, the unit of the bazaar, with the saved grams next to it.
 */
class AmountFormatter
{
    /** Example: "1,250.5 USD", "80 mithqal (400 g)", or "10 g" of silver. */
    public static function amount(string $amount, Asset $asset): string
    {
        $saved = (DecimalNumber::formatWithThousands($amount) ?? $amount).' '.$asset->unitLabel();

        if (! $asset->isGold()) {
            return $saved;
        }

        return DecimalNumber::formatWithThousands(GoldUnit::Mithqal->fromGrams($amount)).' '.__('mithqal').' ('.$saved.')';
    }

    /** The price of one unit of an asset. Example: "1,455 IQD / USD" or "750,000 IQD / mithqal". */
    public static function price(string $price, Asset $asset, Asset $counterAsset): string
    {
        return self::amount(self::shownPrice($price, $asset), $counterAsset).' / '.self::priceUnit($asset);
    }

    /** The saved price of one gram of gold becomes the price of one mithqal. Other prices stay the same. */
    public static function shownPrice(string $price, Asset $asset): string
    {
        return $asset->isGold() ? GoldUnit::Mithqal->fromPricePerGram($price) : $price;
    }

    /** The unit that the shown price belongs to. */
    public static function priceUnit(Asset $asset): string
    {
        return $asset->isGold() ? __('mithqal') : $asset->unitLabel();
    }

    /** The same unit for a sentence, so that nobody has to know how heavy a mithqal is. */
    public static function priceUnitInWords(Asset $asset): string
    {
        return $asset->isGold() ? __('mithqal').' ('.GoldUnit::MITHQAL_GRAMS.' '.$asset->unitLabel().')' : $asset->unitLabel();
    }
}
