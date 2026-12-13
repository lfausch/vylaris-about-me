<?php

namespace App\Services;

use App\Models\LogEntry;
use App\Support\Tenant;

/** Channelled, append only logging. Secrets are redacted, IPs truncated. */
class Audit
{
    public const CHANNELS = ['audit', 'security', 'system', 'api', 'billing', 'login'];

    public function log(string $channel, string $action, array $context = [], ?int $userId = null): void
    {
        array_walk_recursive($context, function (&$value, $key) {
            if (preg_match('/pass|secret|token|key|authorization|cookie/i', (string) $key)) {
                $value = '[redacted]';
            }
        });

        LogEntry::create([
            'channel' => $channel,
            'action' => mb_substr($action, 0, 80),
            'user_id' => $userId ?? auth()->id(),
            'organization_id' => Tenant::id(),
            'context' => $context ?: null,
            'ip' => self::anonymise(request()?->ip()),
            'created_at' => now(),
        ]);
    }

    public static function anonymise(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return preg_replace('/\.\d+$/', '.0', $ip);
        }
        $packed = @inet_pton($ip);

        return $packed === false ? null : inet_ntop(substr($packed, 0, 6).str_repeat("\0", 10));
    }
}
