<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\TradeRequestStatus;
use App\Http\Requests\TradeRequestIndexRequest;
use App\Models\TradeRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffTradeRequestController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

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
        $tradeRequest->load(['client', 'asset', 'counterAsset', 'priceEnteredBy']);

        return view('trade-requests.show', compact('tradeRequest'));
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
}
