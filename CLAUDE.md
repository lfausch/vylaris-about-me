# Hinweise für Claude

## Branches
- Entwickelt wird auf `canary`. Nie direkt auf `beta` oder `main` committen oder pushen; diese bewegen nur die Release-Workflows.
- Commit-Betreff mit `feat:`, `fix:`, `perf:` oder `refactor:` beginnen (daraus entstehen die Release-Notes).
- Neue Arbeit nach einer Stable: `VERSION` erhöhen und in `CHANGELOG.md` den Abschnitt `## X.Y.Z` schreiben.

## Releases (Details: docs/releases.md)

**Beta-Release** (`beta-release.yml`): darfst du starten, nachdem eine zusammengehörende Aufgabe abgeschlossen ist.
1. Änderungen vollständig? 2. Tests grün (`php artisan test`)? 3. Auf `canary` gepusht und die CI für diesen Commit erfolgreich?
4. Starten (mit `commit`), 5. Lauf bis zum Ende verfolgen, 6. erst bei Erfolg Version und Tag melden.
Nicht nach jedem Push oder kleinen Fix, nie für unfertige Stände.

**Stable-Release** (`stable-release.yml`): nur wenn der Inhaber es ausdrücklich verlangt. Nie von selbst nach einer Beta.

**Beta-Bypass** (`beta-bypass.yml`): nie als gewöhnlicher Weg oder Ersatz für die Beta. Nur auf ausdrückliche Anweisung. Vorher klar sagen:
`beta` wird übersprungen, der aktuelle Stand von `canary` geht direkt produktiv, es entsteht ein reguläres Stable-Release. Erst nach der Bestätigung starten.

Keine Tokens oder Schlüssel ins Repository. Tags und Releases nie löschen oder überschreiben. Eine Freigabe in der Umgebung `production` erteilt nur der Inhaber.
