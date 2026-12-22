<?php

namespace App\Services;

use App\Enums\PriceType;
use App\Enums\TradeType;
use App\Models\Asset;
use App\Models\ExchangeRate;
use App\View\Components\ReferencePrices;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The two dollar prices of the office, in dinars, typed by staff.
 * They replace the internet dollar rate on the website and are suggested to staff.
 * The price of a trade is still the one that staff send or confirm.
 * People see and type the price of 100 dollars, like in the bazaar. It is saved, and used in trades, for 1 dollar.
 */
class OfficeDollarPrices
{
    private const string SHOWN_DOLLARS = '100';

    /** Both prices are for 1 dollar. */
    public function save(string $buy, string $sell): void
    {
        $usdId = Asset::query()->where('code', 'USD')->sole()->id;
        $savedAt = now();

        // One statement keeps the two rows together, also when two people save at the same moment.
        ExchangeRate::query()->insert([
            ['asset_id' => $usdId, 'price_type' => PriceType::OfficeBuy->value, 'price' => $buy, 'fetched_at' => $savedAt],
            ['asset_id' => $usdId, 'price_type' => PriceType::OfficeSell->value, 'price' => $sell, 'fetched_at' => $savedAt],
        ]);

        ReferencePrices::clearCache();
    }

    /**
     * @return array{buy: string, sell: string, saved_at: Carbon}|null
     */
    public function latest(): ?array
    {
        return $this->history(1)->first();
    }

    /**
     * Newest first. Both prices of one save have the same time.
     *
     * @return Collection<int, array{buy: string, sell: string, saved_at: Carbon}>
     */
    public function history(int $limit): Collection
    {
        return ExchangeRate::query()
            ->dollar()
            ->whereIn('price_type', [PriceType::OfficeBuy, PriceType::OfficeSell])
            ->latest('fetched_at')
            ->latest('id')
            ->limit($limit * 2)
            ->get()
            ->chunk(2)
            ->map(static fn (Collection $pair): array => [
                'buy' => $pair->firstWhere('price_type', PriceType::OfficeBuy)->price,
                'sell' => $pair->firstWhere('price_type', PriceType::OfficeSell)->price,
                'saved_at' => $pair->first()->fetched_at,
            ])
            ->values();
    }

    /**
     * The office price for a dollar trade that is paid in dinars, or null for any other trade.
     * The trade type is from the client's side: when the client buys, the office sells.
     *
     * @return array{price: string, saved_at: Carbon}|null
     */
    public function suggestion(TradeType $tradeType, Asset $asset, Asset $counterAsset): ?array
    {
        if ($asset->code !== 'USD' || $counterAsset->code !== 'IQD') {
            return null;
        }

        $prices = $this->latest();

        return $prices === null ? null : [
            'price' => self::inputValue($prices[$tradeType === TradeType::Buy ? 'sell' : 'buy']),
            'saved_at' => $prices['saved_at'],
        ];
    }

    /** The price of 1 dollar as the price of 100 dollars. */
    public static function forHundred(string $price): string
    {
        return bcmul($price, self::SHOWN_DOLLARS, 4);
    }

    /** The price of 100 dollars as the price of 1 dollar. It is exact, because the form allows only 2 decimals. */
    public static function forOne(string $hundredPrice): string
    {
        return bcdiv($hundredPrice, self::SHOWN_DOLLARS, 4);
    }

    /** "1700.0000" becomes "1700" for a number field. */
    public static function inputValue(string $price): string
    {
        return rtrim(rtrim($price, '0'), '.');
    }
}
