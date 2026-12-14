# Änderungsprotokoll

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
