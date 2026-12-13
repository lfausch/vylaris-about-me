<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Keys are Ed25519 signed payloads, so they verify offline. An optional
 * licence server adds revocation; if it is unreachable the last answer counts
 * for a grace period.
 */
class Licensing
{
    public function __construct(private Settings $settings) {}

    public function installationId(): string
    {
        $id = $this->settings->get('installation_id');
        if (! $id) {
            $this->settings->set('installation_id', $id = (string) Str::uuid());
        }

        return $id;
    }

    public static function issue(array $payload, string $privateKey): string
    {
        $data = self::b64(json_encode($payload));

        return "VAM1.$data.".self::b64(sodium_crypto_sign_detached($data, base64_decode($privateKey)));
    }

    public function decode(string $key): ?array
    {
        $public = base64_decode((string) config('platform.license_public_key'), true);
        $parts = explode('.', trim($key));
        if (count($parts) !== 3 || $parts[0] !== 'VAM1' || strlen((string) $public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return null;
        }
        $signature = base64_decode(strtr($parts[2], '-_', '+/'));
        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES || ! sodium_crypto_sign_verify_detached($signature, $parts[1], $public)) {
            return null;
        }

        return json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
    }

    public function activate(string $key): bool
    {
        $payload = $this->decode($key);
        if (! $payload || (isset($payload['installation']) && $payload['installation'] !== $this->installationId())) {
            return false;
        }
        $history = json_decode($this->settings->get('license_history', '[]'), true);
        $history[] = ['at' => now()->toIso8601String(), 'license' => $payload['id'], 'expires' => $payload['expires'] ?? null];
        $this->settings->set('license_history', json_encode(array_slice($history, -50)));
        $this->settings->set('license_key', trim($key));
        $this->settings->set('license_checked_at', null);
        Cache::forget('license.status');

        return true;
    }

    /** @return array{state:string, plan:?string, expires:?string, customer:?string, checked_at:?string} */
    public function status(): array
    {
        $none = ['state' => 'none', 'plan' => null, 'expires' => null, 'customer' => null, 'checked_at' => null];
        $key = $this->settings->get('license_key');
        $payload = $key ? $this->decode($key) : null;
        if (! $payload) {
            return $key ? ['state' => 'invalid'] + $none : $none;
        }
        $checked = $this->settings->get('license_checked_at');
        $state = 'active';
        if (! empty($payload['expires']) && now()->gt($payload['expires'].' 23:59:59')) {
            $state = 'expired';
        } elseif (config('platform.license_server')) {
            if ($this->settings->get('license_remote') === 'revoked') {
                $state = 'revoked';
            } elseif (! $checked || now()->subDays(config('platform.license_grace_days'))->gt($checked)) {
                $state = $checked ? 'unverified' : 'grace';
            }
        }

        return [
            'state' => $state,
            'plan' => in_array($state, ['active', 'grace'], true) ? $payload['plan'] : null,
            'expires' => $payload['expires'] ?? null,
            'customer' => $payload['customer'] ?? null,
            'checked_at' => $checked,
        ];
    }

    public function check(): void
    {
        $server = config('platform.license_server');
        $payload = $this->decode((string) $this->settings->get('license_key'));
        if (! $server || ! $payload) {
            return;
        }
        $response = rescue(fn () => Http::timeout(8)->post(rtrim($server, '/').'/api/v1/licenses/check', [
            'license' => $payload['id'], 'installation' => $this->installationId(),
        ]), null, false);
        if ($response?->successful()) {
            $this->settings->set('license_remote', $response->json('data.status'));
            $this->settings->set('license_checked_at', now()->toIso8601String());
        }
    }

    private static function b64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
