<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Outgoing requests to user supplied URLs. Blocks private and reserved
 * networks, pins the checked address against DNS rebinding, no redirects.
 */
class SafeHttp
{
    /** @return array{0:string,1:int,2:string} host, port, pinned ip */
    public function inspect(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = trim($parts['host'] ?? '', '[]');
        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user'])) {
            throw new RuntimeException('Invalid URL');
        }
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (! in_array($port, [80, 443, 8080, 8443], true)) {
            throw new RuntimeException('Port not allowed');
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->resolve($host);
        if (! $ips) {
            throw new RuntimeException('Host does not resolve');
        }
        foreach ($ips as $ip) {
            if (! $this->isPublic($ip)) {
                throw new RuntimeException('Target address is not allowed');
            }
        }

        return [$host, $port, $ips[0]];
    }

    protected function resolve(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }

    public function isPublic(string $ip): bool
    {
        if (str_starts_with(strtolower($ip), '::ffff:')) {
            $ip = substr($ip, 7);
        }
        // Carrier grade NAT is not covered by PHP's flags.
        if (preg_match('/^100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./', $ip)) {
            return false;
        }

        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    /**
     * Reads a public page. Every redirect is checked like a new address.
     *
     * @return array{url:string, type:string, body:string}|null
     */
    public function get(string $url, int $maxBytes = 1_500_000): ?array
    {
        for ($hop = 0; $hop < 4; $hop++) {
            [$host, $port, $ip] = $this->inspect($url);
            $response = Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["$host:$port:$ip"]],
                'progress' => function ($total, $done) use ($maxBytes) {
                    if ($done > $maxBytes) {
                        throw new RuntimeException('Response too large');
                    }
                },
            ])->withHeaders(['User-Agent' => 'VylarisAboutMe/1.0', 'Accept' => 'text/html,text/plain,application/json'])
                ->connectTimeout(3)->timeout(6)->get($url);
            if ($response->redirect() && ($next = $response->header('Location')) !== '') {
                $url = (string) \GuzzleHttp\Psr7\UriResolver::resolve(new \GuzzleHttp\Psr7\Uri($url), new \GuzzleHttp\Psr7\Uri($next));

                continue;
            }

            return $response->successful()
                ? ['url' => $url, 'type' => strtolower($response->header('Content-Type')), 'body' => substr($response->body(), 0, $maxBytes)]
                : null;
        }

        return null;
    }

    public function post(string $url, string $body, array $headers = []): Response
    {
        [$host, $port, $ip] = $this->inspect($url);

        return Http::withOptions(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => ["$host:$port:$ip"]]])
            ->withHeaders($headers)->withBody($body, 'application/json')->timeout(8)->post($url);
    }
}
