# REST-API v1

Basis: `/api/v1`. Anmeldung mit `Authorization: Bearer <Schlüssel>`. Schlüssel entstehen unter «Integrationen», gehören zu genau einer Organisation und brauchen einen Tarif mit API-Zugriff. Limit: 120 Anfragen pro Minute und Schlüssel.

## Antwortformat

```json
{"data": [], "meta": {"page": 1, "per_page": 25, "total": 0, "last_page": 1}}
{"error": {"code": "not_found", "message": "..."}}
```

Listen kennen `page`, `per_page` (max. 100) und `sort` (mit `-` absteigend).

## Endpunkte

| Methode und Pfad | Recht | Filter / Felder |
|---|---|---|
| `GET /me` | beliebig | |
| `GET /profiles` | profiles:read | `kind`, `visibility`, `slug`; sort `title`, `created_at`, `updated_at` |
| `GET /profiles/{id}` | profiles:read | mit Komponenten (Entwurf) |
| `POST /profiles` | profiles:write | `title`, `slug`, `kind` |
| `PATCH /profiles/{id}` | profiles:write | `title`, `visibility`, `components` |
| `POST /profiles/{id}/publish` | profiles:write | |
| `DELETE /profiles/{id}` | profiles:write | |
| `GET /analytics` | analytics:read | `from`, `to`, `profile_id` |
| `POST /events` | events:write | `profile_id`, `name`, `type` (`custom`, `conversion`) |
| `GET /pages` | pages:read | `type`, `status`, `locale` |
| `POST /pages` | pages:write | `title`, `body`, `type`, `status`, `locale`, `slug` |
| `GET /media` | media:read | `mime`, `folder` |
| `POST /media` | media:write | `file` (multipart) |

`POST /licenses/check` ist der Endpunkt des Lizenzservers und braucht keinen Schlüssel.

## Webhooks

Unter «Integrationen» anlegen. Jede Zustellung trägt `X-Webhook-Id`, `X-Webhook-Event`, `X-Webhook-Timestamp` und `X-Webhook-Signature: sha256=HMAC(secret, "<timestamp>.<body>")`. Bis zu fünf Versuche mit wachsendem Abstand; manuelle Wiederholung im Protokoll. Ziele in privaten Netzen sind gesperrt.

Ereignisse: `profile.published`, `form.submitted`, `booking.requested`, `member.joined`, `domain.verified`, `payment.succeeded`, `report.created`.
