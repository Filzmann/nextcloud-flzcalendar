# Store-Paket-, Lizenz- und Kategorie-A/B-Evidence (CAL-STORE-03/05/06)

Stand: 29. November 2026. Branch `codex/cal-store-02-06` (Arbeitsbaum, uncommittet).
Definierter Build-Commit: `ac5e3cb1a29f0a87876c5fa7e66cea1ba54de552` (Merge
`cal-store-01-02`, identisch mit `main` zum Evidence-Zeitpunkt). Referenzmuster:
`flzroom/docs/rc-gate-evidence.md` (ROOM-STORE-07).

## CAL-STORE-03: Paketaufbau — Store-Kandidatenarchiv

Build über das Parent-Skript `scripts/build-app-store-candidate.sh` (im Parent
gefixte Fassung, die `AGENTS.md`/`ROADMAP.md` aus dem Paket ausschließt und deren
Abwesenheit als eigene Maschinenprüfung testet).

Da der Arbeitsbaum von `flzcalendar` fremde uncommittete Änderungen trägt
(`AGENTS.md`, `CHANGELOG.md`, `README.md`, `docs/architecture.md` — nicht Teil
dieses Auftrags), wurde der Build aus einem sauberen temporären Clone des
definierten Commits ausgeführt (Parent-Skript verlangt sauberen Baum); das
Archiv entspricht exakt dem Commit-Stand `ac5e3cb`.

- **Command:** `bash scripts/build-app-store-candidate.sh --app flzcalendar
  --label cal-store-03-a --commit ac5e3cb…` und zweiter Lauf `--label
  cal-store-03-b` — beide Exit 0, alle 10 Maschinenprüfungen OK (eine
  Archivwurzel mit `appinfo/info.xml`, keine Entwicklungsdateien/Tests/
  Root-Steuerung, LICENSE AGPL, l10n en.json/en.js, info.xml-Pflichtfelder
  vollständig, Lizenz `agpl`, keine Symlinks, kein LocalBase-Laufzeitbezug im
  Produktivcode, PHP-Lint aller Produktivdateien).
- **Reproduzierbarkeit:** beide Läufe liefern bytegleiche Archive (`cmp` OK).
- **Artefakt:** `dist/flzcalendar-store-cal-store-03-a.tar.gz` (im Parent-Workspace,
  `dist/` ist git-geignored) + `dist/flzcalendar-store-cal-store-03-a.evidence.json`
  (+ `.sha256`); Label `cal-store-03-b` als Reproduzierbarkeitsnachweis.
- **SHA-256:** `af44651b146b18d11a73e31e09cbbdba137ff89404b8bd1556c94ee843cdd6c7`
- **Dateien im Archiv:** 183 Einträge, eine Wurzel `flzcalendar/`
  (`appinfo`, `lib`, `templates`, `js` inkl. `js/shared/`, `css`, `img`, `l10n`,
  `resources`, `vendor/flz-shared/`, `LICENSE`, `README.md`, `CHANGELOG.md`,
  `docs/`, `.gitignore`).
- **Größe:** 222.387 Bytes (tar.gz, ca. 220K); unkomprimiert 1.034.240 Bytes.
- **SOURCE_DATE_EPOCH:** 1795971645 (Commit-Zeit) über
  `scripts/create-reproducible-tar-gz.sh`.
- **Ausschlüsse (verifiziert per `tar -tzf` + Maschinenprüfung):** keine
  `tests/`, `.git`, `.github`, `node_modules`, `dist`, `build`, `.agents`,
  `.vibe`, `.codex`, `AGENTS.md`, `ROADMAP.md`, keine `*.log`, keine Symlinks.
- **Secret-Scan des entpackten Archivs:** `grep -rIl "PRIVATE KEY\|BEGIN
  CERTIFICATE REQUEST"` → 0 Treffer. Keine Zertifikate, CSR oder privaten
  Schlüssel im Paket; Signierung siehe
  [Store-Delivery Evidence – Filzmann Kalender (CAL-STORE-08)](store-delivery-evidence.md).

## CAL-STORE-05: Lizenz-/Urheberrechtsinventar

- **App-Lizenz:** `LICENSE` = GNU AFFERO GENERAL PUBLIC LICENSE v3 (AGPL-3.0-or-later,
  App-Store-kompatibel); `appinfo/info.xml` `<licence>agpl</licence>` (Build-Check OK).
- **Gebündelte Kategorie-A-Komponente `flz_shared`** (app-lokal gebündelt seit
  Commit `53f859b`, Merge `61d0339`):
  - PHP: `vendor/flz-shared/` mit `LICENSE` (AGPL, GNU AFFERO GENERAL PUBLIC
    LICENSE), `flz-shared.lock.json` (Paket `filzmann/shared-runtime` v0.2.0,
    sha256 `ff892d12…a187d`), app-lokalem Composer-Autoloader
    `vendor/flz-shared/php/vendor/autoload.php`.
  - Browser: `js/shared/` mit `LICENSE` (AGPL), `flz-shared.lock.json`
    (Paket `@filzmann/shared-browser` v0.1.0, sha256 `1c40294…4d7`),
    Browser-Global `window.OCA.FlzCalendar.Shared`.
- **Composer-Vendor-Pakete:** ausschließlich die Composer-Plattform selbst
  (`vendor/flz-shared/php/vendor/composer/`, MIT-Lizenz in
  `vendor/flz-shared/php/vendor/composer/LICENSE`). Keine weiteren
  Drittanbieter-Composer-Pakete; `composer.json` des Bundles deklariert nur
  `php >= 8.3` und die namespace-isolierte PSR-4-Wurzel
  `OCA\FlzCalendar\Vendor\Filzmann\Shared\` (autoloader-suffix
  `FlzCalendarFlzSharededa3ca9979647a1c`).
- **LocalBase-Runtime-Abhängigkeit:** keine. `grep -rIl LocalBase lib js appinfo
  resources templates` → keine produktiven Treffer; Build-Maschinenprüfung
  „kein LocalBase-Laufzeitbezug im Produktivcode" OK.
- **Urheberrecht:** gesamter App-Code und gebündeltes `flz_shared` liegen im
  eigenen Repository unter AGPL; keine fremden Codeanteile ohne Lizenzhinweis
  im Paket (alle `LICENSE`-Dateien siehe oben).

## CAL-STORE-06: Kategorie-A/B-Konformität nach ADR 0001

- **Kategorie A (gebündelt, app-lokal):** `flz_shared` ist als gebaute,
  versionierte und sha256-gepinnte Produktionsabhängigkeit im Archiv enthalten
  (siehe CAL-STORE-05). Genau ein reproduzierbar erzeugter, app-lokaler,
  namespace-isolierter Composer-Autoloader
  (`vendor/flz-shared/php/vendor/autoload.php`, Suffix
  `FlzCalendarFlzSharededa3ca9979647a1c`); Browser-Bundle unter
  `window.OCA.FlzCalendar.Shared` — kein `window.LocalBase`, kein Zugriff auf
  Nachbar-Repositories zur Laufzeit.
- **Kategorie B (externe Laufzeit-Apps):** `flzcalendar` konsumiert
  `flz_organization`, `flz_permission_matrix` und `flz_data_protection`
  ausschließlich über deren öffentliche, aktivierungs- und versionsgeprüfte
  V1-Verträge (fail-closed bei Fehlen); diese Apps sind **nicht** im Archiv
  enthalten und keine stillschweigende Voraussetzung des Pakets — das
  Store-Paket ist allein lauffähig (vgl. `docs/store-readiness.md`
  Standalone-Status, Commit `53f859b`).
- **Keine externe App-Abhängigkeit im Sinne des Store-Vertrags:** ADR 0001
  Store- und Releasevertrag Punkte 1–3 erfüllt: eine App-Wurzel, Kategorie-A
  im Archiv, keine zweite App-Wurzel, kein LocalBase, keine privaten
  Workspace-Pfade im Produktivcode (Build-Gate + Grep-Nachweis OK).

## Lokale Checks zum Evidence-Zeitpunkt

- `php tests/run.php` Exit 0 („Filzmann Kalender PHP tests passed“)
- `node tests/run-js.mjs` Exit 0 (alle JS-Smokes OK)
- Parent: `env -u CI -u GITHUB_ACTIONS bash scripts/check-fast` Exit 0
  („Schnelle Workspace-Prüfung: OK")
