# Roadmap – Filzmann Kalender

Diese Datei enthält ausschließlich offene Arbeit, zurückgestellte Vorhaben
und Freigabegates. Der aktuelle Funktionsumfang steht in `README.md`,
erledigte Änderungen in `CHANGELOG.md` und geltende Architektur in
`docs/architecture.md`.

## Store-Vorbereitung (CAL-STORE)

### CAL-STORE-01 – Store-Vorgaben und Verfügbarkeit erhoben

- Erhoben 29.11.2026: offizielle Nextcloud-Store-Vorgaben erneut verifiziert (kein
  Delta seit 27.11.2026, Verweis auf flzroom-Erhebung); App-ID `flzcalendar` im
  Zertifikats-Registry und auf apps.nextcloud.com frei. Details in
  `docs/store-readiness.md`.

### CAL-STORE-02 – Umbenennungsmatrix / Zielidentität

- **Entschieden 29.11.2026 (Simon): kein Rebrand.** App-ID bleibt `flzcalendar`,
  sichtbarer Name bleibt „Filzmann Kalender" (DE); alle technischen Identifier
  bleiben. ADR-0001-Regel „Rebrand vor Store-Publikation" ist damit bereits erfüllt
  (siehe `docs/store-readiness.md`).

### CAL-STORE-03 – Paketaufbau für Store-Archiv vorbereiten

- **Erhoben 29.11.2026** (`docs/store-package-evidence.md`): Store-Kandidatenarchiv
  via Parent `scripts/build-app-store-candidate.sh` aus Commit `ac5e3cb`, alle 10
  Maschinenprüfungen OK, reproduzierbar (2 bytegleiche Läufe), SHA-256
  `af44651b146b18d11a73e31e09cbbdba137ff89404b8bd1556c94ee843cdd6c7`, 183 Dateien,
  222.387 Bytes; Artefakte in `dist/flzcalendar-store-cal-store-03-{a,b}.tar.gz`.

### CAL-STORE-04 – Rebrand-Umsetzung nach Entscheidung CAL-STORE-02

- **Gegenstandslos 29.11.2026:** Entscheidung CAL-STORE-02 = kein Rebrand; App-ID
  und sichtbarer Name „Filzmann Kalender" bleiben, keine gemischte Identität.

### CAL-STORE-05 – Lizenz-/Urheberrechtsinventar prüfen

- **Erhoben 29.11.2026** (`docs/store-package-evidence.md`): LICENSE = AGPL v3,
  `info.xml` `<licence>agpl</licence>`; gebündeltes `flz_shared` (PHP
  `filzmann/shared-runtime` 0.2.0 + Browser `@filzmann/shared-browser` 0.1.0,
  je AGPL, sha256-gepinnt) mit Lizenzdateien; einziger Composer-Vendor-Inhalt ist
  die Composer-Plattform (MIT); kein LocalBase-Runtime-Bezug, kein Secret im Paket.

### CAL-STORE-06 – Kategorie-A/B-Abhängigkeiten store-konform bündeln/dokumentieren

- **Erhoben 29.11.2026** (`docs/store-package-evidence.md`): Kategorie-A
  (`flz_shared`) app-lokal gebündelt mit reproduzierbarem, namespace-isoliertem
  Composer-Autoloader (`OCA\FlzCalendar\Vendor\Filzmann\Shared`) und Browser-Global
  `window.OCA.FlzCalendar.Shared`; Kategorie-B-Apps (`flz_organization` etc.)
  nur über öffentliche V1-Verträge, nicht im Paket; store-konform nach ADR 0001.

### CAL-STORE-07 – Review-Prozess/App-Store-Account vorbereiten

- Beschreibungstext finalisiert (DE/EN) — Decision Simon (29.11.2026): Name bleibt "Filzmann Kalender". Rest von 07 (Review-Prozess/Account-Vorbereitung) bleibt offen.

### CAL-STORE-08 – Code-Signing und Veröffentlichung (eigener Freigabeschritt)

- **RC-Gate Evidence.bin 29.11.2026:** Dokumentation in `docs/rc-gate-evidence.md`
  (DDEV NC 35.0.3.2, flzcalendar 0.15.0-rc.2, assets OK, builds byte-identisch,
  SHA-256 `c8f373b962c7b4b145ca6b5d6aa195ab569b64c4bca05d7c969f71fba6c29d5c`).
- **Zertifikatsantrag:** `nextcloud/app-certificate-requests` **PR #1510** am
  30.11.2026 13:58Z gemerged (Datei `flzcalendar/flzcalendar.csr`, CN=flzcalendar,
  DCO SUCCESS; analog flzrooms PR #1507, ebenfalls gemerged). Signiertes Zertifikat
  liegt im Registry (upstream master `flzcalendar/flzcalendar.crt`) und lokal in
  `~/.nextcloud/certificates/flzcalendar.crt` (geprüft 07.12.2026).
- **Hinweis:** Signierung/Upload bleiben separate Freigabeschritte.
- **Aktualisiert 08.12.2026:** Kandidat `nc35-rc20261208-02` aus HEAD `fc91455` gebaut (Gate exit 0) und in DDEV signiert + sha512-verifiziert inkl. Negativtest — signiertes Archiv `dist/flzcalendar-store-nc35-rc20261208-02-signed.tar.gz` SHA-256 `01154979…d5e5` (227 Dateien; crt-SHA-256 `d2956892…fe02` gegen upstream verifiziert). Verbleibend: Store-Upload (eigener Freigabeschritt). Details: `docs/store-readiness.md`.

## Offene Abnahmen

- Staging-Pass 2026-12-08 (DDEV, NC 35.0.3.2): http-smoke, access-matrix, integration, admin-defaults, reconciliation-status alle OK. `access-http-smoke.sh` nicht bestanden wegen Seed-Drift (flz-demo-eb-no hängt in EB-Sammelgruppe des Compat-Seeds; erwartet false) — access-matrix-smoke (selbst-seedend) ist der maßgebliche Nachweis und grün. Verbleibend: Browser-Abnahme.
### FLZC-STAGING-ACCEPTANCE – bestehenden Kernumfang fachlich abnehmen

- Maschinell geprüft 2026-12-06 (DDEV-Lauf, NC 35.0.3.2, flzcalendar 0.15.5):
  Seite 200, CSS/JS-Assets mit korrektem Content-Type über HTTPS, HTTP-Smoke,
  Access-Smoke (allow/deny), Access-Matrix-Smoke, Reconciliation-Status-Smoke,
  Browser-Smoke — alles OK, dokumentiert in `docs/manual-acceptance.md`
  (Abschnitt „DDEV-Abnahmelauf 2026-12-06").
- Weiterhin offen (manuelle Browser-/Staging-Abnahme): fachliche Abnahme von
  Wochen-/Monatsplanung, Meeting-Lückensuche, persönlichen Standards,
  Rollen-/Bereichsfiltern, Urlaubsmarkierungen; sichtbare Abnahme globaler
  Rollen, Backend-Reihenfolge und Hierarchie; interner DAV-Abgleich,
  Zielkalendernamen, Bestandsumbenennung, Jobstatusanzeige; native
  Kalender-Adminausnahme mit neutralem Admin- und Nichtadmin-Konto inkl.
  direkter API-Aufrufe, Rollenverlust und Seiteneffekten.
- Ergebnisse ausschließlich in `docs/manual-acceptance.md` dokumentieren.

### FLZC-STAGING-FOLLOWUP – Abweichungen der laufenden Abnahme schließen

- Die lokal automatisiert abgesicherte Nacharbeit für Filter-Overlay,
  Fokus/Escape, Leitungs-/Stabsschalter und bereichsabhängige Filtersemantik
  auf Staging über die Fälle A5, B7 und C1 erneut prüfen.
- Stand 2026-12-08 (DDEV NC 35.0.3.2): Browser-Smoke `browser-ddev-smoke.mjs` OK (Seite 200,
  App-Root rendert); JS-Suite grün inkl. `calendar-workflow-smoke.mjs` — B7 (Leitungs-/Stabsblock)
  und C1 (Gruppenreihenfolge/Kürzel `BO-NO`, `EB-W`, Stv. PDL vor BO-Pflege/PFK, IT→Fahrzeugverwaltung,
  Sekretariat→Empfang) component-seitig abgesichert. A5 (Scrollen bei geöffnetem Filter auf kleinem
  Viewport) ist ein reiner Viewport-Fall und bleibt manuelle Browser-Abnahme (nicht automatisiert).
- Neutrale Testkonten für jeden konfigurierten Bereich und die relevanten
  Hierarchiepfade bereitstellen, damit Rollen-, Bereichs- und Deny-Fälle
  vollständig abgenommen werden können.

### FLZC-L10N-ACCEPTANCE – deutsche und englische Oberfläche prüfen

- Deutsche und englische Kalender-/Adminoberfläche mit langen
  Beschriftungen, Pluralen und veröffentlichten DAV-/Google-Ereignistexten
  anhand des Abnahmeformulars prüfen.
- Technische IDs, Statuscodes, Rechteentscheidungen und Secrets bleiben von
  Übersetzungen unabhängig.

### FLZC-MOBILE-ACCEPTANCE – reale Smartphone-Browserabnahme

- Kleine Viewports, beide Matrixausrichtungen, Filter, Menübedienung,
  eigene und berechtigte fremde Einträge, Zoom, Sticky-Kontext und
  Scrollverhalten in realen Browsern prüfen.
- Tastatur, sichtbaren Fokus und ausreichend große Touch-Ziele abnehmen.

## Zurückgestellte Erweiterungen

### Externe Kalenderprovider freigeben

- Scope ausdrücklich wieder öffnen und ausschließlich neutrale Testkonten
  verwenden.
- Kopano/manuelles CalDAV, Google und Apple hinsichtlich Export,
  Aktualisierung, Löschung, Trennung, Fehlerisolation, Fremdkalenderschutz,
  Secret-Schutz und Rückimportverbot prüfen.

### Betriebsstatus erweitern

Eine Jobhistorie, Benachrichtigung oder längere Aufbewahrung wird erst bei
konkretem Betriebsbedarf ergänzt. Vorher sind Aufbewahrungsdauer, Quittierung,
Retry und Löschweg festzulegen sowie Admin-Allow und Nichtadmin-/Anonym-Deny
zu testen.

### Weitere Auswertungszeiträume

Zusätzliche Zeiträume werden erst nach konkretem Fachbedarf festgelegt. Neue
Abfragen müssen begrenzt sein, Datums- und Zeitzonengrenzen validieren,
Leserechte erhalten und realistische Lastgrenzen nachweisen.

## Vor einem Rückimport zu entscheiden

- Zuständigkeit, Konfliktauflösung, Löschmarker und Einwilligung.
- Vollständiges Zustandsmodell, Idempotenz, Replay/Retry und Nebenläufigkeit.
- Rechteänderungen, manipulierte oder fremde Providerobjekte, veraltete ETags,
  Teilfehler, Wiederanlauf und datensparsame Diagnose.

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/flzcalendar.md, review-2026-12-06.md)

### MKT-CAL-01 – CalDAV/ICS-Export als Portabilitäts-USP dokumentieren und kommunizieren

- Aufgabe: CalDAV/ICS-Export (export-only, SSRF-geschützt) in Handbuch/Vertriebsunterlagen (RR-01) dokumentieren und als Portabilitäts-USP kommunizieren (EU Data Act ab 2027).
- Begründung: `docs/market-analysis/produkte/flzcalendar.md` — einziger DAV/CalDAV-Export (export-only, kein Rückimport) im Planungs-Quartett und selten im NC-Store; `docs/market-analysis/roadmap-empfehlungen.md` §3 empfiehlt Export/Portabilität (Data Act/Art. 20) als Souveränitätsargument.
- Status: in `docs/manual/HANDBUCH.md` dokumentiert 2026-12-06 (Abschnitt Portabilität). Verbleibend: aktive Vermarktung des USP. Gate: Freigabe Simon.

### MKT-CAL-02 – Consumer für flzrooms-Capabilities ROOM_AVAILABILITY_READ/ROOM_BOOKING_WRITE bauen

- Aufgabe: Consumer für die flzrooms-Capabilities ROOM_AVAILABILITY_READ/ROOM_BOOKING_WRITE bauen (Direktbuchung von Räumen aus dem Kalender).
- Begründung: `docs/market-analysis/produkte/flzroom.md` und `docs/market-analysis/produkte/flzcalendar.md` — Capabilities existieren ohne Consumer; Direktbuchung ist ein ausgewiesener Mehrwert gegenüber M365 Shifts/Places.
- Status: umgesetzt 2026-12-06 (Sonderlauf flzroom+flzcalendar, freigegeben Simon) — `RoomBookingGateway` (Capability-Discovery via flz_organization V1, fail-closed) konsumiert den neuen Provider-Vertrag `RoomBookingRequestEvent` (flzrooms PublicApi V1); `POST /api/meetings` akzeptiert optional `roomId` und bucht den Raum vor dem Meeting (Verfügbarkeits-Vorprüfung verhindert verwaiste Buchungen). Tests: `tests/Contract/RoomBookingGatewayContractTest.php` (inkl. Drift-Check gegen die echte Provider-Datei), PHP-/JS-Suiten grün; DDEV-E2E: Event-Pfad belegt (Raumbuchung über Event angelegt), 409-Slot ohne Orphan verifiziert. Umgesetzt 2026-12-08 (Cross-App-Sonderlauf, freigegeben Simon): UI-Raumwahl im Meeting-Dialog (Select „Raum (optional)“, befüllt über `GET /api/meeting-rooms`, nur sichtbar wenn flzrooms die Capability `ROOM_AVAILABILITY_READ` anbietet; `roomId` wird mit `POST /api/meetings` gesendet) und ROOM_AVAILABILITY_READ-Consumer via neuem flzrooms-V1-Vertrag `RoomCatalogQueryEvent` (`RoomBookingGateway::listRooms`, fail-closed). Offen: freie Raumanzeige je Slot (Availability pro Zeitfenster) bleibt API-seitig.

### MKT-CAL-03 – Vermarktung als Production-App (DSGVO/On-Prem vs. M365 Shifts/Places)

- Aufgabe: Vermarktung als Production-App (Store seit 30.11.2026); Positionierung DSGVO/On-Prem vs. M365 Shifts/Places (Preiserhöhung 1.7.2026).
- Begründung: `docs/market-analysis/produkte/flzcalendar.md` — M365-Preiserhöhung Juli 2026 inkl. Frontline-Tarife ist das Marktfenster gegen den inkludierten Gratis-Konkurrenten Shifts; `docs/market-analysis/roadmap-empfehlungen.md` P0.
- Status: entschieden 2026-12-08 (Simon): **On-Prem/DSGVO positionieren** — Vermarktung als DSGVO-konforme, selbstgehostete Alternative zu M365 Shifts/Places (Marktfenster: M365-Preiserhöhung Juli 2026 inkl. Frontline-Tarife); Positionierung in HANDBUCH-Einleitung verankert. Verbleibend: aktive Vermarktung (Store-Release 0.15.6 ist live, siehe CAL-STORE-08 und CHANGELOG). Gate: Freigabe Simon.

### MKT-CAL-04 – Raumbuchung aus dem Kalender: Ort-Feld + Direktbuchung regulärer Termine (Candidate)

- Aufgabe: Reguläre Kalendereinträge um ein optionales Ort-/Raum-Feld erweitern und bei Buchung direkt über den flzrooms-V1-Eventvertrag (`RoomBookingRequestEvent`) buchen; Verfügbarkeitsanzeige pro Slot über neuen flzrooms-V1-Vertrag (`ROOM_AVAILABILITY_READ` ausbauen).
- Begründung: Konzeptklärung 2026-12-26 (flzcalendar × flzrooms, Parent-Ebene) — Kernpfad (Meeting + optionaler `roomId`) ist bereits umgesetzt (MKT-CAL-02); Erweiterung auf reguläre Termine fehlt. Entscheidungsgrundlage: ADR-Entwurf der Konzeptklärung.
- Status: **Candidate — entschieden 2026-12-26 (Simon), nicht freigegeben zur Umsetzung (PLAN ≠ AUFTRAG).** Decisions: Integrationsmodell Option A (flzrooms-V1-Events, fail-closed); Verfügbarkeit live gegen flzrooms (Konflikt-SSOT bleibt in flzrooms, kein Kalender-Cache); Sichtbarkeit streng (Katalog-Event filtert nach `room.read`, buchende Person/Titel im Kalender nur mit `booking.title.read`; Standalone-Default bleibt: alle App-Nutzer haben `room.read` + `booking.manage-own`); CalDAV-Ressourcen als separater späterer Baustein (Fremd-Client-Buchung). Gate: gesonderter Umsetzungsauftrag durch Simon.
