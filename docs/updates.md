# Updates

Die Plattform sucht neue Versionen in den [GitHub-Releases](https://github.com/lfausch/vylaris-about-me/releases) und installiert sie. Unter «Plattform > Updates» steht die installierte und die verfügbare Version.

- Geprüft wird einmal täglich ab 03:00 Uhr (Cron), ausserdem beim Öffnen der Seite und mit «Jetzt suchen».
- Automatisches Installieren ist eingeschaltet und dort abschaltbar.
- Installiert wird nur ein Paket mit gültiger Signatur. Vorher entsteht ein Backup; schlägt etwas fehl, werden Code und Datenbank zurückgerollt. Eine fehlgeschlagene Version wird nicht von selbst erneut versucht.
- Der Kanal «Stable» ignoriert Vorabversionen. «Beta» und «Staging» verhalten sich gleich und erhalten auch Vorabversionen. Die Kanäle sind keine Git-Branches: veröffentlicht wird immer von `main`, eine Vorabversion entsteht mit dem Haken «Vorabversion» im Workflow (Version zum Beispiel `1.5.0-beta.1`).

## Einmalige Einrichtung: der Signierschlüssel

Einen privaten Schlüssel erzeugen (braucht nur Docker):

```sh
docker run --rm php:8.3-cli php -r 'echo base64_encode(sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair())), PHP_EOL;'
```

Im Repository unter «Settings > Secrets and variables > Actions > New repository secret» als `UPDATE_PRIVATE_KEY` speichern. Zusätzlich sicher aufbewahren (Passwortmanager), nie ins Repository legen. Mehr ist nicht nötig: der öffentliche Schlüssel wird beim Release daraus abgeleitet und liegt in der ZIP (`resources/update.pub`).

Geht der Schlüssel verloren, nehmen bestehende Installationen keine Updates mehr an. Dann die nächste ZIP einmal von Hand darüber entpacken.

## Eine Version veröffentlichen

1. `VERSION` erhöhen und in `CHANGELOG.md` einen Abschnitt `## <Version>` schreiben, beides nach `main` pushen.
2. GitHub: «Actions > Release > Run workflow». Mit «Testlauf» wird nur gebaut, nichts veröffentlicht.

Der Workflow prüft Version, Changelog und Secret, führt ein paar Smoke-Tests aus (Installer, alle Seiten, Updater), baut die ZIP, signiert sie und legt das Release `v<Version>` mit ZIP und Prüfsumme an.

## Erstinstallation

Die ZIP aus dem Release installieren (nicht den Quellcode-Download von GitHub). Nur sie enthält den öffentlichen Schlüssel. Eine ältere Installation einmal von Hand auf das Release bringen: ZIP darüber entpacken, unter Docker `sh install.sh`, sonst `php artisan migrate --force`.

## Docker

Updates aus der Oberfläche landen im Volume `code`, das alle Container teilen, und bleiben bei Neustarts erhalten. Braucht eine Version ein neues Image (PHP, Erweiterungen, Startskript), lehnt der Updater sie mit einem Hinweis ab; dann die neue ZIP entpacken und `sh install.sh` ausführen. Wird das Image neu gebaut, gewinnt jeweils die höhere Version. Ein Zurückgehen auf eine ältere Version geht so nicht.

## Einstellungen aus der .env

Die meisten Werte lassen sich unter «Plattform > E-Mail», «Anmeldung und Zahlung» und «Server» ändern. Sie liegen in der Datenbank und haben Vorrang vor der `.env`; die Datei selbst bleibt unverändert. Ein leeres Feld übernimmt wieder den Wert aus der `.env`. Sperrt ein Wert alle aus, setzt `docker compose exec -u www-data app php artisan platform reset-config` alles zurück.

## Grenzen

- Ein Git-Klon ohne Docker (mit `.git`) aktualisiert sich nicht automatisch: `git pull`, `composer install --no-dev`, `npm ci && npm run build`, `php artisan migrate --force`.
- Die Dateien im Docker-Ordner auf dem Server (`docker-compose*.yml`, `install.sh`) ändert ein Update aus der Oberfläche nicht.
- Wird der PHP-Prozess mitten im Update beendet, bleibt der Wartungsmodus an: `php artisan up` (Docker: `docker compose exec app php artisan up`) und das Paket erneut installieren.

## Eigenes Repository

`UPDATE_REPOSITORY=besitzer/name` in der `.env`; bei einem privaten Repository zusätzlich `UPDATE_GITHUB_TOKEN` mit Leserecht auf den Inhalt.
