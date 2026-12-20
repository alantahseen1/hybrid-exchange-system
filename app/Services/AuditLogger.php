<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public function log(Model $actor, AuditAction $action, Model $entity, ?string $details = null): AuditLog
    {
        $auditLog = new AuditLog([
            'action' => $action,
            'details' => $details,
        ]);
        $auditLog->actor()->associate($actor);
        $auditLog->entity()->associate($entity);
        $auditLog->save();

        return $auditLog;
    }
}
