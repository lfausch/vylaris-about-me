# Entwicklung

```sh
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
php artisan serve        # der Web-Installer richtet die Datenbank ein
php artisan test         # SQLite im Speicher
```

## Aufbau

| Ort | Inhalt |
|---|---|
| `app/Services` | Fachlogik |
| `app/Http` | Controller und Middleware |
| `app/Models/Concerns/BelongsToOrganization.php` | Mandantenfilter |
| `config/components.php` | Schema aller Profilbausteine (Builder, Validierung) |
| `config/platform.php` | Rechte, Limits, Funktionen, Ereignisse |
| `resources/views/public` | öffentliche Seiten und Bausteine |
| `lang/` | Deutsch ist die Quellsprache, `en.json` die Übersetzung |

Neuer Profilbaustein: Eintrag in `config/components.php`, Ansicht unter `resources/views/public/components`, Texte in `lang/en.json`. Neue Sprache: `lang/<code>.json` und `lang/<code>/`, dann in `config/platform.php` unter `locales` eintragen. Der Test `TranslationTest` meldet fehlende englische Texte.
