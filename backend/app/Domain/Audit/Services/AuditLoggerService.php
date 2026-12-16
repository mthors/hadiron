<?php

namespace App\Domain\Audit\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuditLoggerService
{
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'secret',
        'selfie',
        'challenge_nonce',
        'storage_path',
    ];

    /**
     * @param  array<string, mixed>|null  $beforeValues
     * @param  array<string, mixed>|null  $afterValues
     */
    public function log(
        string $action,
        string $entityType,
        string $entityId,
        ?array $beforeValues = null,
        ?array $afterValues = null,
        ?User $actor = null,
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $request = app()->bound('request') ? request() : null;

        return AuditLog::create([
            'actor_user_id' => $resolvedActor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_values' => $beforeValues !== null ? $this->redact($beforeValues) : null,
            'after_values' => $afterValues !== null ? $this->redact($afterValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function redact(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            $normalizedKey = is_string($key) ? strtolower($key) : (string) $key;

            if (in_array($normalizedKey, self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->redact($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}
