# KI-Profil-Assistent

Eine Person lässt nach sich selbst suchen und bekommt Vorschläge für ihre Seite: Kurzbeschreibung, «Über mich», Werdegang, Projekte und Links, jeweils mit Quelle.

## Einrichten

1. «Plattform → KI-Assistent»: Basis-Adresse eines OpenAI-kompatiblen Endpunkts (die Plattform ruft `/chat/completions` darunter auf), Modell und gegebenenfalls Schlüssel eintragen.
2. Websuche wählen (siehe unten), speichern, «Gespeicherte Einstellungen testen».
3. Unter «Plattform → Tarife» beim gewünschten Tarif «KI-Profil-Assistent» anhaken und «KI-Vorschläge pro Person und Monat» setzen. Leer bedeutet unbegrenzt, was bei bezahlten Endpunkten Kosten ohne Deckel bedeutet.

## Websuche

| Wahl | Bedeutung |
|---|---|
| Keine Suche | Es werden nur die Links gelesen, die die Person angibt. |
| SearXNG | Eigener Suchdienst. In dessen `settings.yml` muss unter `search.formats` neben `html` auch `json` stehen. Unter Docker gehört er ins gleiche Netz wie die Plattform; die Adresse ist dann zum Beispiel `http://searxng:8080`. |
| Brave Search API | Kostenpflichtiger Dienst, braucht einen Schlüssel. |
| Das Modell sucht selbst | Für Endpunkte mit eingebauter Websuche. Angegebene Quellen prüft die Plattform nach; was sich nicht lesen lässt, ist als ungeprüft markiert. |

## Schutz vor Missbrauch

- Gesucht wird nur nach dem Namen des eigenen Kontos, für die eigenen Seiten. Firmen-Administratoren können nicht für Mitarbeitende suchen.
- Der Name bleibt nach der ersten Suche fest. Freigeben kann ihn die Plattform-Verwaltung unter «Benutzer».
- Ob jemand wirklich so heisst, kann die Plattform nicht prüfen. Jede Suche steht mit Konto und Name im Protokoll.
- Übernommen wird nur, was die Person anhakt. Adressen, Telefonnummern, E-Mail-Adressen und Geburtsdaten in Texten werden herausgefiltert; andere heikle Angaben schliesst die Anweisung an das Modell aus, was keine Garantie ist.

## Daten

Die Person stimmt vor der ersten Suche zu. An den KI-Endpunkt gehen Name, Angaben und Auszüge der gefundenen Seiten, an den Suchdienst die Suchanfragen. Funde werden verschlüsselt gespeichert und nach 7 Tagen gelöscht. Die mitgelieferte Datenschutzerklärung nennt den Dienst automatisch; eine selbst geschriebene musst du ergänzen.

## Betrieb

Die Suche läuft als Hintergrundauftrag: unter Docker im Worker, auf Shared Hosting mit dem Cron-Aufruf (dann bis zu einer Minute Wartezeit). Eine Antwort des Modells darf höchstens 60 Sekunden dauern.
