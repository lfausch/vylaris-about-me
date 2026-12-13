# Installation

## Voraussetzungen

PHP 8.3 mit `pdo_mysql` oder `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `sodium`, `curl`, `dom`, `intl`; MariaDB oder MySQL (SQLite für kleine Installationen). Redis, Node und dauerhafte Worker sind nicht nötig.

## Das Paket

`vylaris-about-me-<Version>.zip` ist für beide Betriebsarten dasselbe. Es enthält die Composer-Pakete, die gebauten Assets und alle Docker-Dateien. Die Dateien liegen direkt in der ZIP, also in einen eigenen Ordner entpacken (versteckte Dateien wie `.htaccess` mitkopieren).

## Docker

Voraussetzung: Docker mit dem Plugin `docker compose`.

```sh
unzip vylaris-about-me-*.zip -d vylaris-about-me
cd vylaris-about-me
sh install.sh
```

| Aufruf | Wirkung |
|---|---|
| `sh install.sh --domain about.example.ch` | mit automatischem HTTPS (Caddy, Ports 80 und 443 frei, DNS zeigt auf den Server) |
| `sh install.sh --url https://about.example.ch` | hinter dem eigenen Reverse Proxy, lauscht auf `127.0.0.1:8080` |
| `sh install.sh --url http://192.168.1.20:8080` | im lokalen Netz ohne HTTPS |
| `sh install.sh --port 9000` | anderer lokaler Port |
| `sh install.sh stop`, `status`, `logs` | Dienste anhalten, anzeigen, Protokoll |

Das Skript erzeugt beim ersten Mal die `.env` mit zufälligem Datenbankpasswort und Setup-Token, baut das Image, startet die Dienste und zeigt Adresse und Token. Danach `/install` im Browser ausfüllen. Ein erneuter Aufruf ändert die vorhandene `.env` nur bei den angegebenen Optionen.

E-Mails landen zuerst nur im Protokoll. Für den Versand in der `.env` `MAIL_MAILER=smtp` und die `MAIL_*`-Werte setzen und `sh install.sh` erneut ausführen.

## Shared Hosting, Plesk, cPanel, HestiaCP

SSH, Composer, Node und Docker sind nicht nötig.

1. Eigene Domain oder Subdomain anlegen. Ein Unterordner (`example.ch/about`) wird nicht unterstützt.
2. ZIP hochladen und in das Verzeichnis der Domain entpacken.
3. Wenn möglich den Document Root auf den Unterordner `public/` legen. Geht das nicht, leitet die mitgelieferte `.htaccess` alles nach `public/` um (Apache oder LiteSpeed mit `mod_rewrite`). Unter nginx ohne Apache ist `public/` als Document Root zwingend.
4. PHP 8.3 wählen. `storage/`, `bootstrap/cache/` und das Projektverzeichnis (für die `.env`) müssen beschreibbar sein.
5. Im Panel eine MariaDB- oder MySQL-Datenbank anlegen.
6. Empfohlen: vorab `.env.example` nach `.env` kopieren und ein langes `SETUP_TOKEN` setzen.
7. Domain aufrufen, der Installer (`/install`) startet.
8. Prüfen, dass `https://deine-domain/.env` nicht die Datei anzeigt.
9. Cronjob einrichten. Beide Aufrufe stehen nach der Installation unter «Plattform»:
   - `php /pfad/zum/projekt/artisan platform cron`
   - oder, wenn nur Adressen aufgerufen werden können: `https://deine-domain/cron/<geheimes Token>`

Jede Minute ist ideal. Bei selteneren Aufrufen werden E-Mails, Webhooks und geplante Veröffentlichungen entsprechend später ausgeführt.

## Aus dem Repository

`git clone`, dann für Docker `sh install.sh`. Ohne Docker `composer install --no-dev --optimize-autoloader` und `npm ci && npm run build`.

## Nach der Installation

Der Installer sperrt sich selbst (`storage/app/installed`). Danach unter «Plattform» prüfen: Branding und Rechtstexte, Tarife, E-Mail-Versand (`MAIL_*` in `.env`), Cron-Status im Monitoring.
