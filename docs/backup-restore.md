# Backup und Wiederherstellung

Ein Backup ist ein ZIP mit allen Datenbankzeilen (JSON) und den Uploads, mit Prüfsumme. Es liegt in `storage/app/backups`. Zeitplan und Aufbewahrung: «Plattform > Einstellungen»; Ausführung per Cron.

Nicht enthalten ist die `.env` (bei Docker `storage/app/.app-key`). Ohne den `APP_KEY` sind verschlüsselte Werte nach einer Wiederherstellung nicht lesbar, darum separat sichern. Backups liegen auf demselben Server: regelmässig herunterladen oder extern kopieren.

Wiederherstellen: «Prüfen», dann `RESTORE` eintippen und «Wiederherstellen». Die Datenbank wird in einer Transaktion ersetzt, danach die Uploads. Für einen neuen Server zuerst dieselbe Version installieren.
