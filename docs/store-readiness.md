# Store-Readiness und Umbenennungsmatrix (CAL-STORE-01/02)

Stand: 29. November 2026. Erhoben als Grundlage für die Store-Vorbereitung von
**flzcalendar** (nächste Store-App nach flzroom); die zeitabhängigen Store-Vorgaben
werden vor jedem Release Candidate erneut gegen die offiziellen Quellen verifiziert.

## CAL-STORE-01: Offizielle Store-Anforderungen (Quellen erneut geprüft 29.11.2026)

Quellen (alle am 29.11.2026 per HTTP 200 erreichbar und inhaltlich geprüft):

- Publishing/Regeln: <https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/publishing.html>
- Releaseprozess: <https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/release_process.html>
- Code-Signing: <https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/code_signing.html>
- App-Store Developer Guide: <https://github.com/nextcloud/appstore/blob/master/docs/developer.rst>

**Delta seit der flzroom-Erhebung vom 27.11.2026: keine Änderung.** Die Kernvorgaben
sind identisch zur Erhebung in `flzroom/docs/store-readiness.md` (ROOM-STORE-01), die
daher als Referenz bestehen bleibt:

- App-ID: eindeutig, lowercase, alphanumerisch (Start mit Buchstabe); sichtbarer Name
  und Beschreibung in `info.xml` vollständig und korrekt.
- Lizenz muss App-Store-kompatibel sein (AGPL-3.0-or-later; `flzcalendar` nutzt `agpl`).
- Paket als tar.gz aus genau einer App-Wurzel; keine Entwicklungsdateien, Tests,
  Secrets oder privaten Schlüssel; `info.xml` valide und vollständig.
- Code-Signing über Nextcloud-Zertifikat (`occ appstore:register`/`sign`), privater
  Schlüssel geheim, `appinfo/signature.json`, erneute Signierung nach jeder
  Paketänderung — siehe [Store-Delivery Evidence – Filzmann Kalender (CAL-STORE-08)](store-delivery-evidence.md).
- Unterstützte Nextcloud-Versionen in `info.xml` (`min-version`/`max-version`);
  aktuell `33`–`35`.

## CAL-STORE-01: Verfügbarkeits- und Konfliktprüfung (29.11.2026)

- **Zertifikats-Registry** `nextcloud/app-certificate-requests`
  (`gh api repos/nextcloud/app-certificate-requests/git/trees/master?recursive=1`,
  3459 Einträge): kein Eintrag mit `flzcalendar`, `flz` oder `filzmann` — **ID frei**.
- **App Store** `https://apps.nextcloud.com/apps/flzcalendar` (Abruf mit
  Browser-User-Agent, Seite nicht bot-blockiert): **HTTP 404 „Not Found"** — keine
  Belegung unter dieser ID.
- App-ID `flzcalendar` erfüllt die Store-Regel (lowercase alphanumerisch, Start mit
  Buchstabe) und ist **public-tauglich**.

### Sichtbarer Name — ENTSCHIEDEN (Simon, 29.11.2026)

- Bisheriger sichtbarer Name in `info.xml`: **„Filzmann Kalender"** (deutsch).
- **Entscheidung Simon, 29.11.2026: kein Rebrand.** App-ID bleibt `flzcalendar`,
  sichtbarer Name bleibt **„Filzmann Kalender"** (DE). Der deutsche Name ist
  bewusst: Zielgruppe ist primär deutschsprachig (Pflegebüro); ADR 0001 Punkt 8
  verlangt keinen Namenswechsel, solange App-ID, Name und technische Identifier
  bereits einer einheitlichen, gemischten-free Produktidentität entsprechen —
  das ist hier der Fall (siehe Matrix unten). CAL-STORE-04 ist damit
  **gegenstandslos**.

## Ist-Inventarisierung der Identität (grep-Nachweise, 29.11.2026)

| Objekt | heute | Nachweis |
| --- | --- | --- |
| App-ID | `flzcalendar` | `appinfo/info.xml` `<id>flzcalendar</id>` |
| Sichtbarer Name | `Filzmann Kalender` | `appinfo/info.xml` `<name>`; `templates/admin.php` `Filzmann Kalender` |
| PHP-Namespace | `OCA\FlzCalendar\...` | `grep '^namespace ' lib` (AppInfo, Controller, Command, …) |
| JS-Global | `window.FlzCalendar` / `OCA.FlzCalendar` (+ `OCA.FlzCalendar.Shared`) | `js/`, `templates/` |
| l10n-Domain | `flzcalendar` | `l10n/en.*`, `l10n/en_GB.*`; `t('flzcalendar', …)` in js/lib |
| Routen | `/apps/flzcalendar/...` (`page#index`, `api#*`, `meeting#*`, `external_calendar#*`, `demo_admin#*`) | `appinfo/routes.php` |
| AppConfig-Keys | App-ID-Präfix `flzcalendar` (z. B. `'flzcalendar'`, `'flzcalendarshift'`) | `lib/` (AppConfig-Aufrufe) |
| occ-Kommando | `flzcalendar:demo:seed` | `lib/Command/SeedDemoCommand.php` `setName(...)` |
| CSS/DOM-Präfix | `flz-calendar-*` | `css/admin.css`, `css/style.css` |
| Repo-URLs | `github.com/Filzmann/nextcloud-flzcalendar`, `github.com/Filzmann/flz-full-suite` | `appinfo/info.xml` `<repository>`/`<bugs>`/`<website>` |
| DDEV-Mount | Host `…/flzcalendar` → Container `/var/www/html/html/custom_apps/flzcalendar` | `nextcloud-dev/.ddev/docker-compose.flzcalendar.yaml` |

**Standalone-Status:** LocalBase-frei bereits umgesetzt — Commit `53f859b`
„refactor(calendar): LocalBase-frei über flz_organization V1 + gebündeltes
flz_shared" (Merge `61d0339`); `grep -r LocalBase lib js appinfo resources templates`
liefert keine produktiven Treffer.

## CAL-STORE-02: Umbenennungsmatrix — **ENTSCHIEDEN (Simon, 29.11.2026): kein Rebrand**

| Objekt | heute | Ziel (entschieden) |
| --- | --- | --- |
| App-ID | `flzcalendar` | `flzcalendar` (**bleibt** — bereits public-tauglich, im Zertifikats-Registry und App Store frei) |
| Sichtbarer Name | Filzmann Kalender | **„Filzmann Kalender" (bleibt — entschieden Simon 29.11.2026, kein Rebrand)** |
| PHP-Namespace | `OCA\FlzCalendar` | `OCA\FlzCalendar` (bleibt) |
| JS-Global | `OCA.FlzCalendar` / `window.FlzCalendar` | `OCA.FlzCalendar` (bleibt) |
| CSS/DOM-Präfix | `flz-calendar-*` | `flz-calendar-*` (bleibt; interne technische IDs, keine Produktidentität — analog ROOM-STORE-04-Ausnahme `flz-room-*`) |
| Routen | `/apps/flzcalendar/...` | `/apps/flzcalendar/...` (bleiben) |
| l10n-Domain | `flzcalendar` | `flzcalendar` (bleibt) |
| AppConfig-/Config-Keys | `flzcalendar`-Präfix | bleibt |
| occ-Kommandos | `flzcalendar:*` | bleibt |
| Repositorium/Archiv | `nextcloud-flzcalendar` | `nextcloud-flzcalendar` (bleibt; eine Repo-Umbenennung wäre eigener Schritt wie bei flzroom) |
| DDEV-Mount | `custom_apps/flzcalendar` | bleibt |

Erhaltungsbedarf: Entwicklungsphase ohne produktiven Bestand (AGENTS.md,
Entscheidung 05.09.2026) — Fresh Install/Reinstall ist kanonischer Weg. Da App-ID,
Namespace, Routen und l10n-Domain bereits der Zielidentität entsprechen und der
sichtbare Name bewusst beibehalten wird, entfällt ein Rebrand vollständig
(**CAL-STORE-04 gegenstandslos**); verbleibende Store-Arbeit ist die
Paketbereinigung und Evidence (CAL-STORE-03/05/06, siehe
`docs/store-package-evidence.md`).

## CAL-STORE-07: Beschreibungstext finalisiert (DE/EN)

Stand: 29. November 2026.

- **Entscheidung Simon (29.11.2026, bindend):** sichtbarer Name bleibt **"Filzmann Kalender"** (App-ID bleibt `flzcalendar`), kein Rebrand.
- **Beschreibung in `appinfo/info.xml`:** Erweitert nach flzrooms-Muster mit `lang="de"` und `lang="en"`-Attributen.
  - DE: "Dienst- und Terminplanung mit Wochen-/Monatsmatrix, Dienste, Termine, Meeting-Lückensuche, Standard-Dienstzeiten, Urlaubsmarkierungen und optionalem CalDAV-Abgleich. Offene App von Filzmann Software – mehr unter https://simonbeyer.de/filzmann/"
  - EN: "Shift and appointment planning with weekly/monthly matrix, shifts, appointments, meeting gap search, standard shift times, absence markers and optional CalDAV sync. Open app by Filzmann Software – learn more at https://simonbeyer.de/filzmann/"
- **Inhalt:** Faktische, kompakte Store-Beschreibung mit Fokus auf Dienst- und Terminplanung;
  ein dezenter Cross-Product-Hinweis auf https://simonbeyer.de/filzmann/ gemäß Store-Strategie.
- **Screenshots für das Store-Listing (Stand 03.12.2026):** echte App-Ansichten mit
  ausschließlich synthetischen Demo-Daten liegen in `docs/manual/screenshots/`
  (Wochenplan, Monatsplan, Filter/Personenvergleich, Meetinglückensuche, Einstellungen,
  Admin-Bereich; Manifest in `docs/manual/screenshots.tsv`). Sie bebildern die oben
  finalisierte Beschreibung und werden beim Store-Listing manuell hochgeladen.
- **name und id:** unverändert (`<name>Filzmann Kalender</name>`, `<id>flzcalendar</id>`).
- **Testanpassung:** `tests/Ui/L10nCatalogContractTest.php` angepasst, um `description`-Tags mit
  `lang`-Attributen zu ignorieren (diese sind bereits lokalisiert und benötigen keine
  l10n-Katalogeinträge).

## Store-Kandidat rc-gate-2026-12-03 (03.12.2026)

`scripts/build-app-store-candidate.sh --app flzcalendar --label rc-gate-2026-12-03`
aus sauberem Commit 629b47b: alle Maschinenprüfungen OK (Archivwurzel
`flzcalendar/`, keine Entwicklungsdateien, AGPL-Lizenz, l10n-Kataloge, kein
LocalBase-Bezug, Handbuch-Vertrag vollständig mit den neuen Screenshots,
PHP-Lint, Handbuch-PDF im Paket). Artefakt + Evidence:
`dist/flzcalendar-store-rc-gate-2026-12-03.tar.gz(.evidence.json)`.
DDEV-HTTP-Smoke auf NC 35.0.3 grün (`tests/http-smoke.sh` exit 0).

## Stand 2026-12-08 (Signierung nc35-rc20261208-02)

- Store-Kandidat frisch gebaut aus HEAD `fc91455` (Arbeitsbaum clean; Gate exit 0, alle Maschinenprüfungen OK): `dist/flzcalendar-store-nc35-rc20261208-02.tar.gz`, SHA-256 `a8b1b32c2669417d3107b3ab38ecec318af474d70168cacbea2242ca8dead198`, Evidence `dist/flzcalendar-store-nc35-rc20261208-02.evidence.json`.
- Signierung in DDEV (NC 35.0.3.2) mit `occ integrity:sign-app` (key + `flzcalendar.crt` aus PR #1510, SHA-256 `d295689283da6982fb1ed2a0ae8129e8e311b8bdd5508e3e867987f46176fe02`, identisch mit upstream master; key↔cert-Pubkey-Match verifiziert): signiertes Archiv `dist/flzcalendar-store-nc35-rc20261208-02-signed.tar.gz`, SHA-256 `01154979ca783435c185fa0529d58896b58962ac2bbdc0d30016f1aa8f7bd5e5`, 227 Dateien, signiert 2026-12-08T13:59:08Z (reproduzierbar, SOURCE_DATE_EPOCH=1796676133 = Commit-Epoche), Evidence `dist/flzcalendar-store-nc35-rc20261208-02-signed.tar.gz.evidence.json`.
- Verifikation: alle 181 Hashes aus `appinfo/signature.json` sha512-match (mismatches=0); Negativtest (Tamper an `appinfo/info.xml`) erkannt (mismatches=1), nach Restore wieder 0. Log: `/home/filzmann/br-compat-gate/work/buildsign-20261208-02.log`.
- Verbleibend (eigener Freigabeschritt, Simon): Store-Upload, GitHub-Release. CAL-STORE-08 bleibt bis dahin offen.

## Stand 2026-12-08 (Store-Upload-Versuch nc35-rc20261208-02)

- Release-POST `POST /api/v1/apps/releases` für 0.15.5 mit Kandidat `-02`: **HTTP 200, kein 201** — die Version 0.15.5 ist bereits seit 2026-12-04 im Store; der Store überschreibt bestehende Versionen nicht.
- Store-Seite listet weiterhin 0.15.5 (geprüft 2026-12-08). Kandidat `-02` (SHA-256 `01154979…`) liegt signiert bereit.
- Offene Entscheidung (Simon): bestehende Version stehen lassen oder Versions-Bump (z. B. 0.15.6) + Rebuild + Re-Sign + neuer POST. CAL-STORE-08 bleibt bis zur Entscheidung offen.

## Stand 2026-12-08 (Store-Release 0.15.6 — LIVE nach Versions-Bump)

- Store-POST für 0.15.5 mit Kandidat `-02` war HTTP 200 (Version existierte seit 04.12., kein Overwrite) → Entscheidung Simon: Bump.
- Version 0.15.6 in info.xml + CHANGELOG (Commit `9a7c908`); Kandidat `dist/flzcalendar-store-nc35-rc20261208-03.tar.gz` aus `9a7c908` gebaut (Gate exit 0), in DDEV signiert: `dist/flzcalendar-store-nc35-rc20261208-03-signed.tar.gz`, SHA-256 `631cd3a6e831a2b7c8167bf9e81bfcedec5993cb0875059dfc844c598ee4f979`, sha512-Hashes verifiziert + Tamper-Negativtest bestanden, Release-Signatur gegen crt Verified OK.
- GitHub-Release v0.15.6 angelegt (Asset HTTP 200). Store-Release-POST: **HTTP 201** am 2026-12-08.
- Store-Seite `https://apps.nextcloud.com/apps/flzcalendar` listet **0.15.6** (geprüft 2026-12-08). CAL-STORE-08 damit erledigt.
