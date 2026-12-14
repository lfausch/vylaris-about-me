<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;

/**
 * Legal texts. A text the operator wrote himself wins; otherwise the bundled
 * template is filled with the operator details. Without those nothing is shown,
 * so that no half finished document ever goes public.
 */
class Legal
{
    public const DOCS = ['imprint' => 'Impressum', 'privacy' => 'Datenschutz', 'terms' => 'Nutzungsbedingungen', 'dpa' => 'Auftragsbearbeitungsvertrag'];

    public const FIELDS = ['name', 'legal_form', 'address', 'representative', 'email', 'phone', 'register', 'vat', 'hosting', 'mail_provider', 'date'];

    public function __construct(private Settings $settings, private Branding $branding) {}

    public function operator(): array
    {
        return collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => trim((string) $this->settings->get("operator.$f", ''))])->all();
    }

    public function complete(): bool
    {
        $o = $this->operator();

        return $o['name'] !== '' && $o['address'] !== '' && $o['email'] !== '';
    }

    /** Markdown, or an empty string if there is nothing to show. */
    public function text(string $doc, ?Organization $organization = null): string
    {
        $brand = $this->branding->for($organization);
        if (trim((string) ($brand[$doc] ?? '')) !== '') {
            return $brand[$doc];
        }

        return $this->complete() ? $this->template($doc, $brand['name']) : '';
    }

    private function template(string $doc, string $platform): string
    {
        $o = $this->operator();
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $o['address']))));
        // "9410 Heiden" or "9410 Heiden AR": the place of jurisdiction.
        $city = 'am Sitz der Anbieterin';
        foreach ($lines as $line) {
            if (preg_match('/^(?:[A-Z]{1,2}-)?\d{4,5}\s+(.+)$/u', $line, $m)) {
                $city = $m[1];
            }
        }
        $processors = array_filter([
            $o['hosting'] !== '' ? "- Hosting: {$o['hosting']}" : '- Hosting-Anbieter für Server und Speicher',
            $o['mail_provider'] !== '' ? "- E-Mail-Versand: {$o['mail_provider']}" : '- Anbieter für den E-Mail-Versand',
        ]);

        if (app(ProfileAssistant::class)->configured()) {
            $host = parse_url((string) config('platform.ai.base_url'), PHP_URL_HOST);
            $search = match (config('platform.ai.search')) {
                'brave' => ', Brave Search', 'searxng' => ' und ein eigener Suchdienst, der Suchmaschinen befragt', default => '',
            };
            $processors[] = "- KI-Profil-Assistent, nur wenn du ihn startest: Dein Name, deine Angaben und die gefundenen öffentlichen Seiten gehen an den KI-Dienst ($host)$search. Suchergebnisse werden nach 7 Tagen gelöscht.";
        }

        return strtr((string) file_get_contents(resource_path("legal/de/$doc.md")), [
            '{platform}' => $platform,
            '{url}' => rtrim((string) config('app.url'), '/'),
            '{name}' => $o['name'],
            '{operator_block}' => implode("  \n", array_filter(["**{$o['name']}**", $o['legal_form'], ...$lines])),
            '{address_line}' => implode(', ', $lines),
            '{representative}' => $o['representative'] !== '' ? $o['representative'] : $o['name'],
            '{contact_block}' => implode("\n", array_filter(["- E-Mail: {$o['email']}", $o['phone'] !== '' ? "- Telefon: {$o['phone']}" : ''])),
            '{email}' => $o['email'],
            '{register}' => $o['register'] !== '' ? $o['register'] : 'nicht eingetragen',
            '{vat}' => $o['vat'] !== '' ? $o['vat'] : 'keine',
            '{city}' => $city,
            '{processors}' => implode("\n", $processors),
            '{date}' => $o['date'] !== '' ? $o['date'] : '14. Dezember 2026',
        ]);
    }

    public function version(string $doc): ?string
    {
        $text = $this->text($doc);

        return $text === '' ? null : substr(sha1($text), 0, 12);
    }

    /** Remembers which wording somebody agreed to. */
    public function accept(User $user): void
    {
        $user->forceFill(['terms_accepted_at' => now(), 'terms_version' => $this->version('terms')])->save();
    }

    public function acceptDpa(Organization $organization, User $user): void
    {
        if ($version = $this->version('dpa')) {
            $organization->forceFill(['dpa_accepted_at' => now(), 'dpa_version' => $version, 'dpa_accepted_by' => $user->id])->save();
        }
    }
}
