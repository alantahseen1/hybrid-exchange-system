<?php

namespace App\Http\Controllers;

use App\Enums\AssetType;
use App\Enums\AuditAction;
use App\Enums\ClientDecision;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Http\Requests\TradeRequestStoreRequest;
use App\Models\Asset;
use App\Models\Client;
use App\Models\TradeRequest;
use App\Services\AuditLogger;
use App\Services\ReferencePriceResolver;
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
        $assets = Asset::query()->orderBy('name')->get();
        $counterAssets = $assets->where('asset_type', AssetType::Currency);
        $assetUnits = $assets->mapWithKeys(static fn (Asset $asset): array => [
            (string) $asset->id => $asset->asset_type === AssetType::Currency
                ? __('currency units')
                : __('grams'),
        ]);

        return view('client.trade-requests.create', compact('assets', 'counterAssets', 'assetUnits'));
    }

    public function store(TradeRequestStoreRequest $request): RedirectResponse
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);

        $data = $request->validated();
        $asset = Asset::query()->findOrFail($data['asset_id']);
        $counterAsset = Asset::query()->findOrFail($data['counter_asset_id']);

        $tradeRequest = DB::transaction(function () use ($client, $asset, $counterAsset, $data): TradeRequest {
            $referencePrice = $this->referencePriceResolver->resolve($asset, $counterAsset);

            if ($referencePrice === null) {
                throw ValidationException::withMessages([
                    'reference_price' => __('Prices are not available yet. Please try again later.'),
                ]);
            }

            $tradeRequest = TradeRequest::query()->create([
                'client_id' => $client->id,
                'trade_type' => $data['trade_type'],
                'asset_id' => $asset->id,
                'counter_asset_id' => $counterAsset->id,
                'quantity' => $data['quantity'],
                'reference_price' => $referencePrice,
                'client_decision' => ClientDecision::Pending,
                'status' => TradeRequestStatus::New,
            ]);

            $tradeType = TradeType::from($data['trade_type']);
            $details = $tradeType->value.' '.$data['quantity'].' '.$asset->name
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

        $tradeRequest->load(['asset', 'counterAsset']);

        return view('client.trade-requests.show', compact('tradeRequest'));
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
}
