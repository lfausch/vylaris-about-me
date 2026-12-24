# Oberfläche: Designsystem und Entscheidungen

## Grundsätze
- Architektur, Funktionen, API und Datenbank bleiben unverändert. Keine neuen Abhängigkeiten (Alpine, Tailwind und Boxicons waren schon da).
- Es werden nur Muster eingebaut, die einen echten Einsatz haben. Fortschritte und Zustände werden nie erfunden: ohne bekannten Wert zeigt `x-progress` eine unbestimmte Anzeige.
- Bewegung ist knapp, nutzt die Tokens unten und entfällt bei `prefers-reduced-motion`. Buttons haben keine Klick-Animation, Hover ist erlaubt.

## Tokens (`resources/css/app.css`)
Farben `primary`, `accent`, `bg`, `panel`, `panel2`, `line`, `ink`, `muted`; Status `--ok`, `--warn`, `--bad`, `--info`; Zeiten `--dur-fast` (.12 s), `--dur` (.2 s), `--dur-slow` (.4 s); Kurve `--ease`.

## Bausteine
| Baustein | Zweck |
|---|---|
| `<x-empty>` | Leer- oder Fehlerzustand mit Titel, Erklärung und optionaler Aktion |
| `<x-skeleton>` | Platzhalter in Form des Inhalts (`lines`, `card`, `table`, `stat`) |
| `<x-progress>` | Balken oder Ring, nur mit echtem Wert; ohne Wert unbestimmt |
| `<x-time>` | Relative Zeit, exakte Zeit im `title` |
| `<x-field>` | Eingabe mit Inline-Fehler, `aria-invalid`, `aria-describedby` |
| Toasts (`window.toast`, `data-toast`) | Rückmeldung; Fehler bleiben stehen, Rest verschwindet, Pause bei Hover und Fokus |
| `confirmDialog` | Native `<dialog>` statt `window.confirm`; bei destruktiven Aktionen liegt der Fokus auf „Abbrechen“ |
| Befehlspalette (Strg/Cmd+K) | Baut sich aus der echten Seitenleiste, dazu Aktionen und zuletzt besuchte Seiten |
| Fehlerseiten | `errors/shell.blade.php`, eigenständig ohne Build; 503 prüft `/up` selbst, 429 zeigt Wartezeit nur mit `Retry-After` |

## Verhalten (`resources/js/ui.js`)
Doppelklick-Schutz und Ladezustand beim Absenden, Fortschrittsbalken oben bei Seitenwechsel (nach 250 ms), Warnung bei ungespeicherten Änderungen (`data-guard`), Textareas wachsen mit, Zeichenzähler ab `maxlength` 20, Fokus auf das erste fehlerhafte Feld, Offline-Hinweis, Nach-oben-Knopf, Tastenkürzel (`?` zeigt sie).

## Barrierefreiheit
Skip-Link, `<main id="main">`, Menü mit `aria-expanded`/`aria-controls` und Esc, Palette als Combobox mit Listbox, sichtbarer Fokus, `forced-colors`-Regeln.

## Bewusst nicht umgesetzt
Breadcrumbs (flache Navigation), Kanban (kein passender Datentyp), einklappbare Mini-Seitenleiste (Menü ist schon schlank), geführte Tour (der Einrichtungsassistent deckt das ab), zusätzliche Diagramme (vorhandene Charts genügen), simulierte Status- oder Fortschrittswerte.
