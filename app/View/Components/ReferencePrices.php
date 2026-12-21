<?php

namespace App\View\Components;

use App\Enums\AssetType;
use App\Enums\AssetUnit;
use App\Models\Asset;
use App\Models\ExchangeRate;
use App\Support\AmountFormatter;
use Illuminate\Contracts\View\View;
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

        // One small indexed query for each asset stays fast, however many old prices are saved.
        return Asset::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Asset $asset): ?ExchangeRate => $asset->exchangeRates()
                ->latest('fetched_at')
                ->latest('id')
                ->first()
                ?->setRelation('asset', $asset))
            ->filter()
            ->values()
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
