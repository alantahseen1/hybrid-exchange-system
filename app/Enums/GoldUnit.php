<?php

namespace App\Enums;

/**
 * People in Kurdistan count and price gold by the mithqal. The database always keeps grams and the price of one gram,
 * so typed numbers are converted here. Both conversions are exact: no digit is lost.
 */
enum GoldUnit: string
{
    case Mithqal = 'mithqal';
    case Gram = 'gram';

    public const string MITHQAL_GRAMS = '5';

    /** A price per mithqal with more decimals would not fit in the 4 decimals of the price per gram. */
    public const int MITHQAL_PRICE_DECIMALS = 3;

    public function label(): string
    {
        return $this === self::Mithqal ? __('Mithqal (:grams g)', ['grams' => self::MITHQAL_GRAMS]) : __('Gram');
    }

    public function toGrams(string $quantity): string
    {
        return $this === self::Mithqal ? bcmul($quantity, self::MITHQAL_GRAMS, 4) : $quantity;
    }

    public function fromGrams(string $grams): string
    {
        return $this === self::Mithqal ? bcdiv($grams, self::MITHQAL_GRAMS, 5) : $grams;
    }

    public function toPricePerGram(string $price): string
    {
        return $this === self::Mithqal ? bcdiv($price, self::MITHQAL_GRAMS, 4) : $price;
    }

    public function fromPricePerGram(string $price): string
    {
        return $this === self::Mithqal ? bcmul($price, self::MITHQAL_GRAMS, 4) : $price;
    }
}
