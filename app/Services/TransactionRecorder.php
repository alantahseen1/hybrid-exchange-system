<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\ClientStatus;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\TradeRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmountFormatter;
use App\Support\DecimalNumber;
use App\Support\StoredText;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionRecorder
{
    /** The largest value that fits in a decimal(20,4) column. */
    private const string MAX_AMOUNT = '9999999999999999.9999';

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Complete an accepted trade request and update both client balances.
     *
     * The client row is locked before the balance rows, in the same order as the manual balance entry.
     */
    public function complete(TradeRequest $tradeRequest, User $staff): Transaction
    {
        return DB::transaction(function () use ($tradeRequest, $staff): Transaction {
            $lockedRequest = TradeRequest::query()
                ->lockForUpdate()
                ->findOrFail($tradeRequest->id);

            if ($lockedRequest->status !== TradeRequestStatus::Accepted || $lockedRequest->bazaar_price === null) {
                throw ValidationException::withMessages([
                    'status' => __('Only an accepted request can be completed.'),
                ]);
            }

            $client = Client::query()->lockForUpdate()->findOrFail($lockedRequest->client_id);

            if ($client->status !== ClientStatus::Active) {
                throw ValidationException::withMessages([
                    'status' => __('The trade cannot be completed because the client is inactive.'),
                ]);
            }

            $lockedRequest->load(['asset', 'counterAsset']);
            $total = $this->total($lockedRequest->quantity, $lockedRequest->bazaar_price);

            $this->moveBalances($client, $lockedRequest, $total);

            $transaction = Transaction::query()->create([
                'trade_request_id' => $lockedRequest->id,
                'client_id' => $client->id,
                'trade_type' => $lockedRequest->trade_type,
                'asset_id' => $lockedRequest->asset_id,
                'counter_asset_id' => $lockedRequest->counter_asset_id,
                'quantity' => $lockedRequest->quantity,
                'agreed_price' => $lockedRequest->bazaar_price,
                'total_amount' => $total,
                'executed_by' => $staff->id,
            ]);

            $lockedRequest->update(['status' => TradeRequestStatus::Completed]);

            $this->auditLogger->log(
                $staff,
                AuditAction::Completed,
                $transaction,
                'Request #'.$lockedRequest->id.': '.$this->describe($transaction),
            );

            return $transaction;
        });
    }

    /**
     * Record a walk-in trade. No client balance changes.
     *
     * @param  array{trade_type: string, asset_id: int|string, counter_asset_id: int|string, quantity: string, agreed_price: string}  $data
     */
    public function recordWalkIn(array $data, User $staff): Transaction
    {
        return DB::transaction(function () use ($data, $staff): Transaction {
            $transaction = Transaction::query()->create([
                'trade_request_id' => null,
                'client_id' => null,
                'trade_type' => TradeType::from($data['trade_type']),
                'asset_id' => $data['asset_id'],
                'counter_asset_id' => $data['counter_asset_id'],
                'quantity' => $data['quantity'],
                'agreed_price' => $data['agreed_price'],
                'total_amount' => $this->total($data['quantity'], $data['agreed_price']),
                'executed_by' => $staff->id,
            ]);

            $this->auditLogger->log(
                $staff,
                AuditAction::WalkInTradeRecorded,
                $transaction,
                'Walk-in: '.$this->describe($transaction),
            );

            return $transaction;
        });
    }

    /**
     * Calculate the total, and refuse one that is zero after rounding or too large to be stored.
     */
    public function total(string $quantity, string $price): string
    {
        $total = DecimalNumber::multiplyAndRound($quantity, $price);

        if ($total === null || bccomp($total, '0', 4) <= 0 || bccomp($total, self::MAX_AMOUNT, 4) > 0) {
            throw ValidationException::withMessages([
                'total' => __('The total is too small or too large. Check the quantity and the price.'),
            ]);
        }

        return $total;
    }

    private function moveBalances(Client $client, TradeRequest $tradeRequest, string $total): void
    {
        $isBuy = $tradeRequest->trade_type === TradeType::Buy;
        $outgoingAsset = $isBuy ? $tradeRequest->counterAsset : $tradeRequest->asset;
        $incomingAsset = $isBuy ? $tradeRequest->asset : $tradeRequest->counterAsset;
        $outgoingAmount = $isBuy ? $total : $tradeRequest->quantity;
        $incomingAmount = $isBuy ? $tradeRequest->quantity : $total;

        $balances = ClientBalance::query()
            ->where('client_id', $client->id)
            ->whereIn('asset_id', [$outgoingAsset->id, $incomingAsset->id])
            ->orderBy('asset_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('asset_id');

        $outgoingBalance = $balances->get($outgoingAsset->id);
        $available = $outgoingBalance->amount ?? '0.0000';

        if ($outgoingBalance === null || bccomp($available, $outgoingAmount, 4) < 0) {
            throw ValidationException::withMessages([
                'balance' => __('The client does not have enough :asset. Required: :required. Available: :available.', [
                    'asset' => __($outgoingAsset->name),
                    'required' => AmountFormatter::amount($outgoingAmount, $outgoingAsset),
                    'available' => AmountFormatter::amount($available, $outgoingAsset),
                ]),
            ]);
        }

        $incomingBalance = $balances->get($incomingAsset->id) ?? new ClientBalance([
            'client_id' => $client->id,
            'asset_id' => $incomingAsset->id,
            'amount' => '0.0000',
        ]);
        $newIncomingAmount = bcadd($incomingBalance->amount, $incomingAmount, 4);

        if (bccomp($newIncomingAmount, self::MAX_AMOUNT, 4) > 0) {
            throw ValidationException::withMessages([
                'balance' => __('The new :asset balance is too large to be saved.', ['asset' => __($incomingAsset->name)]),
            ]);
        }

        $outgoingBalance->amount = bcsub($available, $outgoingAmount, 4);
        $outgoingBalance->save();
        $incomingBalance->amount = $newIncomingAmount;
        $incomingBalance->save();
    }

    private function describe(Transaction $transaction): string
    {
        $transaction->loadMissing(['asset', 'counterAsset']);
        $asset = $transaction->asset;
        $counterAsset = $transaction->counterAsset;

        return StoredText::make(fn (): string => $transaction->trade_type->value
            .' '.AmountFormatter::amount($transaction->quantity, $asset).' ('.$asset->name.')'
            .' at '.AmountFormatter::price($transaction->agreed_price, $asset, $counterAsset)
            .'; total '.AmountFormatter::amount($transaction->total_amount, $counterAsset).'.');
    }
}
