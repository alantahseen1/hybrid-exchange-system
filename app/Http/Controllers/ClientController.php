<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\ClientStatus;
use App\Http\Requests\AccountIndexRequest;
use App\Http\Requests\ClientBalanceStoreRequest;
use App\Http\Requests\ClientStoreRequest;
use App\Http\Requests\ClientUpdateRequest;
use App\Models\Asset;
use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\AmountFormatter;
use App\Support\StoredText;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClientController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(AccountIndexRequest $request): View
    {
        $clients = Client::query()
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($request->query('status'), ['active', 'inactive'], true), function (Builder $query) use ($request): void {
                $query->where('status', $request->query('status'));
            })
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('clients.index', compact('clients'));
    }

    public function create(): View
    {
        return view('clients.create');
    }

    public function store(ClientStoreRequest $request): RedirectResponse
    {
        $staff = Auth::guard('web')->user();
        abort_unless($staff instanceof User, 403);

        $client = DB::transaction(function () use ($request, $staff): Client {
            $client = Client::create([
                ...$request->validated(),
                'created_by' => $staff->id,
                'status' => ClientStatus::Active,
            ]);

            $this->auditLogger->log(
                $staff,
                AuditAction::ClientCreated,
                $client,
                'Client account created.',
            );

            return $client;
        });

        return redirect()->route('clients.show', $client)->with('success', __('Client created.'));
    }

    public function show(Client $client): View
    {
        $client->load(['balances.asset']);
        $assets = Asset::query()->orderBy('name')->get();

        $transactions = $client->transactions()
            ->with(['asset', 'counterAsset'])
            ->latest()
            ->latest('id')
            ->paginate(15, pageName: 'transactions_page');

        return view('clients.show', compact('client', 'assets', 'transactions'));
    }

    public function edit(Client $client): View
    {
        return view('clients.edit', compact('client'));
    }

    public function update(ClientUpdateRequest $request, Client $client): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $client->update($data);

        return redirect()->route('clients.show', $client)->with('success', __('Client updated.'));
    }

    public function addBalance(ClientBalanceStoreRequest $request, Client $client): RedirectResponse
    {
        $data = $request->validated();
        $amount = $request->storedAmount();
        $asset = Asset::query()->findOrFail($data['asset_id']);
        $staff = Auth::guard('web')->user();
        abort_unless($staff instanceof User, 403);

        $balance = DB::transaction(function () use ($client, $asset, $data, $amount, $staff): ClientBalance {
            $lockedClient = Client::query()->lockForUpdate()->findOrFail($client->id);

            if ($lockedClient->status !== ClientStatus::Active) {
                throw ValidationException::withMessages([
                    'amount' => __('Balance can only be added for an active client.'),
                ]);
            }

            $timestamp = now();
            DB::table('client_balances')->insertOrIgnore([
                'client_id' => $lockedClient->id,
                'asset_id' => $asset->id,
                'amount' => '0.0000',
                'updated_at' => $timestamp,
            ]);

            $balance = ClientBalance::query()
                ->where('client_id', $lockedClient->id)
                ->where('asset_id', $asset->id)
                ->lockForUpdate()
                ->firstOrFail();

            $balance->increment('amount', $amount, ['updated_at' => $timestamp]);
            $balance->refresh();

            $shownAmount = $asset->isGold()
                ? StoredText::make(fn (): string => AmountFormatter::amount($amount, $asset))
                : $amount;
            $details = 'Added '.$shownAmount.' '.$asset->code.' to '.$lockedClient->full_name;
            if (filled($data['note'] ?? null)) {
                $details .= '. Note: '.$data['note'];
            }

            $this->auditLogger->log(
                $staff,
                AuditAction::BalanceAdded,
                $balance,
                $details.'.',
            );

            return $balance;
        });

        return redirect()->route('clients.show', $client)->with('success', __('Balance updated.'));
    }
}
