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
  Paketänderung — eigener späterer Freigabeschritt (CAL-STORE-08).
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

### Sichtbarer Name — Vorschlag

- Bisheriger sichtbarer Name in `info.xml`: **„Filzmann Kalender"** (deutsch).
- Vorschlag für den Store: **„Filzmann Calendar"** (EN) — oder Beibehalt des deutschen
  Namens. Begründung: Der Nextcloud App Store ist international; ein englischer
  Produktname ist dort die Konvention und vermeidet Umlaut-/Sonderzeichen-Probleme in
  Listings; die lokalisierten Oberflächen (l10n-Domain `flzcalendar`, DE-Quelltexte,
  EN-Kataloge) bleiben davon unberührt. Gegenargument Deutsch: Zielgruppe ist primär
  deutschsprachig (Pflegebüro), und ADR 0001 verlangt ohnehin einen abgeschlossenen
  Rebrand mit einheitlicher Produktidentität. **Entscheidung offen — Simon.**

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

## CAL-STORE-02: Umbenennungsmatrix — **VORSCHLAG, Entscheidung Simon**

| Objekt | heute | Ziel (Vorschlag) |
| --- | --- | --- |
| App-ID | `flzcalendar` | `flzcalendar` (**bleibt** — bereits public-tauglich, im Zertifikats-Registry und App Store frei) |
| Sichtbarer Name | Filzmann Kalender | **„Filzmann Calendar" (EN)** oder Beibehalt „Filzmann Kalender" — siehe Begründung oben; Entscheidung Simon |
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
Namespace, Routen und l10n-Domain bereits der Zielidentität entsprechen, reduziert
sich das Rebrand gemäß ADR 0001 Punkt 8 auf die **Entscheidung zum sichtbaren Namen**
und die Paketbereinigung (CAL-STORE-03 ff.).
