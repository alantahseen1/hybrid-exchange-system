<?php

namespace App\Http\Controllers;

use App\Enums\AssetType;
use App\Enums\GoldUnit;
use App\Http\Requests\WalkInTradeStoreRequest;
use App\Models\Asset;
use App\Models\User;
use App\Services\OfficeDollarPrices;
use App\Services\TransactionRecorder;
use App\Support\DecimalNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * The form is validated first and kept in the cache under a one-time token.
 * The confirmation sends only the token, so the saved trade is exactly the one that was shown,
 * and an atomic cache entry for the token makes sure that it is saved only once.
 */
class WalkInTradeController extends Controller
{
    public function __construct(
        private readonly TransactionRecorder $transactionRecorder,
        private readonly OfficeDollarPrices $officePrices,
    ) {}

    public function create(Request $request): View
    {
        $assets = Asset::query()->orderBy('name')->get();
        $counterAssets = $assets->where('asset_type', AssetType::Currency);
        $draftToken = $request->query('draft');
        $draft = is_string($draftToken) ? $this->draft($draftToken) : null;

        // The draft keeps the saved units. The form shows the numbers again as they were typed.
        if ($draft !== null && $unit = GoldUnit::tryFrom($draft['quantity_unit'])) {
            $draft['quantity'] = DecimalNumber::normalize($unit->fromGrams($draft['quantity']));
            $draft['agreed_price'] = DecimalNumber::normalize($unit->fromPricePerGram($draft['agreed_price']));
        }

        $officePrices = $this->officePrices->latest();

        return view('transactions.walk-in.create', compact('assets', 'counterAssets', 'draft', 'officePrices'));
    }

    public function preview(WalkInTradeStoreRequest $request): RedirectResponse
    {
        $data = [
            ...$request->validated(),
            'quantity' => $request->storedQuantity(),
            'agreed_price' => $request->storedPrice(),
            'quantity_unit' => $request->goldUnit()->value ?? '',
        ];
        $this->transactionRecorder->total($data['quantity'], $data['agreed_price']);

        $token = (string) Str::uuid();
        Cache::put($this->draftKey($token), array_map(strval(...), $data), now()->addHours(2));

        return redirect()->route('transactions.walk-in.confirm', $token);
    }

    public function confirm(string $token): View|RedirectResponse
    {
        if (Cache::has($this->savedKey($token))) {
            return $this->alreadySaved($token);
        }

        $draft = $this->draft($token);

        if ($draft === null) {
            return $this->expired();
        }

        return view('transactions.walk-in.confirm', [
            'token' => $token,
            'draft' => $draft,
            'asset' => Asset::query()->findOrFail($draft['asset_id']),
            'counterAsset' => Asset::query()->findOrFail($draft['counter_asset_id']),
            'total' => $this->transactionRecorder->total($draft['quantity'], $draft['agreed_price']),
        ]);
    }

    public function store(string $token): RedirectResponse
    {
        $staff = Auth::guard('web')->user();
        abort_unless($staff instanceof User, 403);

        if (Cache::has($this->savedKey($token))) {
            return $this->alreadySaved($token);
        }

        $draft = $this->draft($token);

        if ($draft === null) {
            return $this->expired();
        }

        // Cache::add is atomic: only one of several simultaneous submits continues.
        if (! Cache::add($this->savedKey($token), 0, now()->addDay())) {
            return $this->alreadySaved($token);
        }

        try {
            $transaction = $this->transactionRecorder->recordWalkIn($draft, $staff);
        } catch (Throwable $exception) {
            Cache::forget($this->savedKey($token));

            throw $exception;
        }

        Cache::put($this->savedKey($token), $transaction->id, now()->addDay());
        Cache::forget($this->draftKey($token));

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('success', __('Walk-in trade recorded.'));
    }

    /**
     * @return array{trade_type: string, asset_id: string, counter_asset_id: string, quantity: string, quantity_unit: string, agreed_price: string}|null
     */
    private function draft(string $token): ?array
    {
        return Cache::get($this->draftKey($token));
    }

    private function alreadySaved(string $token): RedirectResponse
    {
        $transactionId = (int) Cache::get($this->savedKey($token));
        $redirect = $transactionId > 0
            ? redirect()->route('transactions.show', $transactionId)
            : redirect()->route('transactions.index');

        return $redirect->with('success', __('This walk-in trade was already submitted. It is saved only once.'));
    }

    private function expired(): RedirectResponse
    {
        return redirect()
            ->route('transactions.walk-in.create')
            ->withErrors(['draft' => __('This confirmation has expired. Please enter the trade again.')]);
    }

    private function draftKey(string $token): string
    {
        return 'walk-in-draft:'.Auth::guard('web')->id().':'.$token;
    }

    private function savedKey(string $token): string
    {
        return 'walk-in-saved:'.Auth::guard('web')->id().':'.$token;
    }
}
