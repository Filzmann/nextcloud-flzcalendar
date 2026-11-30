# Release-Candidate-Gate Evidence – Filzmann Kalender (CAL-STORE-08)

Stand: 29. November 2026 | definierter Commit
`47b9c62d28765264dfe2f9abd07c6d8480eb87a3` (Merge PR #17, identisch mit
`origin/main` zum Gate-Zeitpunkt). Muster: `flzroom/docs/rc-gate-evidence.md`.

## RC-Gate-Daten (erhoben durch Coordinator am 29.11.2026)

### DDEV-Laufzeitumgebung

- **Nextcloud**: 35.0.3.2, `installed: true`, `maintenance: false`,
  `needsDbUpgrade: false` (Nachweis: `ddev exec php occ status` in `nextcloud-dev`).

### Aktivierte Apps (Relevanz für Store-Kandidat)

Ausgabe `occ app:list`, Section **Enabled**:

```
flzcalendar 0.15.0-rc.2
flzrooms 0.13.1-rc.1
orgsuite 0.4.0-rc.1
…
```

### Ressourcen over HTTPS (statischer Webserver)

| URL | HTTP-Status | Content-Type | Anmerkung |
| --- | --- | --- | --- |
| `https://nextcloud-dev.ddev.site/custom_apps/flzcalendar/css/style.css` | 200 | `text/css` | — |
| `https://nextcloud-dev.ddev.site/custom_apps/flzcalendar/js/main.js` | 200 | `text/javascript` | — |
| `https://nextcloud-dev.ddev.site/apps/flzcalendar/` | 401 | — | Unauthentifiziert — korrekt, App erfordert Login |

### App-Metadaten (`appinfo/info.xml`)

- **Version**: 0.15.0-rc.2
- **Nextcloud-Unterstützung**: `min-version="33"`, `max-version="35"` —
  Nextcloud 35.0.3.2 liegt im unterstützten Bereich.
- **PHP-Mindestversion**: 8.3
- **Signaturstatus**: Paket signiert (`appinfo/signature.json` enthalten), siehe
  [Store-Delivery Evidence – Filzmann Kalender (CAL-STORE-08)](store-delivery-evidence.md).

### Store-Kandidat-Archiv

Build über das Parent-Skript `scripts/build-app-store-candidate.sh`:

- **Command:** `bash scripts/build-app-store-candidate.sh --app flzcalendar`
  `--label cal-rc-gate-a --commit 47b9c62d28765264dfe2f9abd07c6d8480eb87a3` und
  zweiter Lauf `--label cal-rc-gate-b` — beide Exit 0, alle 10 Maschinenprüfungen OK.
- **Reproduzierbarkeit:** beide Läufe liefern byteidentische Archive (`cmp` OK).
- **SHA-256:** `c8f373b962c7b4b145ca6b5d6aa195ab569b64c4bca05d7c969f71fba6c29d5c`
- **Artefakte:** `dist/flzcalendar-store-cal-rc-gate-a.tar.gz` +
  `dist/flzcalendar-store-cal-rc-gate-a.evidence.json` (+ `.sha256`) sowie label
  `cal-rc-gate-b` als Reproduzierbarkeitsnachweis (git-geignored im Parent).
- **Build-Basis**: Commit `47b9c62d28765264dfe2f9abd07c6d8480eb87a3` (`info.xml`
  description in PR #17 geändert; älteres CAL-STORE-03-Paket mit SHA
  `af44651b…` aus Commit `ac5e3cb` wird dadurch-überschrieben).

### Zertifikatsantrag

- **PR**: `nextcloud/app-certificate-requests` **PR #1510** (analog flzrooms PR #1507)
- **Datei**: `flzcalendar/flzcalendar.csr`
- **Common Name (CN)**: `flzcalendar`
- **DCO-Status**: SUCCESS
- **Status**: MERGED 2026-11-30 (Zertifikat liegt im master-Branch)
- **Signierung/Upload**: siehe [Store-Delivery Evidence – Filzmann Kalender (CAL-STORE-08)](store-delivery-evidence.md).

## Lokale Nachweise zum Gate-Zeitpunkt

- `php tests/run.php` Exit 0: **Filzmann Kalender PHP tests passed**
- `node tests/run-js.mjs` Exit 0: alle JavaScript-Smokes OK
- `git log --oneline -1`: Commit `47b9c62` (Merge PR #17, cal-store-07-description)
- **Keine fremden uncommitted Changes** im Worktree (Voraussetzung erfüllt).

## Abweichungen und Hinweise

- Die hier aufgelisteten Paket- und Installationsnachweise überschreiben das
  ältere CAL-STORE-03-Paket (SHA `af44651b146b18d11a73e31e09cbbdba137ff89404b8bd1556c94ee843cdd6c7`),
  das aus Commit `ac5e3cb` gebaut wurde. Der neue Build aus Commit `47b9c62`
  enthält die aktuelle `info.xml`-Description (PR #17).
- Die Signierung mit dem Nextcloud-Zertifikat und der Upload in den Store bleiben
  explizit **ausstehende, manuelle Freigabeschritte** außerhalb dieses
  Evidence-Dokuments.
