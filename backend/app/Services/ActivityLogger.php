<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogger
{
    public static function log(
        ?int $userId,
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        array $metadata = [],
        ?Request $request = null
    ): void {
        $payload = [
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'metadata_json' => !empty($metadata) ? $metadata : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 250) : null,
        ];

        if (app()->runningUnitTests()) {
            ActivityLog::create($payload);
            return;
        }

        // Defer audit INSERT until after HTTP response is sent to minimize API latency
        dispatch(function () use ($payload) {
            try {
                ActivityLog::create($payload);
            } catch (\Throwable) {
                // Avoid failing background shutdown on transient log write error
            }
        })->afterResponse();
    }
}
