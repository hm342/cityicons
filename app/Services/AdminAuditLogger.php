<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminAuditLogger
{
    /** @var array<int, string> */
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'token', 'remember_token', 'unsubscribe_token', 'secret'];

    /**
     * Record an administrative or security event cleanly without throwing or persisting secrets.
     *
     * @param array<string, mixed> $metadata
     */
    public static function record(
        string $action,
        ?string $resourceType = null,
        mixed $resourceId = null,
        ?int $cityId = null,
        array $metadata = [],
        ?User $actor = null
    ): void {
        $resolvedActor = $actor ?? Auth::user();
        $cleanMeta = self::scrub($metadata);
        $request = request();

        Log::info('admin.audit', [
            'action' => $action,
            'user_id' => $resolvedActor?->id,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId !== null ? (string) $resourceId : null,
            'city_id' => $cityId,
            'ip' => $request?->ip(),
        ]);

        try {
            if (!Schema::hasTable('admin_audit_logs')) {
                return;
            }

            AdminAuditLog::create([
                'user_id' => $resolvedActor?->id,
                'actor_name' => $resolvedActor?->name,
                'action' => Str::limit($action, 80, ''),
                'resource_type' => $resourceType ? Str::limit($resourceType, 80, '') : null,
                'resource_id' => $resourceId !== null ? Str::limit((string) $resourceId, 64, '') : null,
                'city_id' => $cityId,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 255, '') : null,
                'metadata' => !empty($cleanMeta) ? $cleanMeta : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed persisting AdminAuditLog row.', ['error' => $e->getMessage()]);
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function scrub(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $lower = strtolower((string) $key);
            if (in_array($lower, self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[redacted]';
                continue;
            }
            if (is_array($value)) {
                $sanitized[$key] = self::scrub($value);
                continue;
            }
            $sanitized[$key] = is_string($value) ? Str::limit($value, 240) : $value;
        }

        return $sanitized;
    }
}
