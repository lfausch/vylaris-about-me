# Plugins

Plugins sind beschreibend: Auf der Plattform läuft nie fremder PHP-Code. Ein Plugin besteht aus einem Manifest mit optionalem Widget und Webhook.

```json
{
  "slug": "hallo-widget",
  "name": "Hallo-Widget",
  "version": "1.0.0",
  "requires": "1.0.0",
  "description": "Zeigt eine Begrüssung.",
  "permissions": ["widget", "events:form.submitted"],
  "settings": [{"key": "text", "label": "Begrüssung"}],
  "widget": "<p>{{text}}</p>",
  "webhook": "https://example.org/hook"
}
```

| Recht | Bedeutung |
|---|---|
| `widget` | Widget auf Profilen anzeigen |
| `widget:script` | JavaScript im isolierten Rahmen |
| `events:profile.published`, `events:form.submitted`, `events:booking.requested` | Ereignisse an den Webhook |

Das Widget läuft in einem `iframe` ohne `allow-same-origin`, ohne Zugriff auf Cookies oder die Seite. Webhooks sind mit `X-Signature` (HMAC-SHA256 über den Inhalt, Schlüssel der Installation) signiert. Einreichen im Entwicklerportal; ein Super-Admin gibt frei.
