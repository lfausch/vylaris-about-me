# Deployment

## Reverse Proxy und TLS

Für Nginx Proxy Manager siehe [installation.md](installation.md#nginx-proxy-manager). Die Plattform stellt selbst keine Zertifikate aus. In Docker übernimmt das `install.sh --domain` mit Caddy (`docker-compose.https.yml`). Sonst übernimmt der Proxy (Caddy, Nginx Proxy Manager, Traefik) oder das Hosting-Panel übernimmt TLS. Hinter einem Proxy `TRUSTED_PROXIES` setzen, sonst stimmen Client-IP und `https`-Links nicht.

Beispiel mit Caddy:

```
about.example.ch {
    reverse_proxy 127.0.0.1:8080
}
```

## Eigene Domains der Kunden

1. Kunde fügt die Domain unter «Domains» hinzu und setzt den TXT- und den CNAME-Eintrag.
2. «DNS und SSL prüfen» bestätigt den Besitz.
3. Der Proxy muss die Domain annehmen und ein Zertifikat beziehen: pro Domain ein Eintrag, oder bei Caddy On-Demand-TLS. Dafür gibt es noch keinen Abfrage-Endpunkt in der Plattform, die erlaubten Domains daher im Proxy pflegen.

## Hintergrundaufgaben

| Betrieb | Einstellung |
|---|---|
| Nur Cron | `QUEUE_CONNECTION=database`, `artisan platform cron` oder die Cron-Adresse, möglichst jede Minute |
| Ohne Warteschlange | `QUEUE_CONNECTION=sync` |
| Worker | `QUEUE_WORKER=1` und `php artisan queue:work` |
| Redis | `QUEUE_CONNECTION=redis`, optional `CACHE_STORE=redis` |

Cron wird auch mit Worker gebraucht (Wiederholungen, Aufbewahrungsfristen, Backups, Verlängerungen).

## Betriebsarten (`PLATFORM_MODE`)

| | `self-hosted` (Standard) | `saas` |
|---|---|---|
| Gedacht für | Eigene Installation für sich, eine Firma oder einen Verein | Öffentliche Plattform, auf der sich Fremde registrieren und bezahlen |
| Limits und Funktionen | Keine. Alles ist freigeschaltet | Aus dem Tarif der Organisation (Standard: «Free») |
| Tarife, Zahlungen, Rechnungen | Ausgeblendet, `/billing` gibt 404 | Aktiv, mit Tarifwechsel und Zahlungsanbieter |
| Menü «Tarife» im Admin | Nicht sichtbar | Sichtbar |
| Lizenz | Nicht nötig | Nicht verwendet |

Die Betriebsart lässt sich im Admin unter «Server» ändern.

## Optionale Lizenzen

Nur wenn du Installationen mit Lizenz abgibst: Beim Anbieter `php artisan platform keys`, `LICENSE_PUBLIC_KEY` und `LICENSE_PRIVATE_KEY` setzen und unter «Plattform > Lizenzen» ausstellen. Beim Kunden `PLATFORM_MODE=self-hosted`, `LICENSE_PUBLIC_KEY` und optional `LICENSE_SERVER`. Eine aktive Lizenz bestimmt dann den Tarif; ohne Lizenz gilt keine Einschränkung. Ist der Lizenzserver nicht erreichbar, gilt die letzte Prüfung 14 Tage weiter.
