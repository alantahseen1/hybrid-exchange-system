<?php

namespace App\Models;

use App\Enums\PriceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRate extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'asset_id',
        'price_type',
        'price',
        'fetched_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_type' => PriceType::class,
            'price' => 'decimal:4',
            'fetched_at' => 'datetime',
        ];
    }

    /**
     * Only prices from the internet, never the prices typed by the office.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeReference(Builder $query): void
    {
        $query->where('price_type', PriceType::Reference);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeDollar(Builder $query): void
    {
        $query->where('asset_id', Asset::query()->select('id')->where('code', 'USD'));
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
