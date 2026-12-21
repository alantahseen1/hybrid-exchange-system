<?php

namespace App\View\Components;

use App\Enums\AssetType;
use App\Enums\AssetUnit;
use App\Models\Asset;
use App\Models\ExchangeRate;
use App\Support\AmountFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

class ReferencePrices extends Component
{
    public const string CACHE_KEY = 'reference-prices';

    /**
     * @var Collection<int, array{asset_name: string, price: string, unit: string, fetched_at: string}>
     */
    public Collection $prices;

    public function __construct()
    {
        // The prices change only when prices:fetch runs, and it clears this cache.
        $this->prices = collect(Cache::remember(self::CACHE_KEY, now()->addMinutes(10), $this->latestPrices(...)));
    }

    public function render(): View
    {
        return view('components.reference-prices');
    }

    /**
     * @return array<int, array{asset_name: string, price: string, unit: string, fetched_at: string}>
     */
    private function latestPrices(): array
    {
        // Reference prices are always in IQD.
        $iqd = new Asset(['code' => 'IQD', 'unit' => AssetUnit::Currency]);

        return ExchangeRate::query()
            ->with('asset')
            ->whereNotExists(function (QueryBuilder $query): void {
                $query->selectRaw('1')
                    ->from('exchange_rates as newer')
                    ->whereColumn('newer.asset_id', 'exchange_rates.asset_id')
                    ->where(function (QueryBuilder $query): void {
                        $query->whereColumn('newer.fetched_at', '>', 'exchange_rates.fetched_at')
                            ->orWhere(function (QueryBuilder $query): void {
                                $query->whereColumn('newer.fetched_at', '=', 'exchange_rates.fetched_at')
                                    ->whereColumn('newer.id', '>', 'exchange_rates.id');
                            });
                    });
            })
            ->orderBy('asset_id')
            ->get()
            ->map(fn (ExchangeRate $rate): array => [
                'asset_name' => $rate->asset->name,
                'price' => AmountFormatter::amount($rate->price, $iqd),
                'unit' => $rate->asset->asset_type === AssetType::Currency
                    ? __('per 1 USD')
                    : __('per gram'),
                'fetched_at' => $rate->fetched_at->format('Y-m-d H:i:s'),
            ])
            ->all();
    }
}
