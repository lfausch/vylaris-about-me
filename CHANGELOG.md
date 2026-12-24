# Änderungsprotokoll

## 1.10.3

- Oberfläche überarbeitet: Toast-Meldungen statt fester Karten, Bestätigungsdialog statt Browser-Abfrage, Ladezustand und Doppelklick-Schutz bei Formularen, Seitenwechsel-Balken, Inline-Fehler an Feldern, einheitliche Leerzustände, neue Fehlerseiten mit Auswege-Knöpfen, Befehlspalette (Strg+K), Skip-Link und Tastenkürzel. Tabellen scrollen auf dem Handy statt die Seite zu verbreitern, die Nutzungsanzeige im Tarif nutzt den Fortschrittsbaustein, das Live-Fenster der Statistik zeigt Platzhalter und Fehlerhinweis. Siehe `docs/ui.md`.
- Die automatische Prüfung (CI) installiert nicht mehr bei jedem Push mit Docker, sondern prüft das Release-Paket mit einem kurzen Smoke-Test.
- Die Update-Seite ist neu gestaltet: oben der Status mit Installieren-Knopf und den Release-Notizen der neuen Version, darunter die Neuigkeiten aller Versionen als aufklappbare Liste mit Markierung der installierten Version. Einstellungen, manuelles Paket und Verlauf stehen daneben.
- Sicherheitsupdates für Abhängigkeiten (guzzle, mehrere Symfony-Pakete, phpseclib, league/commonmark). Die Paketliste `composer.lock` ist wieder auf dem Stand von `composer.json`.

## 1.10.2

- Neue Installationen starten als «self-hosted»: keine Tarife, keine Zahlungen, keine Limits, keine Lizenz. Wer eine öffentliche Plattform mit Tarifen betreibt, stellt die Betriebsart im Admin unter «Server» auf «saas».
- Die Lizenzfunktion ist entfernt: keine Lizenzseite, keine Lizenzschlüssel, kein Lizenzserver. Die Tabelle `licenses` wird beim Update gelöscht.

## 1.10.1

- Neue Release-Pipeline mit den Branches `canary`, `beta` und `main` und drei manuell gestarteten Workflows (Beta, Stable, Beta-Bypass). 
- Update-Kanäle: «Stable» installiert nur Releases, «Beta» zusätzlich auch Vorabversionen. Der Kanal «Staging» entfällt; wer ihn gewählt hatte, ist auf «Beta».

## 1.10.0

- Konto erstellen mit nur einem Passwortfeld; jedes Passwortfeld lässt sich anzeigen.
- Neue Seiten führen durch die ersten Schritte (Foto, Beschreibung, erster Link). Nach dem Veröffentlichen stehen Adresse, Kopieren und QR-Code direkt da.
- Firmen: Die Übersicht zeigt den nächsten Schritt statt leerer Zahlen. Während der Einrichtung ist das Menü kürzer, der Assistent fragt Kontaktangaben nur auf Wunsch.
- Mitarbeitende: Liste zuerst, Hinzufügen auf Knopfdruck (einzeln, Liste oder Beitrittslink). Einladungs- und Beitrittslinks lassen sich kopieren.

## 1.9.1

- In der Oberfläche heisst es überall «Seite» statt «Profil».
- Wer eine einzige private Seite hat, sieht «Meine Seite» und landet direkt im Editor. Teilen, Löschen und «Weitere Seite» sind dort erreichbar.

## 1.9.0

- KI-Profil-Assistent: sucht auf Wunsch, was öffentlich über die eigene Person zu finden ist, und schlägt Inhalte für die eigene Seite vor. Übernommen wird nur Angehaktes.
- Einrichtung unter «Plattform → KI-Assistent» mit beliebigem OpenAI-kompatiblem Endpunkt und wahlweise SearXNG, Brave Search oder einem selbst suchenden Modell. Freischaltung und Monatskontingent pro Tarif.

## 1.8.0

- Neue Seite «Design»: Themes wählen und anpassen (Schrift, Knöpfe, Karten, Ecken, Kacheln, Hintergrundbild, Effekte). Einzelne Themes sind bezahlten Tarifen vorbehalten. Themes selbst pflegt nur noch die Plattform-Verwaltung.
- Seiten-Editor neu aufgebaut, mit Live-Vorschau, Sortieren per Ziehen und Rückgängig beim Löschen. Frei positionierte Layouts lassen sich nicht mehr bearbeiten, nur noch auf eine Liste umstellen.
- Firmen und Vereine melden sich unter `/{firma}/login` an und verwalten unter `/{firma}/verwaltung`, auf Wunsch auf der eigenen Domain.
- SSO-Einrichtung als Assistent mit Anbieterwahl und Verbindungstest.
- E-Mail-Signatur neu: drei Varianten, Foto, Kopie als HTML, Anleitung.
- Domains gibt es nur noch für Unternehmen und Vereine; «Tarif und Rechnungen» liegt unter «Mein Konto».
- Entfernt: das Modul «Inhalte» (Website und Blog) samt API-Endpunkten `/pages`. Vorhandene Daten bleiben in der Datenbank.

## 1.7.0

- Die Werte aus der `.env` lassen sich in der Plattform-Verwaltung ändern: E-Mail, Zahlungsanbieter, Anmeldedienste und Server-Einstellungen. Geheimnisse werden verschlüsselt gespeichert, zum Speichern braucht es das Passwort.
- Notausgang, falls ein Wert aussperrt: `php artisan platform reset-config`.

## 1.6.1

- Behoben: Updates aus der Oberfläche brachen mit «Invalid or uninitialized Zip object» ab, weil statt der ZIP nur die Beschreibung der Datei heruntergeladen wurde.

## 1.6.0

- Jede Person sieht nur, was auf sie zutrifft. Selten gebrauchte Werkzeuge liegen unter «Erweitert», Statistik und Nachrichten erscheinen erst, wenn es etwas zu zeigen gibt.
- Neue Privatpersonen starten mit einem einzigen Formular: Name und Adresse.
- Wer eine Firma oder einen Verein führt, landet direkt in der Verwaltung.
- Betreiber: Übersicht mit «Zu erledigen», Zahlen im Menü, Einstellungen nach Themen getrennt und eine Test-E-Mail.

## 1.5.0

- Firmen- und Vereinsverwaltung als eigene Oberfläche mit eigener Seitenleiste, inklusive Statistik, Abrechnung sowie Rollen und Zugriffen.
- Die Plattform-Verwaltung hat ebenfalls eine eigene Seitenleiste.

## 1.4.0

- Mitgelieferte Rechtstexte (Impressum, Datenschutz, Nutzungsbedingungen, Auftragsbearbeitungsvertrag), ausgefüllt mit den Betreiberangaben unter «Plattform → Einstellungen». Eigene Texte haben Vorrang.
- Firmen und Vereine akzeptieren den Auftragsbearbeitungsvertrag; Zustimmungen werden mit Fassung und Zeitpunkt festgehalten.
- QR-Code (PNG, SVG), druckbare Visitenkarte und E-Mail-Signatur für jede Seite.
- Statistik pro Person und CSV-Export für Firmen und Vereine.
- Neue Startseite mit den drei Kontotypen.

## 1.3.0

- Neue Kontotypen: Privatperson, Unternehmen, Verein.
- Unternehmen und Vereine mit eigener Adresse `/{firma}` und Seiten für Personen unter `/{firma}/{name}`.
- Verwaltungsbereich mit Einrichtungsassistent, Firmen-Links, Design und wählbaren Vorgaben.
- Personen einzeln, als Liste, per Beitrittslink oder über die Domain aufnehmen; «Meine Seite» für Mitarbeitende.
- Freischaltung neuer Unternehmen per bestätigter Domain oder durch den Super-Admin.
- Geändert: Die automatische Aufnahme über eine bestätigte Domain legt jetzt eine Personenseite an statt der Rolle «Betrachter».
- Geändert: Eine Einladung bestätigt die E-Mail-Adresse nur noch, wenn sie per E-Mail zugestellt wurde.
- Beim Update: Bestehende Organisationen gelten als freigeschaltete Unternehmen (unter «Angaben» auf «Verein» umstellbar). Profile mit den jetzt belegten Adressen `company`, `join` oder `my-page` werden umbenannt.

## 1.2.0

- Updates kommen direkt aus den GitHub-Releases: Prüfung einmal täglich, Installation automatisch oder per Knopf, nur mit gültiger Signatur.
- Unter Docker liegt der Code in einem Volume, damit Updates alle Container erreichen und Neustarts überstehen.
- Manueller GitHub-Workflow «Release», der die Version aus `VERSION` veröffentlicht.
- Behoben: Ein abgebrochener oder doppelt gestarteter Installationsversuch konnte die Einrichtung dauerhaft blockieren («Table already exists»).

## 1.1.0

- `install.sh` richtet die Docker-Installation ein und aktualisiert sie, auf Wunsch mit automatischem HTTPS.
- Betrieb hinter Nginx Proxy Manager mit `install.sh --npm`, ohne offenen Port auf dem Server.
- Ein gemeinsames Paket für Docker und Shared Hosting.
- Shared Hosting: läuft auch ohne anpassbaren Document Root; Logos ohne `storage:link`; Cron ohne `proc_open`, als Befehl `platform cron` oder als geheime Adresse.
- Behoben: Statusseite und Plattform-Übersicht brachen mit Fehler 500 ab, sobald Cron einmal gelaufen war.
- Behoben: Der Updater lehnte echte Release-Pakete ab, weil sie `.env.example` enthalten.

## 1.0.0

Erste Version: Profile mit visuellem Builder, Themes und eigenen Domains; Organisationen, Rollen und Einladungen; CMS, Medienbibliothek und datenschutzfreundliche Analytics; Tarife, Zahlungen, Lizenzen und Reseller; REST-API, Webhooks, Plugins und Automationen; Administration, Protokolle, Backups, Monitoring, Moderation und Updates; Web-Installer; Docker; Deutsch und Englisch.

Einschränkungen: siehe `docs/offene-punkte.md`.
