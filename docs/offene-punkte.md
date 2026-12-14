# Offene Punkte zu 1.6.0

Die Anforderungen wurden in der Breite umgesetzt. Folgendes fehlt, ist vereinfacht oder ungeprüft.

## Nicht umgesetzt

- SAML und SCIM (SSO nur über OpenID Connect); die Plattform ist selbst kein OAuth-Server.
- Web Push: Browser-Meldungen erscheinen nur, solange die Plattform in einem Tab offen ist.
- Fertige Konnektoren für Zapier, Make, n8n, WordPress, GitHub, Google Workspace (nur Webhooks und API).
- Zertifikatsausstellung für eigene Domains und ein Abfrage-Endpunkt für On-Demand-TLS.
- Kostenpflichtige Plugins und Auszahlungen an Entwickler.
- Mehrwertsteuer auf Rechnungen, anteilige Verrechnung beim Tarifwechsel, automatischer Einzug für Reseller-Kunden.
- Verlauf auf der Statusseite (sie zeigt nur den aktuellen Zustand).
- Lokal ohne Schlüssel gebaute ZIPs sind unsigniert; der Updater nimmt nur Releases aus dem Workflow an.
- Installation in einem Unterordner einer Domain.

## Unternehmen und Vereine

- Kein Abgleich mit Verzeichnisdiensten (Entra ID, Google Workspace); Aufnahme von Hand, per CSV, Link oder Domain.
- Ob Firmenname und Adresse zur bestätigten Domain passen, wird nicht geprüft.
- Ohne funktionierenden Mailversand müssen Einladungslinks von Hand weitergegeben werden.

## Rechtstexte

- Die Vorlagen sind nicht anwaltlich geprüft und nur auf Deutsch vorhanden.
- Nach Änderungen an den Texten wird keine erneute Zustimmung eingeholt.
- Keine Vertretung in der EU nach Art. 27 DSGVO benannt; ob eine nötig ist, muss geprüft werden.

## Abhängigkeiten

- `laragear/webauthn` (Passkeys) wird nicht mehr gepflegt; als Ersatz ist `laravel/passkeys` genannt. Keine bekannten Sicherheitslücken, der Wechsel steht noch aus.

## Vereinfacht

- Builder: freie Positionierung nur für Desktop; geräteabhängig sind Breite und Sichtbarkeit, nicht Typografie; keine verschachtelten Blöcke; Animationen aus einer festen Auswahl; einige Auswahlwerte sind nicht übersetzt.
- Workflow-Builder als Formular mit Schritten, keine Zeichenfläche; höchstens zwei Verzweigungsebenen.
- CMS mit Markdown-Editor ohne WYSIWYG; flache Navigation.
- Medienrechte gelten pro Organisation, nicht pro Ordner.
- Länderstatistik nur, wenn der Proxy `CF-IPCountry` oder `X-Country-Code` setzt.
- Eigenes HTML ohne JavaScript.
- Sprachpakete: Deutsch und Englisch.

## Nicht geprüft

- Stripe (nur Signatur und Ablauf mit simulierten Antworten), PayPal, Mollie, echter E-Mail-Versand, GitHub-, Google- und OIDC-Anmeldung.
- Passkeys mit einem echten Authenticator.
- Verifizierung eigener Domains und SSL-Prüfung gegen echtes DNS.
- Ein Update aus einem echten GitHub-Release (getestet gegen eine nachgebildete GitHub-Schnittstelle in Docker), und Updates auf Shared Hosting.
- Echte Shared-Hosting-Panels (Plesk, cPanel, HestiaCP) und LiteSpeed. Getestet ist die entpackte ZIP auf Apache ohne angepassten Document Root, mit MySQL 8 und ohne `proc_open`.
- `install.sh` mit einer echten Domain und öffentlichem Zertifikat (getestet mit `localhost`).
- Last- und Performance-Tests, Penetrationstest, formale Prüfung nach WCAG 2.2 AA.
- Automatische Tests decken CMS, Reseller, Domains, Passkeys, externe Anmeldung und die schreibende API nur am Rand oder gar nicht ab.
