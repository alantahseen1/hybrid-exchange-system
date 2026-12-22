<?php

namespace App\Services;

use App\Enums\SenderType;
use App\Enums\TradeRequestStatus;
use App\Models\ChatMessage;
use App\Models\Client;
use App\Models\TradeRequest;
use App\Support\AmountFormatter;
use App\Support\LocalTime;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * What waits for a person: requests without a price for staff, prices without an answer for a client, and chats where
 * the other side wrote last. It is read from the existing tables, and the browser remembers what was already seen.
 * Open pages ask for it again and again, so it uses only a few small queries.
 *
 * @phpstan-type Item array{key: string, marker: string, kind: string, request_id: int, title: string, name: string, text: string, time: string, sort: string, url: string}
 */
class NotificationFeed
{
    private const int MOST_ITEMS = 20;

    private const array OPEN = [TradeRequestStatus::New, TradeRequestStatus::PriceSent, TradeRequestStatus::Accepted];

    /**
     * @return array{waiting: int, items: list<Item>}
     */
    public function forStaff(): array
    {
        $new = TradeRequest::query()->where('status', TradeRequestStatus::New);
        $requests = $new->clone()->with(['client', 'asset'])->latest('id')->limit(self::MOST_ITEMS)->get()
            ->map(fn (TradeRequest $request): array => $this->item(
                'request', $request->id, $request->id, $request->created_at,
                __('New trade request'), $request->client->full_name, $this->trade($request), 'trade-requests.show',
            ));

        return $this->feed($new->count(), $requests, $this->chats(SenderType::Client, 'trade-requests.show'));
    }

    /**
     * @return array{waiting: int, items: list<Item>}
     */
    public function forClient(Client $client): array
    {
        $priced = TradeRequest::query()->where('client_id', $client->id)->where('status', TradeRequestStatus::PriceSent);
        $prices = $priced->clone()->with(['asset', 'counterAsset'])->latest('price_sent_at')->limit(self::MOST_ITEMS)->get()
            ->map(fn (TradeRequest $request): array => $this->item(
                'price', $request->id, $request->id, $request->price_sent_at,
                __('The office sent you a price'),
                AmountFormatter::price((string) $request->bazaar_price, $request->asset, $request->counterAsset),
                $this->trade($request), 'client.trade-requests.show',
            ));

        return $this->feed($priced->count(), $prices, $this->chats(SenderType::Staff, 'client.trade-requests.show', $client));
    }

    /**
     * The last message of every open chat, when the other side wrote it. A price message has its own notification.
     *
     * @return Collection<int, Item>
     */
    private function chats(SenderType $from, string $route, ?Client $client = null): Collection
    {
        $lastMessages = ChatMessage::query()
            ->selectRaw('max(chat_messages.id)')
            ->join('trade_requests', 'trade_requests.id', '=', 'chat_messages.trade_request_id')
            ->whereIn('trade_requests.status', self::OPEN)
            ->when($client, fn (Builder $query, Client $client): Builder => $query->where('trade_requests.client_id', $client->id))
            ->groupBy('chat_messages.trade_request_id');

        return ChatMessage::query()
            ->with('sender')
            ->whereIn('id', $lastMessages)
            ->where('sender_type', $from)
            ->where('is_price_message', false)
            ->latest('id')
            ->limit(self::MOST_ITEMS)
            ->get()
            ->map(fn (ChatMessage $message): array => $this->item(
                'chat', $message->trade_request_id, $message->id, $message->sent_at,
                __('New message in request #:number', ['number' => $message->trade_request_id]),
                $message->sender->full_name, Str::limit(Str::squish($message->message_text), 80), $route,
            ))
            ->toBase();
    }

    private function trade(TradeRequest $request): string
    {
        return __(':type: :quantity, :asset', [
            'type' => __(ucwords($request->trade_type->value)),
            'quantity' => AmountFormatter::amount($request->quantity, $request->asset),
            'asset' => __($request->asset->name),
        ]);
    }

    /**
     * @return Item
     */
    private function item(string $kind, int $requestId, int $id, DateTimeInterface $time, string $title, string $name, string $text, string $route): array
    {
        return [
            'key' => $kind.':'.$requestId,
            // Changes when there is something newer, for example the next message of the same chat.
            'marker' => $id.'-'.$time->getTimestamp(),
            'kind' => $kind,
            'request_id' => $requestId,
            'title' => $title,
            'name' => $name,
            'text' => $text,
            'time' => LocalTime::format($time),
            'sort' => LocalTime::format($time, 'YmdHis'),
            'url' => route($route, $requestId),
        ];
    }

    /**
     * @param  Collection<int, Item>  $waiting
     * @param  Collection<int, Item>  $chats
     * @return array{waiting: int, items: list<Item>}
     */
    private function feed(int $count, Collection $waiting, Collection $chats): array
    {
        return [
            'waiting' => $count,
            'items' => $waiting->toBase()->concat($chats)->sortByDesc('sort')->values()->all(),
        ];
    }
}
