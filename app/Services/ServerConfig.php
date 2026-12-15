<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Values of the .env file that can be changed in the administration. They are
 * stored in the database (secrets encrypted) and laid over the configuration on
 * every start. The .env file stays untouched, which also works under Docker,
 * where the container cannot write it.
 */
class ServerConfig
{
    /** Never editable here, with the reason shown to the operator. */
    public const ENV_ONLY = [
        'APP_KEY' => 'Schlüssel für alle verschlüsselten Daten; ein neuer macht sie unlesbar.',
        'DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD' => 'Ohne Datenbank könnte die Plattform diese Einstellungen gar nicht lesen.',
        'HTTP_BIND, HTTP_PORT, APP_DOMAIN, PROXY_NETWORK, COMPOSE_FILE' => 'Gehören zu Docker auf dem Server; der Container kann sie nicht ändern. Dafür ist install.sh da.',
        'SESSION_DRIVER, CACHE_STORE, QUEUE_CONNECTION, QUEUE_WORKER, FILESYSTEM_DISK' => 'Speicherorte im Betrieb; ein falscher Wert meldet alle ab oder verliert Dateien.',
        'UPDATE_PUBLIC_KEY, CLAMAV_BIN' => 'Damit liesse sich fremder Code ausführen, falls jemand dein Admin-Konto übernimmt.',
        'APP_ENV, APP_DEBUG, SETUP_TOKEN' => 'Nur für die Entwicklung und die Ersteinrichtung.',
    ];

    private const YES_NO = ['1' => 'Ja', '0' => 'Nein'];

    /**
     * tab => group => env name => [config path, label, type, options]
     * Types: text, url, email, number, secret, select, bool, proxies.
     */
    public static function fields(): array
    {
        return [
            'mail' => [
                'Versand' => [
                    'MAIL_MAILER' => ['mail.default', 'Versandart', 'select', ['smtp' => 'SMTP-Server', 'sendmail' => 'Sendmail des Servers', 'log' => 'Nicht senden, nur protokollieren']],
                    'MAIL_HOST' => ['mail.mailers.smtp.host', 'SMTP-Server', 'text'],
                    'MAIL_PORT' => ['mail.mailers.smtp.port', 'Port', 'number'],
                    'MAIL_SCHEME' => ['mail.mailers.smtp.scheme', 'Verschlüsselung', 'select', ['' => 'Automatisch (STARTTLS)', 'smtps' => 'TLS ab Beginn (Port 465)']],
                    'MAIL_USERNAME' => ['mail.mailers.smtp.username', 'Benutzername', 'text'],
                    'MAIL_PASSWORD' => ['mail.mailers.smtp.password', 'Passwort', 'secret'],
                    'MAIL_FROM_ADDRESS' => ['mail.from.address', 'Absender-Adresse', 'email'],
                    'MAIL_FROM_NAME' => ['mail.from.name', 'Absender-Name', 'text'],
                ],
            ],
            'services' => [
                'Stripe' => [
                    'STRIPE_SECRET' => ['services.stripe.secret', 'Geheimer Schlüssel', 'secret'],
                    'STRIPE_WEBHOOK_SECRET' => ['services.stripe.webhook_secret', 'Webhook-Geheimnis', 'secret'],
                ],
                'PayPal' => [
                    'PAYPAL_CLIENT_ID' => ['services.paypal.client_id', 'Client-ID', 'text'],
                    'PAYPAL_SECRET' => ['services.paypal.secret', 'Secret', 'secret'],
                    'PAYPAL_WEBHOOK_ID' => ['services.paypal.webhook_id', 'Webhook-ID', 'text'],
                    'PAYPAL_SANDBOX' => ['services.paypal.sandbox', 'Testumgebung (Sandbox)', 'bool'],
                ],
                'Mollie' => ['MOLLIE_KEY' => ['services.mollie.key', 'API-Schlüssel', 'secret']],
                'Anmeldung mit GitHub' => [
                    'GITHUB_CLIENT_ID' => ['services.github.client_id', 'Client-ID', 'text'],
                    'GITHUB_CLIENT_SECRET' => ['services.github.client_secret', 'Client-Secret', 'secret'],
                ],
                'Anmeldung mit Google' => [
                    'GOOGLE_CLIENT_ID' => ['services.google.client_id', 'Client-ID', 'text'],
                    'GOOGLE_CLIENT_SECRET' => ['services.google.client_secret', 'Client-Secret', 'secret'],
                ],
                'Single Sign-on (OpenID Connect)' => [
                    'OIDC_ISSUER' => ['platform.sso.issuer', 'Issuer-Adresse', 'url'],
                    'OIDC_CLIENT_ID' => ['platform.sso.client_id', 'Client-ID', 'text'],
                    'OIDC_CLIENT_SECRET' => ['platform.sso.client_secret', 'Client-Secret', 'secret'],
                    'OIDC_LABEL' => ['platform.sso.label', 'Beschriftung des Knopfs', 'text'],
                    'OIDC_TRUST_EMAIL' => ['platform.sso.trust_email', 'E-Mail-Adressen des Anbieters gelten als bestätigt', 'bool'],
                ],
                'Passkeys' => ['WEBAUTHN_NAME' => ['webauthn.relying_party.name', 'Angezeigter Name', 'text']],
            ],
            'ai' => [
                'KI-Endpunkt (OpenAI-kompatibel)' => [
                    'AI_BASE_URL' => ['platform.ai.base_url', 'Basis-Adresse, zum Beispiel https://api.openai.com/v1', 'url'],
                    'AI_API_KEY' => ['platform.ai.api_key', 'API-Schlüssel (leer, wenn der Endpunkt keinen braucht)', 'secret'],
                    'AI_MODEL' => ['platform.ai.model', 'Modell', 'text'],
                ],
                'Websuche' => [
                    'AI_SEARCH' => ['platform.ai.search', 'Womit gesucht wird', 'select', ['none' => 'Keine Suche, nur die eigenen Links der Person', 'searxng' => 'SearXNG (selbst gehostet)', 'brave' => 'Brave Search API', 'model' => 'Das Modell sucht selbst']],
                    'AI_SEARXNG_URL' => ['platform.ai.searxng_url', 'Adresse von SearXNG', 'url'],
                    'AI_BRAVE_KEY' => ['platform.ai.brave_key', 'Brave-Schlüssel', 'secret'],
                ],
            ],
            'server' => [
                'Allgemein' => [
                    'APP_NAME' => ['app.name', 'Name der Anwendung', 'text'],
                    'APP_URL' => ['app.url', 'Öffentliche Adresse', 'url'],
                    'APP_LOCALE' => ['app.locale', 'Standardsprache', 'select', ['de' => 'Deutsch', 'en' => 'English']],
                    'APP_FALLBACK_LOCALE' => ['app.fallback_locale', 'Ersatzsprache', 'select', ['de' => 'Deutsch', 'en' => 'English']],
                    'PLATFORM_MODE' => ['platform.mode', 'Betriebsart', 'select', ['saas' => 'Öffentliche Plattform mit Tarifen', 'self-hosted' => 'Eigene Installation ohne Tarife']],
                ],
                'Sicherheit' => [
                    'REQUIRE_EMAIL_VERIFICATION' => ['platform.require_verification', 'E-Mail-Adresse muss bestätigt werden', 'bool'],
                    'SESSION_LIFETIME' => ['session.lifetime', 'Abmelden nach Minuten ohne Aktivität', 'number'],
                    'TRUSTED_PROXIES' => ['platform.trusted_proxies', 'Vertrauenswürdige Proxys (IP-Adressen oder *)', 'proxies'],
                    'LOG_LEVEL' => ['logging.channels.daily.level', 'Protokollstufe', 'select', ['debug' => 'Alles (debug)', 'info' => 'Informationen', 'warning' => 'Warnungen', 'error' => 'Nur Fehler']],
                ],
                'Lizenzen' => [
                    'LICENSE_SERVER' => ['platform.license_server', 'Lizenzserver', 'url'],
                    'LICENSE_PUBLIC_KEY' => ['platform.license_public_key', 'Öffentlicher Schlüssel', 'text'],
                    'LICENSE_PRIVATE_KEY' => ['platform.license_private_key', 'Privater Schlüssel (nur beim Aussteller)', 'secret'],
                ],
                'Updates' => [
                    'UPDATE_REPOSITORY' => ['platform.update_repository', 'GitHub-Repository (besitzer/name)', 'text'],
                    'UPDATE_GITHUB_TOKEN' => ['platform.update_token', 'GitHub-Token (nur bei privatem Repository)', 'secret'],
                ],
            ],
        ];
    }

    public function __construct(private Settings $settings) {}

    public static function all(string $tab = ''): array
    {
        $fields = self::fields();

        return array_merge(...array_values(array_merge(...array_values($tab === '' ? $fields : [$fields[$tab]]))));
    }

    /** What .env and the config files say, without anything from the database. */
    private function base(): array
    {
        if (config('server_config_base') === null) {
            config(['server_config_base' => array_map(fn ($f) => config($f[0]), self::all())]);
        }

        return config('server_config_base');
    }

    private function stored(string $key): ?string
    {
        $value = $this->settings->get("env.$key");
        if ($value === null || (self::all()[$key][2] ?? '') !== 'secret') {
            return $value;
        }

        // Unreadable after a change of APP_KEY: fall back to .env.
        return rescue(fn () => Crypt::decryptString($value), null, false);
    }

    /** Lays the stored values over the configuration. */
    public function apply(): void
    {
        $base = $this->base();
        foreach (self::all() as $key => [$path, , $type]) {
            $stored = $this->stored($key);
            $value = $stored === null ? $base[$key] : match ($type) {
                'bool' => $stored === '1',
                'number' => (int) $stored,
                default => $stored,
            };
            config([$path => $value]);
            if ($stored === null) {
                continue;
            }
            if ($key === 'LOG_LEVEL') {
                config(['logging.channels.single.level' => $value, 'logging.channels.stderr.level' => $value]);
            }
            if ($key === 'APP_URL') {
                config(['filesystems.disks.public.url' => rtrim($value, '/').'/storage']);
                // Console processes have already built their address from .env.
                if (app()->runningInConsole()) {
                    try {
                        URL::forceRootUrl($value);
                        URL::forceScheme(parse_url($value, PHP_URL_SCHEME) ?: 'https');
                    } catch (Throwable) {
                        // no router yet
                    }
                }
            }
        }
    }

    /** What the form shows: never the content of a secret. */
    public function form(string $tab): array
    {
        $base = $this->base();
        $groups = [];
        foreach (self::fields()[$tab] as $group => $fields) {
            foreach ($fields as $key => [$path, $label, $type]) {
                $value = config($path);
                $options = $type === 'bool' ? self::YES_NO : ($fields[$key][3] ?? null);
                // .env may hold a value the list does not offer; saving must not replace it silently.
                if ($type === 'select' && ! isset($options[(string) $value])) {
                    $options[(string) $value] = (string) $value;
                }
                $groups[$group][$key] = [
                    'label' => $label, 'type' => $type, 'options' => $options,
                    'value' => $type === 'secret' ? null : ($type === 'bool' ? ($value ? '1' : '0') : $value),
                    'source' => $this->stored($key) !== null ? 'admin' : ((string) $base[$key] !== '' ? 'env' : null),
                ];
            }
        }

        return $groups;
    }

    /**
     * A value equal to the one in .env is not stored, so later edits of .env keep working.
     * An empty field goes back to .env; an empty secret field keeps what is there.
     *
     * @return string[] names of the changed values
     */
    public function save(string $tab, array $input, array $forget = []): array
    {
        $base = $this->base();
        $changed = [];
        foreach (self::all($tab) as $key => [, , $type]) {
            $before = $this->stored($key);
            if (in_array($key, $forget, true)) {
                $value = null;
            } elseif (! array_key_exists($key, $input) || ($type === 'secret' && (string) $input[$key] === '')) {
                continue;
            } else {
                $value = trim((string) $input[$key]);
                $original = $type === 'bool' ? ($base[$key] ? '1' : '0') : (string) $base[$key];
                $value = $value === '' || $value === $original ? null : $value;
            }
            if ($value !== $before) {
                $this->settings->set("env.$key", $value !== null && $type === 'secret' ? Crypt::encryptString($value) : $value);
                $changed[] = $key;
            }
        }
        $this->apply();

        return $changed;
    }

    /** Way back if a value locked everybody out: php artisan platform reset-config */
    public function reset(): void
    {
        foreach (array_keys(self::all()) as $key) {
            $this->settings->set("env.$key", null);
        }
    }

    /** Field names for validation messages. */
    public static function labels(string $tab): array
    {
        return array_map(fn ($field) => __($field[1]), self::all($tab));
    }

    public static function rules(string $tab): array
    {
        $rules = [];
        foreach (self::all($tab) as $key => $field) {
            $rules[$key] = ['nullable', 'string', ...match ($field[2]) {
                'url' => ['max:500', 'url:http,https'],
                'email' => ['max:190', 'email'],
                'number' => ['integer', 'min:1', 'max:525600'],
                'select' => [\Illuminate\Validation\Rule::in([...array_map('strval', array_keys($field[3])), (string) config($field[0])])],
                'bool' => ['in:0,1'],
                'proxies' => ['max:500', 'regex:#^(\*|[0-9a-f.:/]+(\s*,\s*[0-9a-f.:/]+)*)$#i'],
                default => ['max:500', 'not_regex:/[\r\n]/'],
            }];
        }
        if (isset($rules['UPDATE_REPOSITORY'])) {
            $rules['UPDATE_REPOSITORY'][] = 'regex:#^[\w.-]+/[\w.-]+$#';
        }

        return $rules;
    }
}
