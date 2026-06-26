<?php

namespace App\Services\Central;

use App\Models\Central\AuditLog;
use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    private const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'token', 'secret', 'credentials',
        'configuration', 'access_key', 'secret_key', 'signature',
        'database', 'dsn', 'connection', 'host', 'username',
        'remote_database_ref', 'remote_storage_ref',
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
            'old_values' => $this->redact($oldValues),
            'new_values' => $this->redact($newValues),
            'request_id' => $this->request->headers->get('X-Request-Id'),
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 1000),
        ]);
    }

    private function redact(array $values): array
    {
        $redacted = [];

        foreach ($values as $key => $value) {
            if (in_array($key, self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $redacted[$key] = is_array($value) ? $this->redact($value) : $value;
        }

        return $redacted;
    }
}
