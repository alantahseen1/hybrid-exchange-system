<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Http\Requests\BazaarPriceStoreRequest;
use App\Http\Requests\TradeRequestIndexRequest;
use App\Models\ChatMessage;
use App\Models\ClientBalance;
use App\Models\TradeRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OfficeDollarPrices;
use App\Services\TransactionRecorder;
use App\Support\AmountFormatter;
use App\Support\DecimalNumber;
use App\Support\StoredText;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffTradeRequestController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly TransactionRecorder $transactionRecorder,
        private readonly OfficeDollarPrices $officePrices,
    ) {}

    public function index(TradeRequestIndexRequest $request): View
    {
        $data = $request->validated();

        $tradeRequests = TradeRequest::query()
            ->with(['client', 'asset', 'counterAsset'])
            ->when($data['search'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('client', function (Builder $query) use ($search): void {
                    $query->where('full_name', 'like', '%'.$search.'%');
                });
            })
            ->when($data['status'] ?? null, function (Builder $query, string $status): void {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('trade-requests.index', compact('tradeRequests'));
    }

    public function show(TradeRequest $tradeRequest): View
    {
        $tradeRequest->load([
            'client',
            'asset',
            'counterAsset',
            'priceEnteredBy',
            'transaction',
            'chatMessages' => fn ($query) => $query->with('sender')->orderBy('id'),
        ]);

        $priceTotal = $this->priceTotal($tradeRequest);

        $outgoingAsset = $tradeRequest->trade_type === TradeType::Buy
            ? $tradeRequest->counterAsset
            : $tradeRequest->asset;
        $outgoingBalance = AmountFormatter::amount(
            ClientBalance::query()
                ->where('client_id', $tradeRequest->client_id)
                ->where('asset_id', $outgoingAsset->id)
                ->first()
                ->amount ?? '0',
            $outgoingAsset,
        );

        $officePrice = $tradeRequest->status === TradeRequestStatus::New
            ? $this->officePrices->suggestion($tradeRequest->trade_type, $tradeRequest->asset, $tradeRequest->counterAsset)
            : null;

        return view('trade-requests.show', compact('tradeRequest', 'priceTotal', 'outgoingAsset', 'outgoingBalance', 'officePrice'));
    }

    public function complete(TradeRequest $tradeRequest): RedirectResponse
    {
        $staff = Auth::guard('web')->user();
        abort_unless($staff instanceof User, 403);

        $transaction = $this->transactionRecorder->complete($tradeRequest, $staff);

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('success', __('Trade completed.'));
    }

    public function sendPrice(BazaarPriceStoreRequest $request, TradeRequest $tradeRequest): RedirectResponse
    {
        $staff = Auth::guard('web')->user();
        abort_unless($staff instanceof User, 403);

        $price = $request->storedPrice();

        DB::transaction(function () use ($tradeRequest, $staff, $price): void {
            $lockedRequest = TradeRequest::query()
                ->lockForUpdate()
                ->findOrFail($tradeRequest->id);

            if ($lockedRequest->status !== TradeRequestStatus::New) {
                throw ValidationException::withMessages([
                    'bazaar_price' => __('A bazaar price can only be sent once while the request is new.'),
                ]);
            }

            $total = $this->transactionRecorder->total($lockedRequest->quantity, $price);

            $timestamp = now();
            $lockedRequest->update([
                'bazaar_price' => $price,
                'price_entered_by' => $staff->id,
                'price_sent_at' => $timestamp,
                'status' => TradeRequestStatus::PriceSent,
            ]);
            $lockedRequest->load(['asset', 'counterAsset']);

            $asset = $lockedRequest->asset;
            $counterAsset = $lockedRequest->counterAsset;
            $messageText = StoredText::make(
                fn (): string => ChatMessage::priceText($price, $total, $lockedRequest->quantity, $asset, $counterAsset),
            );

            $message = new ChatMessage([
                'trade_request_id' => $lockedRequest->id,
                'message_text' => $messageText,
                'is_price_message' => true,
                'sent_at' => $timestamp,
            ]);
            $message->sender()->associate($staff);
            $message->save();

            $this->auditLogger->log(
                $staff,
                AuditAction::PriceSent,
                $lockedRequest,
                StoredText::make(fn (): string => 'Bazaar price '.AmountFormatter::amount(AmountFormatter::shownPrice($price, $asset), $counterAsset)
                    .' per 1 '.AmountFormatter::priceUnitInWords($asset).'; total '.AmountFormatter::amount($total, $counterAsset).'.'),
            );
        });

        return redirect()
            ->route('trade-requests.show', $tradeRequest)
            ->with('success', __('Bazaar price sent.'));
    }

    public function cancel(TradeRequest $tradeRequest): RedirectResponse
    {
        $staff = Auth::guard('web')->user();
        abort_unless($staff instanceof User, 403);

        DB::transaction(function () use ($tradeRequest, $staff): void {
            $lockedRequest = TradeRequest::query()
                ->lockForUpdate()
                ->findOrFail($tradeRequest->id);

            if (! in_array($lockedRequest->status, [
                TradeRequestStatus::New,
                TradeRequestStatus::PriceSent,
                TradeRequestStatus::Accepted,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => __('This request can no longer be cancelled.'),
                ]);
            }

            $lockedRequest->update(['status' => TradeRequestStatus::Cancelled]);
            $this->auditLogger->log(
                $staff,
                AuditAction::Cancelled,
                $lockedRequest,
                'Cancelled by staff '.$staff->full_name.'.',
            );
        });

        return redirect()
            ->route('trade-requests.show', $tradeRequest)
            ->with('success', __('Trade request cancelled.'));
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
