<?php

namespace App\Models;

use App\Enums\ClientDecision;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TradeRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'trade_type',
        'asset_id',
        'counter_asset_id',
        'quantity',
        'reference_price',
        'bazaar_price',
        'price_entered_by',
        'price_sent_at',
        'client_decision',
        'decision_at',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trade_type' => TradeType::class,
            'quantity' => 'decimal:4',
            'reference_price' => 'decimal:4',
            'bazaar_price' => 'decimal:4',
            'price_sent_at' => 'datetime',
            'client_decision' => ClientDecision::class,
            'decision_at' => 'datetime',
            'status' => TradeRequestStatus::class,
        ];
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
    public function priceEnteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'price_entered_by');
    }

    /**
     * @return HasMany<ChatMessage, $this>
     */
    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    /**
     * @return HasOne<Transaction, $this>
     */
    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }
}
