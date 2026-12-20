<?php

namespace App\Models;

use App\Enums\TradeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Transaction extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'trade_request_id',
        'client_id',
        'trade_type',
        'asset_id',
        'counter_asset_id',
        'quantity',
        'agreed_price',
        'total_amount',
        'executed_by',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trade_type' => TradeType::class,
            'quantity' => 'decimal:4',
            'agreed_price' => 'decimal:4',
            'total_amount' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (Transaction $transaction): void {
            throw new LogicException('Transactions cannot be updated.');
        });

        static::deleting(static function (Transaction $transaction): void {
            throw new LogicException('Transactions cannot be deleted.');
        });
    }

    /**
     * @return BelongsTo<TradeRequest, $this>
     */
    public function tradeRequest(): BelongsTo
    {
        return $this->belongsTo(TradeRequest::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function counterAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'counter_asset_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function executedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }
}
