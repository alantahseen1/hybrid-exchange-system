<?php

namespace Database\Seeders;

use App\Enums\AssetType;
use App\Enums\AssetUnit;
use App\Models\Asset;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $assets = [
            ['name' => 'US Dollar', 'code' => 'USD', 'asset_type' => AssetType::Currency, 'purity' => null, 'unit' => AssetUnit::Currency],
            ['name' => 'Iraqi Dinar', 'code' => 'IQD', 'asset_type' => AssetType::Currency, 'purity' => null, 'unit' => AssetUnit::Currency],
            ['name' => 'Gold 24K', 'code' => 'GOLD24K', 'asset_type' => AssetType::Gold, 'purity' => 24, 'unit' => AssetUnit::Gram],
            ['name' => 'Gold 21K', 'code' => 'GOLD21K', 'asset_type' => AssetType::Gold, 'purity' => 21, 'unit' => AssetUnit::Gram],
            ['name' => 'Gold 18K', 'code' => 'GOLD18K', 'asset_type' => AssetType::Gold, 'purity' => 18, 'unit' => AssetUnit::Gram],
            ['name' => 'Silver 999', 'code' => 'SILVER999', 'asset_type' => AssetType::Silver, 'purity' => 999, 'unit' => AssetUnit::Gram],
            ['name' => 'Silver 925', 'code' => 'SILVER925', 'asset_type' => AssetType::Silver, 'purity' => 925, 'unit' => AssetUnit::Gram],
        ];

        foreach ($assets as $asset) {
            Asset::updateOrCreate(
                ['code' => $asset['code']],
                $asset,
            );
        }
    }
}
