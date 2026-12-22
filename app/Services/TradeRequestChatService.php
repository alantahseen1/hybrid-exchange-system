<?php

namespace App\Services;

use App\Enums\TradeRequestStatus;
use App\Models\ChatMessage;
use App\Models\TradeRequest;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TradeRequestChatService
{
    public function send(TradeRequest $tradeRequest, Model $sender, string $messageText): ChatMessage
    {
        return DB::transaction(function () use ($tradeRequest, $sender, $messageText): ChatMessage {
            $lockedRequest = TradeRequest::query()
                ->lockForUpdate()
                ->findOrFail($tradeRequest->id);

            if (! in_array($lockedRequest->status, [
                TradeRequestStatus::New,
                TradeRequestStatus::PriceSent,
                TradeRequestStatus::Accepted,
            ], true)) {
                throw ValidationException::withMessages([
                    'message_text' => __('Messages can only be sent while the request is open.'),
                ]);
            }

            $message = new ChatMessage([
                'trade_request_id' => $lockedRequest->id,
                'message_text' => $messageText,
                'is_price_message' => false,
                'sent_at' => now(),
            ]);
            $message->sender()->associate($sender);
            $message->save();

            return $message->load('sender');
        });
    }

    /**
     * @return Collection<int, ChatMessage>
     */
    public function messagesAfter(TradeRequest $tradeRequest, int $afterId): Collection
    {
        return ChatMessage::query()
            ->with('sender')
            ->where('trade_request_id', $tradeRequest->id)
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{id: int, sender_name: string, sender_type: string, message_text: string, is_price_message: bool, sent_at: string}
     */
    public function serialize(ChatMessage $message, TradeRequest $tradeRequest): array
    {
        return [
            'id' => $message->id,
            'sender_name' => $message->sender->full_name,
            'sender_type' => $message->sender_type->value,
            'message_text' => $message->textFor($tradeRequest),
            'is_price_message' => $message->is_price_message,
            'sent_at' => LocalTime::format($message->sent_at),
        ];
    }
}
