<?php

namespace App\Models;

use App\Enums\AssetType;
use App\Enums\AssetUnit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'name',
        'code',
        'asset_type',
        'purity',
        'unit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'asset_type' => AssetType::class,
            'unit' => AssetUnit::class,
            'purity' => 'integer',
        ];
    }

    /**
     * @return HasMany<ExchangeRate, $this>
     */
    public function exchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    /**
     * @return HasMany<ClientBalance, $this>
     */
    public function clientBalances(): HasMany
    {
        return $this->hasMany(ClientBalance::class);
    }

    /**
     * @return HasMany<TradeRequest, $this>
     */
    public function tradeRequests(): HasMany
    {
        return $this->hasMany(TradeRequest::class);
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
