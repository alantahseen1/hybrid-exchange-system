<?php

namespace App\Http\Controllers;

use App\Enums\AssetType;
use App\Enums\AuditAction;
use App\Enums\ClientDecision;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Http\Requests\TradeRequestAnswerRequest;
use App\Http\Requests\TradeRequestStoreRequest;
use App\Models\Asset;
use App\Models\Client;
use App\Models\TradeRequest;
use App\Services\AuditLogger;
use App\Services\ReferencePriceResolver;
use App\Support\AmountFormatter;
use App\Support\DecimalNumber;
use App\Support\StoredText;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClientTradeRequestController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ReferencePriceResolver $referencePriceResolver,
    ) {}

    public function index(): View
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);

        $tradeRequests = TradeRequest::query()
            ->where('client_id', $client->id)
            ->with(['asset', 'counterAsset'])
            ->latest()
            ->paginate(15);

        return view('client.trade-requests.index', compact('tradeRequests'));
    }

    public function create(): View
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);

        $assets = Asset::query()->orderBy('name')->get();
        $counterAssets = $assets->where('asset_type', AssetType::Currency);

        $referencePrices = $this->referencePriceResolver->forEveryTrade($assets, $counterAssets);

        // For the Max button. An asset without a balance row has a balance of zero.
        $amounts = $client->balances()->pluck('amount', 'asset_id');
        $balances = $assets->mapWithKeys(static fn (Asset $asset): array => [$asset->id => [
            'amount' => (string) ($amounts[$asset->id] ?? '0'),
            'text' => AmountFormatter::amount((string) ($amounts[$asset->id] ?? '0'), $asset),
        ]]);

        return view('client.trade-requests.create', compact('assets', 'counterAssets', 'referencePrices', 'balances'));
    }

    public function store(TradeRequestStoreRequest $request): RedirectResponse
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);

        $data = $request->validated();
        $quantity = $request->storedQuantity();
        $asset = Asset::query()->findOrFail($data['asset_id']);
        $counterAsset = Asset::query()->findOrFail($data['counter_asset_id']);

        $tradeRequest = DB::transaction(function () use ($client, $asset, $counterAsset, $data, $quantity): TradeRequest {
            $tradeType = TradeType::from($data['trade_type']);
            $referencePrice = $this->referencePriceResolver->resolve($asset, $counterAsset, $tradeType);

            if ($referencePrice === null) {
                throw ValidationException::withMessages([
                    'reference_price' => __('Prices are not available yet. Please try again later.'),
                ]);
            }

            $tradeRequest = TradeRequest::query()->create([
                'client_id' => $client->id,
                'trade_type' => $tradeType,
                'asset_id' => $asset->id,
                'counter_asset_id' => $counterAsset->id,
                'quantity' => $quantity,
                'reference_price' => $referencePrice,
                'client_decision' => ClientDecision::Pending,
                'status' => TradeRequestStatus::New,
            ]);

            $shownQuantity = $asset->isGold()
                ? StoredText::make(fn (): string => AmountFormatter::amount($quantity, $asset))
                : $quantity;
            $details = $tradeType->value.' '.$shownQuantity.' '.$asset->name
                .($tradeType === TradeType::Buy ? ', pay in ' : ', receive in ')
                .$counterAsset->code;

            $this->auditLogger->log(
                $client,
                AuditAction::RequestSent,
                $tradeRequest,
                $details.'.',
            );

            return $tradeRequest;
        });

        return redirect()
            ->route('client.trade-requests.show', $tradeRequest)
            ->with('success', __('Trade request sent.'));
    }

    public function show(TradeRequest $tradeRequest): View
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);
        abort_unless($tradeRequest->client_id === $client->id, 404);

        $tradeRequest->load([
            'asset',
            'counterAsset',
            'chatMessages' => fn ($query) => $query->with('sender')->orderBy('id'),
        ]);
        $priceTotal = $this->priceTotal($tradeRequest);

        return view('client.trade-requests.show', compact('tradeRequest', 'priceTotal'));
    }

    public function accept(TradeRequestAnswerRequest $request, TradeRequest $tradeRequest): RedirectResponse
    {
        return $this->answer($tradeRequest, ClientDecision::Accepted);
    }

    public function reject(TradeRequestAnswerRequest $request, TradeRequest $tradeRequest): RedirectResponse
    {
        return $this->answer($tradeRequest, ClientDecision::Rejected);
    }

    public function cancel(TradeRequest $tradeRequest): RedirectResponse
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);
        abort_unless($tradeRequest->client_id === $client->id, 404);

        DB::transaction(function () use ($tradeRequest, $client): void {
            $lockedRequest = TradeRequest::query()
                ->lockForUpdate()
                ->findOrFail($tradeRequest->id);

            if (
                $lockedRequest->client_decision !== ClientDecision::Pending
                || ! in_array($lockedRequest->status, [
                    TradeRequestStatus::New,
                    TradeRequestStatus::PriceSent,
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'status' => __('This request can no longer be cancelled.'),
                ]);
            }

            $lockedRequest->update(['status' => TradeRequestStatus::Cancelled]);
            $this->auditLogger->log(
                $client,
                AuditAction::Cancelled,
                $lockedRequest,
                'Cancelled by client '.$client->full_name.'.',
            );
        });

        return redirect()
            ->route('client.trade-requests.show', $tradeRequest)
            ->with('success', __('Trade request cancelled.'));
    }

    private function answer(TradeRequest $tradeRequest, ClientDecision $decision): RedirectResponse
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);
        abort_unless($tradeRequest->client_id === $client->id, 404);

        DB::transaction(function () use ($tradeRequest, $client, $decision): void {
            $lockedRequest = TradeRequest::query()
                ->lockForUpdate()
                ->findOrFail($tradeRequest->id);

            if (
                $lockedRequest->status !== TradeRequestStatus::PriceSent
                || $lockedRequest->client_decision !== ClientDecision::Pending
            ) {
                throw ValidationException::withMessages([
                    'status' => __('The price can no longer be accepted or rejected.'),
                ]);
            }

            $timestamp = now();
            $lockedRequest->update([
                'client_decision' => $decision,
                'decision_at' => $timestamp,
                'status' => $decision === ClientDecision::Accepted
                    ? TradeRequestStatus::Accepted
                    : TradeRequestStatus::Rejected,
            ]);

            $this->auditLogger->log(
                $client,
                $decision === ClientDecision::Accepted
                    ? AuditAction::Accepted
                    : AuditAction::Rejected,
                $lockedRequest,
                $decision === ClientDecision::Accepted
                    ? 'Client accepted the bazaar price.'
                    : 'Client rejected the bazaar price.',
            );
        });

        $message = $decision === ClientDecision::Accepted
            ? __('You accepted the price. The office will complete the trade.')
            : __('You rejected the price. You can send a new request.');

        return redirect()
            ->route('client.trade-requests.show', $tradeRequest)
            ->with('success', $message);
    }

    private function priceTotal(TradeRequest $tradeRequest): ?string
    {
        if ($tradeRequest->bazaar_price === null) {
            return null;
        }

        $total = DecimalNumber::multiplyAndRound(
            $tradeRequest->quantity,
            $tradeRequest->bazaar_price,
        );

        return $total === null ? null : AmountFormatter::amount($total, $tradeRequest->counterAsset);
    }
}
