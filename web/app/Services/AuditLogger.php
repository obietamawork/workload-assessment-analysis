<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Str;

class AuditLogger
{
    /** Nilai dari kunci-kunci ini tidak pernah disimpan ke log. */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'api_key',
        'secret',
        'authorization',
    ];

    private const HIDDEN = '[disembunyikan]';

    public function record(AuditEvent $event, ?User $user = null, array $context = []): AuditLog
    {
        $request = request();
        $userAgent = $request->userAgent();

        return AuditLog::create([
            'user_id' => $user?->id,
            'event' => $event,
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 255, ''),
            'context' => $context === [] ? null : $this->redact($context),
        ]);
    }

    private function redact(array $context): array
    {
        foreach ($context as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                $context[$key] = self::HIDDEN;
            } elseif (is_array($value)) {
                $context[$key] = $this->redact($value);
            }
        }

        return $context;
    }
}
