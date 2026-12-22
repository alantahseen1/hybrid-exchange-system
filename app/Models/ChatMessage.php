<?php

namespace App\Models;

use App\Enums\SenderType;
use App\Support\AmountFormatter;
use App\Support\DecimalNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\App;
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

    /**
     * People write in their own language. Only the price message of the system is shown in the language of the reader,
     * from the price and quantity of the request, which can never change after the price is sent.
     */
    public function textFor(TradeRequest $tradeRequest): string
    {
        if (! $this->is_price_message || App::isLocale('en') || $tradeRequest->bazaar_price === null) {
            return $this->message_text;
        }

        $tradeRequest->loadMissing(['asset', 'counterAsset']);
        $total = DecimalNumber::multiplyAndRound($tradeRequest->quantity, $tradeRequest->bazaar_price);

        return $total === null ? $this->message_text : self::priceText(
            $tradeRequest->bazaar_price,
            $total,
            $tradeRequest->quantity,
            $tradeRequest->asset,
            $tradeRequest->counterAsset,
        );
    }

    public static function priceText(string $price, string $total, string $quantity, Asset $asset, Asset $counterAsset): string
    {
        return __('The bazaar price now is :price per 1 :unit. Total for :quantity: :total.', [
            'price' => AmountFormatter::amount(AmountFormatter::shownPrice($price, $asset), $counterAsset),
            'unit' => AmountFormatter::priceUnitInWords($asset),
            'quantity' => AmountFormatter::amount($quantity, $asset),
            'total' => AmountFormatter::amount($total, $counterAsset),
        ]);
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
