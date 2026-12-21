<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessagePollRequest;
use App\Http\Requests\ChatMessageStoreRequest;
use App\Models\Client;
use App\Models\TradeRequest;
use App\Services\TradeRequestChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ClientTradeRequestChatController extends Controller
{
    public function __construct(private readonly TradeRequestChatService $chatService) {}

    public function store(ChatMessageStoreRequest $request, TradeRequest $tradeRequest): JsonResponse
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);
        abort_unless($tradeRequest->client_id === $client->id, 404);

        $message = $this->chatService->send(
            $tradeRequest,
            $client,
            $request->validated('message_text'),
        );

        return response()->json([
            'message' => $this->chatService->serialize($message),
        ], 201);
    }

    public function poll(ChatMessagePollRequest $request, TradeRequest $tradeRequest): JsonResponse
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);
        abort_unless($tradeRequest->client_id === $client->id, 404);

        $tradeRequest->refresh();
        $messages = $this->chatService->messagesAfter(
            $tradeRequest,
            (int) ($request->validated('after_id') ?? 0),
        );

        return response()->json([
            'status' => $tradeRequest->status->value,
            'messages' => $messages->map(
                fn ($message): array => $this->chatService->serialize($message),
            )->values(),
        ]);
    }
}
