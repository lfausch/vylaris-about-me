<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\Organization;

class Domains
{
    public const PREFIX = '_vam-verify';

    public function __construct(private Events $events, private SafeHttp $http) {}

    /** @return string[] */
    protected function txt(string $host): array
    {
        return array_column(@dns_get_record($host, DNS_TXT) ?: [], 'txt');
    }

    public function hasToken(string $host, string $token): bool
    {
        return in_array($token, $this->txt(self::PREFIX.'.'.$host), true);
    }

    public function verify(Domain $domain): bool
    {
        $ok = $this->hasToken($domain->host, $domain->token);
        $domain->checked_at = now();
        if ($ok && ! $domain->verified_at) {
            $domain->verified_at = now();
            $this->events->emit($domain->organization, 'domain.verified', ['domain' => $domain->host]);
        }
        $domain->save();
        if ($domain->verified_at) {
            $this->checkSsl($domain);
        }

        return $ok;
    }

    public function checkSsl(Domain $domain): void
    {
        $status = 'invalid';
        $expires = null;
        try {
            $this->http->inspect('https://'.$domain->host);
            $context = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => true, 'peer_name' => $domain->host]]);
            $socket = @stream_socket_client("ssl://{$domain->host}:443", $errno, $error, 6, STREAM_CLIENT_CONNECT, $context);
            if ($socket) {
                $certificate = openssl_x509_parse(stream_context_get_params($socket)['options']['ssl']['peer_certificate']);
                $expires = \Carbon\Carbon::createFromTimestamp($certificate['validTo_time_t']);
                $status = 'valid';
                fclose($socket);
            }
        } catch (\Throwable) {
            $status = 'unreachable';
        }
        $domain->update(['ssl_status' => $status, 'ssl_expires_at' => $expires, 'checked_at' => now()]);
    }

    public const FREE_MAIL = ['gmail.com', 'googlemail.com', 'outlook.com', 'hotmail.com', 'live.com', 'yahoo.com', 'icloud.com', 'gmx.ch', 'gmx.net', 'gmx.de', 'web.de', 'bluewin.ch', 'proton.me', 'protonmail.com'];

    /** A new domain needs a new proof. */
    public function setOrganizationDomain(Organization $organization, ?string $domain): void
    {
        $domain = $domain ? strtolower($domain) : null;
        if ($domain !== $organization->email_domain) {
            $organization->forceFill(['email_domain' => $domain, 'domain_verified_at' => null,
                'domain_token' => $domain ? 'vam-'.bin2hex(random_bytes(16)) : null]);
        }
    }

    public function verifyOrganization(Organization $organization): bool
    {
        if (! $organization->email_domain || ! $this->hasToken($organization->email_domain, $organization->domain_token)) {
            return false;
        }
        $organization->update(['domain_verified_at' => now()]);
        app(Companies::class)->domainVerified($organization);

        return true;
    }
}
