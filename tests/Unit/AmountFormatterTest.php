<?php

namespace Tests\Unit;

use App\Enums\AssetUnit;
use App\Models\Asset;
use App\Support\AmountFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AmountFormatterTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_amounts_are_readable_and_never_rounded(string $amount, string $code, AssetUnit $unit, string $expected): void
    {
        $this->assertSame($expected, AmountFormatter::amount($amount, new Asset(['code' => $code, 'unit' => $unit, 'asset_type' => $code === 'GOLD21K' ? 'gold' : 'currency'])));
    }

    public static function amounts(): array
    {
        return [
            ['1500000.0000', 'IQD', AssetUnit::Currency, '1,500,000 IQD'],
            ['1250.5000', 'USD', AssetUnit::Currency, '1,250.5 USD'],
            ['10.0000', 'GOLD21K', AssetUnit::Gram, '2 mithqal (10 g)'],
            ['0.0001', 'GOLD21K', AssetUnit::Gram, '0.00002 mithqal (0.0001 g)'],
            ['9999999999999999.9999', 'GOLD21K', AssetUnit::Gram, '1,999,999,999,999,999.99998 mithqal (9,999,999,999,999,999.9999 g)'],
            ['0.0000', 'USD', AssetUnit::Currency, '0 USD'],
            ['0.0001', 'SILVER925', AssetUnit::Gram, '0.0001 g'],
            ['9999999999999999.9999', 'IQD', AssetUnit::Currency, '9,999,999,999,999,999.9999 IQD'],
        ];
    }

    public function test_price_shows_both_units(): void
    {
        $iqd = new Asset(['code' => 'IQD', 'unit' => AssetUnit::Currency]);
        $gold = new Asset(['code' => 'GOLD21K', 'unit' => AssetUnit::Gram, 'asset_type' => 'gold']);
        $silver = new Asset(['code' => 'SILVER925', 'unit' => AssetUnit::Gram, 'asset_type' => 'silver']);

        $this->assertSame('750,001.25 IQD / mithqal', AmountFormatter::price('150000.2500', $gold, $iqd));
        $this->assertSame('2,500.25 IQD / g', AmountFormatter::price('2500.2500', $silver, $iqd));
    }
}
