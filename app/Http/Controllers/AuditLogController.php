<?php

namespace App\Http\Controllers;

use App\Enums\ActorType;
use App\Http\Requests\AuditLogIndexRequest;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/**
 * Read-only: audit logs are written by AuditLogger and are never changed.
 */
class AuditLogController extends Controller
{
    public function index(AuditLogIndexRequest $request): View
    {
        $data = $request->validated();

        $auditLogs = AuditLog::query()
            ->with(['actor', 'entity'])
            ->when($data['search'] ?? null, function (Builder $query, string $search): void {
                // Staff and clients have separate ids, so the type and the id must match together.
                $query->where(function (Builder $query) use ($search): void {
                    foreach ([ActorType::Staff->value => User::class, ActorType::Client->value => Client::class] as $type => $model) {
                        $query->orWhere(function (Builder $query) use ($type, $model, $search): void {
                            $query->where('actor_type', $type)
                                ->whereIn('actor_id', $model::query()->select('id')->where('full_name', 'like', '%'.$search.'%'));
                        });
                    }
                });
            })
            ->when($data['actor_type'] ?? null, function (Builder $query, string $actorType): void {
                $query->where('actor_type', $actorType);
            })
            ->when($data['action'] ?? null, function (Builder $query, string $action): void {
                $query->where('action', $action);
            })
            ->when($data['date_from'] ?? null, function (Builder $query, string $date): void {
                $query->where('created_at', '>=', LocalTime::startOfDay($date));
            })
            ->when($data['date_to'] ?? null, function (Builder $query, string $date): void {
                $query->where('created_at', '<', LocalTime::endOfDay($date));
            })
            // Rows are only ever added, so the newest id is the newest event.
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('audit-logs.index', compact('auditLogs'));
    }
}
