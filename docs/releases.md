# Releases

Es gibt drei Release-Wege. Jeder wird von Hand gestartet; ein Push, Commit oder Tag veröffentlicht nie etwas.

## Branches

| Branch | Zweck | Wer ändert ihn |
|---|---|---|
| `canary` | Entwicklung: neue Funktionen und Fehlerbehebungen | Entwickler und Claude, mit normalen Commits |
| `beta` | Der zuletzt als Beta veröffentlichte Stand | nur der Workflow «Beta-Release» |
| `main` | Der zuletzt als Stable veröffentlichte Stand, Standardbranch | nur «Stable-Release» und «Beta-Bypass» |

Regulär: `canary` → `beta` → `main`. Ausnahme: `canary` → `main`.

`beta` und `main` werden ausschliesslich per **Fast-forward** nachgezogen. Sie zeigen danach auf genau denselben Commit wie die Quelle: keine Merge-Commits, kein Force-Push. Wer doch direkt auf `main` committet (Hotfix), muss `main` nach `canary` mergen, sonst brechen die Workflows mit einem Hinweis ab.

Die Workflow-Dateien liest GitHub vom Standardbranch. Änderungen an den Workflows wirken deshalb erst, wenn sie mit einem Stable-Release auf `main` angekommen sind.

## Versionierung

Die Datei `VERSION` ist die einzige Quelle und enthält immer `X.Y.Z` (SemVer), ohne Zusatz. Zu jeder Version gehört ein Abschnitt `## X.Y.Z` in `CHANGELOG.md`. Die Workflows committen selbst nichts.

| Release | Tag | Titel | GitHub |
|---|---|---|---|
| Beta | `vX.Y.Z-beta.N` | Vylaris About Me vX.Y.Z Beta N | Pre-Release |
| Stable | `vX.Y.Z` | Vylaris About Me vX.Y.Z | Release («latest») |

- Der Titel kommt aus der ersten Überschrift der `README.md`.
- `N` ist die höchste vorhandene Beta-Nummer dieser Version plus 1. Ein zweiter Start für denselben Commit erzeugt keine neue Nummer.
- Im Beta-Paket steht in `VERSION` `X.Y.Z-beta.N`. Nur so erhält eine Beta-Installation später die nächste Beta und die Stable. Diese Änderung wird nicht committet.
- Nach einer Stable muss die nächste Arbeit auf `canary` `VERSION` erhöhen.
- Vorhandene Tags und Releases werden nie überschrieben oder ersetzt. Die Version muss höher sein als jede vorhandene Stable.

## Workflows

Starten unter «Actions > (Name) > Run workflow», Branch **main**.

| Eingabe | Bedeutung |
|---|---|
| `version` | Optional. Erwartete Version; sie muss zur `VERSION`-Datei passen, sonst Abbruch. |
| `commit` | Optional. Erwarteter Commit (mind. 7 Zeichen). Hat sich der Branch bewegt, Abbruch. |
| `dry_run` | Prüft, testet und baut, veröffentlicht nichts. Das Paket hängt am Lauf. |
| `confirm` | Nur Beta-Bypass: exakt `BETA-BYPASS`. |

### Beta-Release (`beta-release.yml`)
`canary` → `beta`, Pre-Release.

### Stable-Release (`stable-release.yml`)
`beta` → `main`, reguläres Release. Voraussetzung: Auf genau dem Commit von `beta` liegt ein veröffentlichtes Beta-Release derselben Version.

### Beta-Bypass (`beta-bypass.yml`)
`canary` → `main`, reguläres Release. **`beta` wird übersprungen, der aktuelle Stand von `canary` geht direkt produktiv.** `beta` bleibt unverändert und wird nicht benötigt. Die Release-Notes weisen darauf hin. Nur für ausdrücklich beschlossene Sonderfälle.

### Ablauf (alle drei)
1. **Prüfen** (`release-pipeline.yml`, `scripts/release_flow.py plan`): Branches, Version, Changelog, Tags, Releases, Fast-forward, und dass der CI-Lauf genau dieses Commits erfolgreich war (SQLite, MariaDB, MySQL, Docker-Installation). Läuft die CI noch, wartet der Workflow bis zu 25 Minuten.
2. **Testen und bauen:** nochmals die Tests (SQLite), `composer audit`, Frontend-Build, signierte ZIP, Prüfsumme, Release-Notes.
3. **Veröffentlichen:** erneute Prüfung, unsichtbarer Entwurf mit Anhängen, Branch und Tag in einem atomaren Push, Entwurf veröffentlichen.

Alle drei teilen die Concurrency-Gruppe `release`: es läuft immer nur einer, ein laufender wird nie abgebrochen. Wird während eines Laufs mehr als ein weiterer gestartet, behält GitHub nur den neuesten in der Warteschlange.

## Release-Notes

Aus dem Changelog-Abschnitt der Version, dazu die Commits seit dem letzten Release (Beta: seit der letzten Beta oder Stable, Stable: seit der letzten Stable) und eine Tabelle mit Version, Typ, Quell- und Zielbranch, Commit und Tag. Commits werden nach ihrem Präfix gruppiert: `feat:` Neue Features, `fix:` Bugfixes, `perf:`/`refactor:`/`style:` Verbesserungen, `!` oder `BREAKING CHANGE` Breaking Changes, alles andere «Weitere Änderungen».

## Berechtigungen und Anmeldung

| Job | `GITHUB_TOKEN` |
|---|---|
| Prüfen | `contents: read`, `actions: read` |
| Testen und bauen | `contents: read` |
| Veröffentlichen | `contents: write`, `actions: read` |

| Secret | Nötig | Zweck |
|---|---|---|
| `UPDATE_PRIVATE_KEY` | ja | signiert die ZIP, siehe [updates.md](updates.md). Ohne ihn bricht jedes echte Release ab. |
| `RELEASE_TOKEN` | nur bei Bedarf | für den Push von Branch und Tag, falls `GITHUB_TOKEN` abgewiesen wird |

`RELEASE_TOKEN` braucht man, wenn eine Regel den Workflow-Bot nicht auf `beta`/`main` lässt oder GitHub den Push ablehnt, weil er Workflow-Dateien ändert («refusing to allow … without `workflows` permission»). Dann: Fine-grained Token nur für dieses Repository mit «Contents: write» und «Workflows: write». Beachten: Pushes mit diesem Token starten die CI auf `main`; veröffentlicht wird dadurch nichts.

`GITHUB_TOKEN`-Pushes und -Releases starten keine weiteren Workflows. Das ist hier gewollt.

## Empfohlene GitHub-Einstellungen

- **Settings > Rules > Rulesets** für `main` und `beta`: «Restrict deletions» und «Block force pushes». Kein «Require a pull request»: die Übernahme ist ein Fast-forward-Push, ein PR-Merge würde den Commit verändern.
- Ruleset für Tags `v*`: «Restrict updates» und «Restrict deletions».
- **Settings > Environments > production:** «Required reviewers». Stable und Bypass warten dann auf deine Freigabe, auch wenn jemand anderes sie startet. Die Umgebungen `beta` und `production` entstehen beim ersten Lauf von selbst.

## Claude

Die Regeln stehen in [`CLAUDE.md`](../CLAUDE.md). Gestartet wird per API:

```sh
gh api -X POST repos/lfausch/vylaris-about-me/actions/workflows/beta-release.yml/dispatches \
  -f ref=main -f "inputs[commit]=$(git rev-parse origin/canary)"
gh api "repos/lfausch/vylaris-about-me/actions/workflows/beta-release.yml/runs?per_page=1" --jq '.workflow_runs[0]|[.status,.conclusion,.html_url]'
```

Stable nur auf ausdrücklichen Auftrag, Bypass nur auf ausdrücklichen Auftrag nach einem Hinweis auf die Folgen.

## Fehlerbehandlung

| Meldung | Lösung |
|---|---|
| «schon als Stable veröffentlicht» / «nicht neuer» | `VERSION` und `CHANGELOG.md` auf `canary` erhöhen |
| «kein veröffentlichtes Beta-Release» | zuerst Beta-Release für diesen Stand |
| «Fast-forward nicht möglich» / «main enthält Commits» | Zielbranch nach `canary` mergen und pushen |
| «CI … nicht erfolgreich» / «keinen erfolgreichen CI-Lauf» | Fehler beheben, CI abwarten, erneut starten |
| «Secret UPDATE_PRIVATE_KEY fehlt» | Secret anlegen |
| Push abgelehnt | Ruleset prüfen oder `RELEASE_TOKEN` setzen |
| «Branch und Tag sind gesetzt, das Release fehlt noch» | denselben Workflow erneut starten; er verwendet den vorhandenen Tag |

Scheitert etwas vor dem Push, bleibt nichts zurück: Der Entwurf wird gelöscht, Branches und Tags sind unverändert.

## Die Logik testen

```sh
python3 -m unittest discover -s tests/release
```

Läuft gegen ein temporäres Git-Repository und eine nachgebaute GitHub-API, auch in der CI.
