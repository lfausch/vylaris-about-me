# Installation

## Voraussetzungen

PHP 8.3 mit `pdo_mysql` oder `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `sodium`, `curl`, `dom`, `intl`; MariaDB oder MySQL (SQLite für kleine Installationen). Redis, Node und dauerhafte Worker sind nicht nötig.

## Docker (empfohlen)

```sh
git clone https://github.com/lfausch/vylaris-about-me.git
cd vylaris-about-me
cp .env.docker.example .env   # DB_PASSWORD, SETUP_TOKEN, APP_URL setzen
docker compose up -d --build
```

Die Plattform hört auf `127.0.0.1:8080`. Davor gehört ein Reverse Proxy mit TLS (siehe [deployment.md](deployment.md)). Danach `APP_URL` im Browser öffnen und den Installer ausfüllen. Die Datenbank ist in Docker vorgegeben.

## Shared Hosting, Plesk, cPanel, HestiaCP

1. Release-Paket hochladen und entpacken. Ein Paket erzeugt `php scripts/release.php` (siehe [updates.md](updates.md)); es enthält die Composer-Pakete und die gebauten Assets.
2. Den Document Root auf den Ordner `public/` legen. Das ist zwingend, sonst sind `.env` und Uploads nicht geschützt.
3. `storage/` und `bootstrap/cache/` müssen beschreibbar sein, ebenso das Projektverzeichnis für die `.env`.
4. Empfohlen: vorab `.env.example` nach `.env` kopieren und `SETUP_TOKEN` setzen.
5. Domain aufrufen, der Installer (`/install`) startet. SSH ist nicht nötig.
6. Cronjob jede Minute: `* * * * * php /pfad/zum/projekt/artisan schedule:run >/dev/null 2>&1`

Ohne Release-Paket: Repository klonen und `composer install --no-dev --optimize-autoloader` ausführen. Die Assets unter `public/build` erzeugt `npm ci && npm run build`.

## Nach der Installation

Der Installer sperrt sich selbst (`storage/app/installed`). Danach unter «Plattform» prüfen: Branding und Rechtstexte, Tarife, E-Mail-Versand (`MAIL_*` in `.env`), Cron-Status im Monitoring.
