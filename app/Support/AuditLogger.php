<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Contracts\Auth\Authenticatable;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function log(
        ?Authenticatable $user,
        string $action,
        object $entity,
        ?array $before,
        ?array $after,
        ?Request $request = null
    ): void {
        AuditLog::create([
            'user_id' => $user?->getAuthIdentifier(),
            'action' => $action,
            'entity_type' => class_basename($entity),
            'entity_id' => $entity->id ?? null,
            'before_data' => $before,
            'after_data' => $after,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
