# Updates

## Docker

```sh
git pull && docker compose up -d --build
```

Migrationen laufen beim Start. Vorher unter «Backups» sichern.

## Ohne Docker: signierte Pakete

1. Einmalig `php artisan platform keys`. Den privaten Schlüssel nur dort aufbewahren, wo Releases gebaut werden; `UPDATE_PUBLIC_KEY` in die `.env` der Installationen.
2. `VERSION` und `config/platform.php` anheben, `CHANGELOG.md` ergänzen.
3. `composer install --no-dev && npm ci && npm run build`
4. `UPDATE_PRIVATE_KEY=... php scripts/release.php stable`
5. ZIP unter «Plattform > Updates» hochladen.

Geprüft werden Signatur, Prüfsumme jeder Datei, Version, PHP-Version, Kanal und Pfade. Vor dem Einspielen entsteht ein Backup; schlägt etwas fehl, werden Dateien und Datenbank zurückgesetzt. Sehr grosse Uploads brauchen passende `upload_max_filesize` und `post_max_size`. Versionierung nach SemVer.
