# Updates

## Docker

Unter «Backups» sichern, die neue ZIP über den bestehenden Ordner entpacken (die `.env` bleibt, sie ist nicht im Paket) und `sh install.sh` ausführen. Bei einem Git-Klon: `git pull && sh install.sh`. Migrationen laufen beim Start. In Docker nicht unter «Plattform > Updates» aktualisieren, das ginge beim Neuerstellen des Containers verloren.

## Ohne Docker: signierte Pakete

1. Einmalig `php artisan platform keys`. Den privaten Schlüssel nur dort aufbewahren, wo Releases gebaut werden; `UPDATE_PUBLIC_KEY` in die `.env` der Installationen.
2. `VERSION` und `config/platform.php` anheben, `CHANGELOG.md` ergänzen.
3. `composer install --no-dev && npm ci && npm run build`
4. `UPDATE_PRIVATE_KEY=... php scripts/release.php stable` (ohne Schlüssel entsteht eine unsignierte ZIP, die sich nur für Neuinstallationen und manuelles Entpacken eignet)
5. ZIP unter «Plattform > Updates» hochladen. Version 1.0.0 lehnt echte Pakete ab (Fehler in der Pfadprüfung); von dort einmal manuell über den Ordner entpacken und `php artisan migrate --force` ausführen.

Geprüft werden Signatur, Prüfsumme jeder Datei, Version, PHP-Version, Kanal und Pfade. Vor dem Einspielen entsteht ein Backup; schlägt etwas fehl, werden Dateien und Datenbank zurückgesetzt. Sehr grosse Uploads brauchen passende `upload_max_filesize` und `post_max_size`. Versionierung nach SemVer.
