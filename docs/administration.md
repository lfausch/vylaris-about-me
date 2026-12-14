# Administration

Der Bereich «Plattform» ist nur für Super-Admins und unabhängig von den Rollen innerhalb einer Organisation.

| Seite | Zweck |
|---|---|
| Monitoring | Datenbank, Last, Speicher, Warteschlange, Cron, Fehlerquote, Lizenz |
| Benutzer | sperren, bestätigen, 2FA zurücksetzen, Super-Admin vergeben |
| Organisationen | Tarif zuweisen, als Reseller freischalten, sperren |
| Tarife | Preise, Limits und Funktionen frei definieren (leeres Limit = unbegrenzt) |
| Zahlungen | Rechnungen als bezahlt markieren, rückerstatten |
| Moderation | Meldungen, Massnahmen (aufhebbar), Wort- und Domainregeln, Verifizierung |
| Plugins | eingereichte Manifeste freigeben oder ablehnen |
| Protokolle | Audit, Sicherheit, Login, API, Abrechnung, System; Filter und CSV |
| Backups, Updates | siehe die eigenen Kapitel |
| Einstellungen | White Label, Registrierung, IP-Sperren, Backup-Plan, Mailvorlagen |

## Unternehmen und Vereine

Siehe [unternehmen.md](unternehmen.md).

## Organisationen und Rollen

Jeder Benutzer hat einen persönlichen Arbeitsbereich. Organisationen können Unterorganisationen haben; Rollen gelten nach unten weiter. Systemrollen: Inhaber, Admin, Editor, Betrachter; eigene Rollen sind frei kombinierbar. Niemand kann mehr Rechte vergeben, als er selbst hat.

## Zahlungsanbieter

Ein Anbieter erscheint, sobald seine Schlüssel in `.env` stehen. Webhook-Adressen: `/payments/webhook/stripe`, `/payments/webhook/paypal`, `/payments/webhook/mollie`. «Rechnung» (manuell) geht immer.

## Anmeldung mit externen Diensten

GitHub und Google über `*_CLIENT_ID`/`*_CLIENT_SECRET`, Rückruf `/auth/{anbieter}/callback`. Enterprise-SSO über OpenID Connect (`OIDC_*`), Rückruf `/auth/sso/callback`. SAML wird nicht unterstützt.
