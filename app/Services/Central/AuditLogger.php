<?php

namespace App\Services\Central;

use App\Models\Central\AuditLog;
use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class AuditLogger
{
    private const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'token', 'secret', 'credentials',
        'configuration', 'access_key', 'secret_key',
    ];

    public function __construct(private readonly Request $request) {}

    public function record(
        string $event,
        Model $auditable,
        array $oldValues = [],
        array $newValues = [],
        ?Tenant $tenant = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'tenant_id' => $tenant?->getKey(),
            'actor_user_id' => $this->request->user()?->getAuthIdentifier(),
            'event' => $event,
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'old_values' => Arr::except($oldValues, self::SENSITIVE_KEYS),
            'new_values' => Arr::except($newValues, self::SENSITIVE_KEYS),
            'request_id' => $this->request->headers->get('X-Request-Id'),
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 1000),
        ]);
    }
}
