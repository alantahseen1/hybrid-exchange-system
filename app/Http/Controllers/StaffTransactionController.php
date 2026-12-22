<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionIndexRequest;
use App\Models\Transaction;
use App\Support\LocalTime;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class StaffTransactionController extends Controller
{
    public function index(TransactionIndexRequest $request): View
    {
        $data = $request->validated();

        $transactions = Transaction::query()
            ->with(['client', 'asset', 'counterAsset'])
            ->when($data['search'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('client', function (Builder $query) use ($search): void {
                    $query->where('full_name', 'like', '%'.$search.'%');
                });
            })
            ->when($data['customer'] ?? null, function (Builder $query, string $customer): void {
                $customer === 'client'
                    ? $query->whereNotNull('client_id')
                    : $query->whereNull('client_id');
            })
            ->when($data['trade_type'] ?? null, function (Builder $query, string $tradeType): void {
                $query->where('trade_type', $tradeType);
            })
            ->when($data['date_from'] ?? null, function (Builder $query, string $date): void {
                $query->where('created_at', '>=', LocalTime::startOfDay($date));
            })
            ->when($data['date_to'] ?? null, function (Builder $query, string $date): void {
                $query->where('created_at', '<', LocalTime::endOfDay($date));
            })
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('transactions.index', compact('transactions'));
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load(['client', 'asset', 'counterAsset', 'executedBy']);

        return view('transactions.show', compact('transaction'));
    }
}
