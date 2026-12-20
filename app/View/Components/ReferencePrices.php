<?php

namespace App\View\Components;

use App\Enums\AssetType;
use App\Models\ExchangeRate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class ReferencePrices extends Component
{
    /**
     * @var Collection<int, array{asset_name: string, price: string, unit: string, fetched_at: string}>
     */
    public Collection $prices;

    public function __construct()
    {
        $this->prices = ExchangeRate::query()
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
                'price' => $this->formatPrice($rate->price),
                'unit' => $rate->asset->asset_type === AssetType::Currency
                    ? __('per 1 USD')
                    : __('per gram'),
                'fetched_at' => $rate->fetched_at->format('Y-m-d H:i:s'),
            ]);
    }

    public function render(): View
    {
        return view('components.reference-prices');
    }

    private function formatPrice(string $price): string
    {
        [$integer, $fraction] = array_pad(explode('.', $price, 2), 2, '');
        $integer = ltrim($integer, '0') ?: '0';

        if (($fraction[0] ?? '0') >= '5') {
            $digits = str_split($integer);

            for ($index = count($digits) - 1; $index >= 0; $index--) {
                if ($digits[$index] !== '9') {
                    $digits[$index] = (string) ((int) $digits[$index] + 1);
                    break;
                }

                $digits[$index] = '0';

                if ($index === 0) {
                    array_unshift($digits, '1');
                }
            }

            $integer = implode('', $digits);
        }

        return preg_replace('/\\B(?=(\\d{3})+(?!\\d))/', ',', $integer) ?? $integer;
    }
}
