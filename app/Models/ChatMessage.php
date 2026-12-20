<?php

namespace App\Models;

use App\Enums\SenderType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class ChatMessage extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'trade_request_id',
        'sender_type',
        'sender_id',
        'message_text',
        'is_price_message',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sender_type' => SenderType::class,
            'is_price_message' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (ChatMessage $chatMessage): void {
            throw new LogicException('Chat messages cannot be updated.');
        });

        static::deleting(static function (ChatMessage $chatMessage): void {
            throw new LogicException('Chat messages cannot be deleted.');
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
     * @return MorphTo<Model, $this>
     */
    public function sender(): MorphTo
    {
        return $this->morphTo();
    }
}
