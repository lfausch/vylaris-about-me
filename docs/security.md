# Sicherheit

- Mandantentrennung: jede Zeile trägt `organization_id`; ein globaler Filter liefert für Fremdes 404.
- Sichtbarkeit (öffentlich, nicht gelistet, privat, Passwort, Zeitfenster) wird serverseitig geprüft, auch für Medien.
- Anmeldung: Passwort mit mindestens 10 Zeichen, Ratenlimit, TOTP mit Wiederherstellungscodes, Passkeys.
- Eigenes HTML läuft in einem `iframe` ohne Skripte und ohne Zugriff auf die Seite.
- Ausgehende Anfragen (Webhooks, Automationen) sind gegen SSRF geschützt.
- Uploads: Typ anhand des Inhalts, Bilder werden neu kodiert, SVG und Skripte abgelehnt, optional ClamAV (`CLAMAV_BIN`).
- Analytics ohne Cookies und ohne gespeicherte IP; `DNT` wird beachtet.
- Header inklusive Content-Security-Policy. Die CSP erlaubt `unsafe-eval` (Alpine.js) und Inline-Stile.

Betrieb: `APP_DEBUG=false`, HTTPS, `SETUP_TOKEN` vor der Installation, Zwei-Faktor für Super-Admins, Admin-Bereich auf IPs einschränken, `composer audit` und `npm audit` vor Releases. Es gab noch kein externes Audit und keinen Penetrationstest.
