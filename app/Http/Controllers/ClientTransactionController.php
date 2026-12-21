<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class ClientTransactionController extends Controller
{
    public function index(): View
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);

        $balances = $client->balances()->with('asset')->orderBy('asset_id')->get();
        $transactions = $client->transactions()
            ->with(['asset', 'counterAsset'])
            ->latest()
            ->latest('id')
            ->paginate(15);

        return view('client.transactions.index', compact('balances', 'transactions'));
    }

    public function show(Transaction $transaction): View
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);
        abort_unless($transaction->client_id === $client->id, 404);

        $transaction->load(['asset', 'counterAsset']);

        return view('client.transactions.show', compact('transaction'));
    }
}
