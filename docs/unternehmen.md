# Unternehmen und Vereine

Bei der Registrierung wählt man zwischen Privatperson, Unternehmen und Verein. Unternehmen und Vereine erhalten eine eigene Adresse `/{firma}` und für jede Person eine Seite unter `/{firma}/{name}`.

## Einrichtung

Die Verwaltung ist eine eigene Oberfläche mit eigener Seitenleiste. Wer eine Firma oder einen Verein führt, landet direkt dort. Gibt es auch private Seiten, wechselt man oben in der Seitenleiste. Eine neue Organisation legt man unter «Mein Konto» an.

Nach der Bestätigung der E-Mail-Adresse führt der Assistent durch sechs Schritte: Angaben, Design (Logo, Farbe), Firmen-Links, Vorgaben, Domain, Personen. Jeder Schritt lässt sich später unter «Unternehmen» bzw. «Verein» ändern.

## Personen aufnehmen

| Weg | Ablauf |
|---|---|
| Einzeln | Name und E-Mail erfassen; die Seite entsteht sofort, die Einladung geht per E-Mail raus |
| Liste | Bis 200 Zeilen einfügen oder als CSV hochladen: Name; E-Mail; Funktion; Telefon; Abteilung |
| Beitrittslink | Ein Link für alle. Mit bestätigter Adresse der Firmendomain ist man sofort dabei, sonst gibt die Verwaltung frei |
| Domain | Wenn eingeschaltet, erhält jede Registrierung mit einer Adresse der bestätigten Domain eine Seite |

Kann keine E-Mail zugestellt werden, zeigt die Oberfläche den Einladungslink einmal an, damit man ihn selbst weitergibt. Er gilt 14 Tage.

## Vorgaben

- **Pflichtteil plus Eigenes:** Pflicht-Links und Design sind fest, jede Person ergänzt Foto, Kontakt, Text und eigene Links.
- **Nur Firma:** Personen ändern nur Foto und Kontaktdaten.
- **Nur Vorschlag:** Links und Design werden beim Anlegen übernommen und sind danach frei änderbar.

In den ersten beiden Fällen wirken Änderungen an Firmen-Links und Design sofort auf allen Seiten.

## Anmeldung und eigene Domain

Jede Firma und jeder Verein hat eine eigene Anmeldeseite unter `/{firma}/login`; die Verwaltung liegt unter `/{firma}/verwaltung`.

Auf Wunsch läuft beides auf einer eigenen Domain, zum Beispiel `team.firma.ch`:

1. Unter «Domains» die Domain erfassen, als Ziel «Anmeldung und Verwaltung» wählen und per DNS-Eintrag bestätigen.
2. Die Domain per CNAME oder A-Record auf die Plattform zeigen lassen.
3. Der Betreiber nimmt die Domain zusätzlich im Reverse Proxy auf (Nginx Proxy Manager: beim Proxy Host als weiteren Domain-Namen, mit Zertifikat).

Auf einer eigenen Domain meldet man sich nur mit E-Mail und Passwort an (kein SSO, keine Passkeys, keine Anmeldung über GitHub oder Google).

## Freischaltung

Neue Firmenseiten sind erst öffentlich, wenn die Domain per DNS-Eintrag bestätigt ist oder ein Super-Admin sie unter «Plattform → Organisationen» freischaltet. Unter «Plattform → Einstellungen» lässt sich stattdessen «Sofort öffentlich» wählen.

Eine bestätigte Domain belegt, dass jemand diese Domain verwaltet, nicht dass Name und Adresse der Firma dazu passen. Die bestätigte Domain wird deshalb öffentlich angezeigt. Missbrauch kann über «Melden» gemeldet und unter «Organisationen» gesperrt werden.

Nach der Freischaltung bleibt die Adresse `/{firma}` fest, damit gedruckte Links und QR-Codes gültig bleiben.

## Austritt

Wird eine Person entfernt, werden ihre Seite und ihre hochgeladenen Fotos gelöscht. Ihre Adresse leitet auf die Firmenseite weiter. Ihr Konto bleibt bestehen.

## Teilen und Auswertung

Unter «Teilen» gibt es zu jeder Seite einen QR-Code, eine druckbare Visitenkarte (85 × 55 mm) und eine E-Mail-Signatur. Aufrufe über QR-Code und Signatur erscheinen in der Statistik als eigene Quellen. Die Firmenübersicht zeigt die meistbesuchten Personen; die Liste der Personen lässt sich als CSV exportieren.

## Auftragsbearbeitungsvertrag

Sind die Betreiberangaben erfasst, akzeptiert jede Organisation den Vertrag bei der Registrierung. Bestehende Organisationen werden in ihrer Übersicht dazu aufgefordert.

## Kosten

Im Tarif «Free» sind 5 Personen enthalten, in «Pro» 50, in «Business» unbegrenzt viele. Ein Super-Admin kann das Limit pro Organisation überschreiben. Die Tarife lassen sich unter «Plattform → Tarife» ändern.
