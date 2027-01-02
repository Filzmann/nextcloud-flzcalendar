# Changelog

## 0.15.10 (unreleased)

- Semantisch eindeutige Benennung der 24 Raster-Zeilen in der Berechtigungsmatrix: Der Detailtext trägt jetzt Scope + Objekt + Aktion (z. B. „Eigene Termine anlegen — explizite Gruppen-Berechtigung (app-lokal, ergänzt die Organigramm-Logik)“), statt für alle Zeilen identisch „Explizite Gruppen-Berechtigung …“ zu heißen. In der Matrix entfällt damit die doppelte Anzeige (die Aktions-Subline ist im Detail enthalten). Test: `CalendarPermissionGridProviderTest` erweitert (Eindeutigkeit aller 24 Detailtexte + Beispiele, red→grün) — `php tests/run.php` und `node tests/run-js.mjs` grün.

## 0.15.9 (unreleased)

- Explizites Berechtigungsraster für den Kalender (app-lokal, ergänzt die Organigramm-Logik per OR): 24 Capability-Keys `calendar.<entry|service>.<own|group|foreign>.<read|write|edit|delete>` (Termin/Dienst × eigene/Gruppen-/fremde × lesen/anlegen/bearbeiten/löschen), gespeichert als Gruppen-Listen in AppConfig (`CalendarPermissionSettings`). Default: BR-Gruppe (works_council_member) eigene Termine/Dienste voll, Gruppen-/fremde nur lesen. Der PermissionProvider projiziert alle 24 Regeln in die Matrix (auch ohne Organigramm), ein neuer `CalendarPermissionChangeHandler` (DetailedPermissionChangeHandler, registriert via `RegisterPermissionChangeHandlersEvent`) macht die Zeilen in der Matrix schreibbar. Runtime: `CalendarAccessService::scopeForTarget/gridAllows` + aktionsspezifische Prüfungen in `CalendarCapabilityService` (canCreate/canEdit/canDelete/canReadEntry), in `ApiController` verdrahtet (create→write, update→edit, delete→delete, Serien je Eintrag). Tests: `CalendarPermissionSettingsTest`, `CalendarPermissionChangeHandlerTest`, `CalendarPermissionGridProviderTest` (neu), Controller-Stubs ergänzt, Security-Smoke angepasst; l10n: 3 neue Schlüssel in 8 Katalogen. `php tests/run.php` und `node tests/run-js.mjs` grün.

## Unreleased

- Geplante Belastung an flz_kapazitaet gemeldet (DPA-Kapazitäts-Abzug, Entscheidung Simon 2026-12-22, additiv nach ADR 0005): Neuer read-only `PlannedLoadQueryListener` beantwortet den öffentlichen flz_kapazitaet-V1-Vertrag `PlannedLoadQueryEvent` mit einer `PlannedLoadInterval` (Quelle „flzcalendar“, Hundertstel Stunden) je Dienst/Termin im Abfragezeitraum; Registrierung per class_exists-Guard. Privacy-Katalog ergänzt (Empfänger unter `calendar_entry_management`). Test: `tests/Listener/PlannedLoadQueryListenerTest.php` inkl. Provider-fehlt-Fall; PHP-/JS-Suiten grün.
- DPA-Angebots-Logging um Kapazitäts-Korrelation ergänzt (additiv nach ADR 0005): Jeder Logeintrag in `flz_calendar_dpa_log` führt `capacity_check` (within/partial/outside/unknown) — geprüft gegen die deklarierten Arbeitskapazitäten der AS über den öffentlichen flz_kapazitaet-V1-Vertrag (CapacityQueryEvent, fail-closed: ohne Provider `unknown`) — sowie `capacity_hundredths` (deklarierte Absicherung aus dem additiv erweiterten dpa-d-marked-Payload). `DpaOfferLogger::logBlock` erhält das Blockierungsende, `MeetingService::block` übergibt beide Zeiten. Migration `Version000011Date20261222` (additive Spalten); Privacy-Katalog aktualisiert. Tests: `tests/Service/DpaDMarkServiceTest.php` (capacityFor), `tests/Service/MeetingServiceDpaLogTest.php` (within/outside + capacity_hundredths).
- DPA-Angebotsdokumentation (D-Markierung, additiv): Jede Terminblockierung (`MeetingService::block`) an eine D-markierte DPA-AS wird in der neuen Tabelle `flz_calendar_dpa_log` mitgeloggt (Meeting-Kennung, Ereignisart offer, Kanal calendar, Blockierungsbeginn, Bearbeiter-UID; kein Termintitel). Die D-Markierung wird fail-closed über den öffentlichen flz_dpa-V1-Vertrag `dpa-d-marked` gelesen (`DpaDMarkService` + `DpaOfferLogger`, DI-registriert; ohne kompatiblen Provider wird nichts geloggt). Migration `Version000010Date20261221`; Art.15-Projektion in `CalendarPersonalDataProvider`; Privacy-Katalog um `calendar_dpa_offer_log` ergänzt. Tests: `tests/Service/DpaDMarkServiceTest.php`, `tests/Service/MeetingServiceDpaLogTest.php`.

- Store-Release 0.15.6 live (2026-12-08): Bump nötig, weil der Store 0.15.5 (seit 04.12.) nicht überschreibt (POST war HTTP 200). Kandidat `nc35-rc20261208-03` aus `9a7c908` signiert (SHA-256 `631cd3a6…4979`), GitHub-Release v0.15.6 + Store-POST HTTP 201; Store-Seite listet 0.15.6. CAL-STORE-08 erledigt.

## 0.15.6 (2026-12-08)

- Store-Release 0.15.6: Versions-Bump, weil der Store bestehende Versionen nicht überschreibt (Kandidat nc35-rc20261208-02 wurde als 0.15.5 mit HTTP 200 abgelehnt). Inhalt: alle seit 0.15.5 unreleased Änderungen (siehe bisheriger Unreleased-Abschnitt). Kandidat nc35-rc20261208-03, signiert, Store-Upload HTTP 201.


- Store 2026-12-08: Kandidat `nc35-rc20261208-02` aus HEAD `fc91455` gebaut (Gate exit 0, SHA-256 `a8b1b32c…d198`) und in DDEV signiert + sha512-verifiziert inkl. Negativtest — `dist/flzcalendar-store-nc35-rc20261208-02-signed.tar.gz` (SHA-256 `01154979…d5e5`, 227 Dateien; Zertifikat PR #1510, crt-SHA-256 `d2956892…fe02` gegen upstream master verifiziert). Verbleibend: Store-Upload (Simon). Details in `docs/store-readiness.md`.
- UI-Raumwahl im Meeting-Dialog + Raumkatalog-Consumer (Cross-App-Sonderlauf 2026-12-08, MKT-CAL-02): `RoomBookingGateway::listRooms` konsumiert den neuen flzrooms-V1-Vertrag `PublicApi\V1\RoomCatalogQueryEvent` (Capability-Discovery via flz_organization V1 `ROOM_AVAILABILITY_READ`, fail-closed ohne Provider). Neuer Endpoint `GET /api/meeting-rooms` (nur mit View-Recht; liefert `available` + `rooms`). Meeting-Dialog enthält eine optionale Raumauswahl (versteckt ohne Provider/bei Fehler), `blockMeeting` sendet `roomId` mit. Tests: `RoomBookingGatewayContractTest` erweitert (Katalog-Drift-Check, listRooms, fail-closed, Endpoint 200/403), JS-Smoke (Select befüllt/versteckt, roomId im Request); PHP-/JS-Suiten grün; l10n-Schlüssel „Raum (optional)“ und „Kein Raum“ in 8 Dateien.

- Store: Zertifikats-PR nextcloud/app-certificate-requests#1510 am 30.11.2026 gemerged; `flzcalendar.crt` liegt im Registry (upstream master) und lokal in `~/.nextcloud/certificates/flzcalendar.crt` (geprüft 07.12.2026) — nächster Store-Release signierbar.
- Direktbuchung (Cross-App-Sonderlauf flzroom+flzcalendar, 2026-12-06): Neuer optionaler Consumer `RoomBookingGateway` — Capability-Discovery über flz_organization V1 (`ROOM_BOOKING_WRITE` von flzrooms), fail-closed ohne Provider; bucht über den neuen flzrooms-Vertrag `PublicApi\V1\RoomBookingRequestEvent`. `POST /api/meetings` akzeptiert optional `roomId` (additiv nach ADR 0005): Verfügbarkeits-Vorprüfung (`MeetingService::isAvailable`), dann Raumbuchung, dann Meeting; Antworten 201 mit `room`, 409 bei Slot- oder Raumkonflikt, 400 wenn der Dienst fehlt. Tests: `tests/Contract/RoomBookingGatewayContractTest.php` (inkl. Drift-Check gegen die echte Provider-Datei); PHP-/JS-Suiten grün; DDEV-E2E verifiziert (Event-Pfad legt Buchung an; belegter Slot erzeugt keine verwaiste Buchung). L10n: 3 neue Fehlerschlüssel.
- info.xml: Marketing-Positionierung (DSGVO/Self-Hosted/AGPL, Filzmann-Brand) in name/summary/description; website/bugs-URL ergaenzt; l10n-Kataloge synchronisiert.
- `CalendarPermissionProvider` konsolidiert Rollen- und Peer-Projektionen: eine Regel pro
  Berechtigung mit Bedingung `any(roleGroups)` (Kalender lesen, Besprechungslücken suchen)
  bzw. „Peer-Gruppe“ (`peer:configured`, `any(peerGroups)`) statt pro Rolle/pro
  Peer-Gruppe; Admin-Regeln bleiben unverändert. Die Berechtigungsmatrix zeigt dadurch
  34 statt 74 Zeilen; das fachliche Berechtigungsverhalten ist unverändert (TDD:
  Provider-Test red→green, Suiten grün).
- Der clientseitige l10n-Adapter (`window.FlzCalendar.l10n`) kommt jetzt aus dem zentralen Kategorie-A-Modul `l10n` des app-lokal gebündelten `flz_shared`-Browser-Bundles (`js/shared/l10n.js`, Bundle 0.2.0; exportiert `window.OCA.FlzCalendar.Shared.l10n` und das bewahrte App-Global `window.FlzCalendar.l10n`). Die app-lokale Kopie `js/modules/localization.js` entfällt; `templates/index.php` und `templates/admin.php` laden statt `modules/localization` das `shared/l10n`-Script an derselben Position. Sichtbares Verhalten der l10n-Funktionen bleibt unverändert.
- Migration auf das zentrale Modul `SuiteNavigation` aus `flz_shared` 0.5.0 (orgsuite-SuiteMenuCapability-Consumer-Regel Simon 2026-12-01): Vendor-Bundle `vendor/flz-shared` neu gebaut (Lock-Version 0.5.0, inkl. `SuiteNavigation\StandaloneNavigationListener` und `SuiteMenuReader` auf der korrekten Schnittstelle `OCP\INavigationManager` mit `TYPE_APPS === 'link'`). `lib/Listener/StandaloneNavigationListener.php` ist jetzt eine dünne Subklasse des Vendor-Listeners; app-lokal bleiben nur App-ID `flzcalendar`, Suite `flz` und der byte-identische Navigationseintrag (id `flzcalendar`, Order 80, Name „Kalender“, Route `flzcalendar.page.index`). Die Capability wird über den Vendor-`SuiteMenuReader` von der öffentlichen `OCP\Capabilities\ICapabilitiesManager`-API gelesen (kein `Server::get`/privater CapabilitiesManager mehr); DI erfolgt per Autowiring. Apps ohne eigenen `menu_apps`-Eintrag erhalten den Fallback gegen stilles Verschwinden (verbindlicher SuiteMenu-Vertrag 2026-12-01). Tests auf die Vendor-Klassen umgebogen (Verhaltensfälle inkl. `menu_apps.flz`-Fallback und `SuiteMenuReader`-Vertrag); `php tests/run.php` und `node tests/run-js.mjs` grün.

## 0.15.5 (2026-12-04)

- Standalone-Verhalten ohne `flz_organization` gedreht (beauftragt Simon, 04.12.2026): Alle eingeloggten Konten sehen alle Kalender (week/range liefern alle Konten) und verwalten ihre eigenen Einträge; fremde Einträge bleiben verweigert, native Admins verwalten alle. Die Einschränkung erfolgt über Nextcloud-App-Gruppen. Meeting-Lückensuche über mehrere Personen funktioniert damit ebenfalls standalone.
- Fix: `flzcalendar:demo:seed` brach auf Instanzen ohne `flz_organization` mit QueryNotFoundException, weil NCs DI-Container den Konstruktor-Parameter `?CalendarOrganization $override` serverseitig auflöste. Der Override ist jetzt Test-Seam `withOverride()`; Regression-Test prüft per Reflection, dass keine nicht auflösbaren Klassen-Parameter im DI-Konstruktor verbleiben. Store-Beschreibung de/en nennt die `flz_organization`-Voraussetzung für Filter und Meeting-Lückensuche.


## 0.15.4 (2026-12-04)

- Store-Auftritt überarbeitet (beauftragt Simon, 04.12.2026): neues Filzmann-App-Icon (`img/app.svg`, Markenfarbe #245b78 mit Kalender-Motiv), Markdown-Beschreibungen de/en in `appinfo/info.xml` mit Feature-Liste und dezentem Verweis auf https://simonbeyer.de/filzmann/ sowie sechs Store-Screenshots (`<screenshot>`-URLs auf simonbeyer.de, lokale Kopien in `img/screenshots/`).

## 0.15.3 (2026-12-03)

- Handbuch-Screenshots gegen echte App-Ansichten ausgetauscht: Wochenplan,
  Monatsplan, Filter/Personenvergleich, Meetinglückensuche (Suche und
  Ergebnis), Einstellungs-Tab und Admin-Bereich. Alle Bilder wurden in der
  lokalen DDEV-Umgebung mit dem synthetischen Demo-Pack aufgenommen
  (`docs/manual/screenshots/`, Manifest in `screenshots.tsv`); das
  Handbuch referenziert jeden Eintrag.

## 0.15.2 (2026-12-01)

- Onboarding für Store-Neuinstallationen ohne Organisationsdefinition: Der Kalender
  zeigt per Default die `admin`-Gruppe, und Admins erhalten ein Banner, um vorhandene
  Nextcloud-Gruppen dem Kalender zuzuordnen (GET/PUT `/api/admin/onboarding`,
  admin-gated, serverseitig gegen den GroupManager validiert).
- Standalone-Fallback: Ohne Organisationsdefinition sind die zugeordneten Gruppen
  sichtbar und deren Mitglieder leseberichtigt; ohne Zuordnung bleibt es bei `admin`.
- Rückwärtskompatibilität (ADR 0005): rein additiv — neue AppConfig
  `calendar_visible_groups` (Default `['admin']`), neue optionale Felder
  `organizationConfigured`/`isAdmin` in der Wochen-/Monatsantwort, neue Endpunkte;
  bestehende Antworten und Rechte bleiben unverändert.

## 0.15.1 (2026-12-01)

- Provider-Missing-Guards: Fehlende oder zu alte `flz_organization` fuehrt nicht
  mehr zu HTTP 500 ("Class not found"), sondern zu fail-closed Standalone-Verhalten.
- Wochen-/Monatsansicht degradiert ohne Ferienkalender-Provider auf leere
  `holidayCalendars` (HTTP 200 statt 400/500).

## 0.15.0 (2026-11-30)

- Stabile Version für den offiziellen Nextcloud App Store (Nachfolger von 0.15.0-rc.2).
- Store-Paket signiert (Zertifikat nextcloud/app-certificate-requests, appinfo/signature.json mit unpräfixierten Hash-Pfaden), reproduzierbarer Build.

## Unreleased

- SuiteMenuCapability-Fallback: Filzmann Kalender registriert seinen eigenen Nextcloud-Hauptnavigationseintrag, wenn OrgSuite aktiv ist, aber deren SuiteMenuCapability menu_enabled === false meldet. Dies ergänzt den bestehenden Vertrag (eigener Eintrag bei inaktiver OrgSuite) um den neuen consumer-seitigen Fall rückwärtskompatibel und defensiv (Capability fehlt → kein eigener Eintrag). Der
  frühere Eintrag trug das Datum `3.11.226 11:12` (Jahresangabe
  ungeklärt). Als erfolgreich markiert waren A1–A4, A6–A11, B1–B6,
  B8, D1–D3, D6 und D8–D10. Die Gesamtentscheidung war „nicht
  abgenommen“: A5, B7, C1 und J1–J5 mussten erneut geprüft werden;
  außerdem fehlten neutrale Testkonten für alle Bereiche. Für J1–J5
  waren die native Kalender-Adminausnahme und die Organigrammgrenze
  als offene Runtime-Abnahme benannt. Fallzahlen für nicht erfolgreiche
  oder nicht geprüfte Fälle waren nicht eingetragen. Dieser Vermerk
  ist keine Freigabe-Evidence.

- Installations-, Abwesenheits- und Demo-Dokumentation auf die heutigen
  `flz_organization`-V1-Verträge und app-lokal gebündeltes Provisioning
  ohne LocalBase-Laufzeitabhängigkeit berichtigt.

- L10N-Migration (ZM-06): sichtbare Texte über Nextcloud-l10n (deutsche Quelltexte, Kataloge `l10n/en.*` + `l10n/en_GB.*`), inkl. `tests/Ui/L10nCatalogContractTest.php` und `docs/l10n-inventory.md`.

- Der isolierte Browser-Consumer-Smoke verwendet absolute Quelldateipfade in
  der VM, damit die Coverage-Messung ausgeführte Kategorie-A-Dateien eindeutig
  zuordnet.
- Die gemeinsamen Browser-Primitives als reproduzierbares, app-lokal
  isoliertes Kategorie-A-Bundle eingebunden und die Laufzeitabhängigkeit von
  privaten LocalBase-Assets sowie `window.LocalBase` entfernt.
- Organisationsdefinition, Kalenderrechte, Peerfreigaben, Kalenderkontext,
  Feiertage, Demo-Projektion und PermissionProvider auf den öffentlichen,
  aktivierungs- und versionsgeprüften V1-Vertrag von `flz_organization`
  umgestellt; fehlende oder fehlerhafte Provider schließen
  organisationsbasierte Fachzugriffe.
- Kalenderrechte von Organisationsgruppen getrennt: Lesen, Eigenbearbeitung
  und Meetinglückensuche auf Organigrammrollen begrenzt, Fremdbearbeitung auf
  direkte Hierarchiekanten und konfigurierte Peer-Berechtigungen reduziert.
- Die ausdrücklich entschiedene native Kalender-Adminausnahme serverseitig
  umgesetzt und die frühere temporäre Freigabe-UI, API und schreibende
  Laufzeitverwendung entfernt; vorhandene Historie bleibt read-only in der
  subjectgebundenen Datenschutzprojektion.
- Technische OAuth-/CalDAV-/Kalenderdefault-Rechte und persönliche
  Konnektoren im PermissionProvider getrennt ausgewiesen.

- Den Personenfilter als überlagerndes, begrenzt scrollbar bleibendes Panel
  mit definiertem Öffnungsfokus, Escape-Schließen und Fokus-Rückgabe
  umgesetzt. Der Leitungs-/Stabsblock ist ohne Zusatzfilter schaltbar;
  Bereichsauswahlen schneiden nur bereichsgebundene Rollen und blenden
  globale Rollen nicht mehr aus.
- Nextcloud 35.0.1 durch Fresh Install, Upgrade 34→35 sowie Provider-,
  Berechtigungs-, Runtime-, UI-/API- und Asset-Smokes nachgewiesen und den
  unterstützten Bereich auf die lückenlosen Hauptversionen 33 bis 35
  erweitert. Der gekapselte private DAV-Adapter ist zusätzlich mit dem
  nativen Nextcloud-35-Backend für Erstellen, Lesen, Aktualisieren, Löschen,
  Reparaturabgleich, Opt-out und Fremdobjektschutz geprüft; Nextcloud 36
  bleibt ungeprüft.
- Die zeitlich begrenzte fachliche Adminfreigabe auf Mitglieder der
  Nextcloud-Gruppe `Datenschutzbeauftragte` begrenzt, die Steuerung aus dem
  technischen Adminbereich in den rollenabhängigen Hauptbereich verschoben
  und Allow-, Deny-, Manipulations-, UI-, Audit- und Providerprojektionen
  automatisiert abgesichert.
- Einen app-eigenen Processing-Metadata-Katalog für Kalenderplanung,
  persönliche Standards, externe Verbindungen, Kalenderableitungen und
  temporäre Adminfreigaben über den V1-Vertrag des Datenschutz-Centers
  veröffentlicht.
- Die interne Nextcloud-DAV-Grenze beim Umbenennen des app-eigenen Kalenders
  auf den erwarteten `Sabre\DAV\PropPatch`-Vertrag einschließlich explizitem
  Commit und sichtbarem Fehlerpfad korrigiert und durch einen fokussierten
  Adaptertest sowie reale DAV-Läufe abgesichert.
- Den Berechtigungsprovider-Listener an Nextclouds `IEventListener`-Vertrag
  gebunden, damit die eigenständige Berechtigungsmatrix ihn zuverlässig
  entdeckt.
- Nextcloud 33 und 34 durch Fresh Install, Upgrade mit synthetischen
  Bestandsdaten, reale Integrationsläufe, Provider, HTTP/API und Assets
  nachgewiesen und als unterstützten Bereich deklariert.
- Öffentliche Nextcloud-Kalenderverträge als unvollständigen Ersatz für den
  gekapselten DAV-Publisher dokumentiert; der private Adapter bleibt an einen
  eigenen Source- und Runtime-Kompatibilitätsnachweis gebunden.
- Dokumentations- und Steuerungsstruktur vereinheitlicht; die Roadmap auf
  verbleibende Abnahmen, Freigaben und Erweiterungen reduziert.
- FlzPlaner-Schichten als responsive read-only Sperrzeiten `Assistenz`/`AS`
  eingeblendet und überlappende manuelle sowie regelmäßige Dienste über den
  versionierten LocalBase-Konfliktvertrag verhindert.

## 0.15.0-rc.1

- Subjectgebundene persönliche Datenauskunft für eigene Dienste und Termine ergänzt; bei gemeinsamen Terminen werden weitere Beteiligte nur abstrakt erwähnt.
- Menschenlesbare Tabellenfelder, deutsche Kurzdatumswerte und ehrliche Aufbewahrungshinweise ohne erfundene Löschfrist bereitgestellt.
- Für Viewports bis 700 Pixel eine semantische, einklappbare Tagesliste aus denselben gefilterten Kalenderdaten wie die Desktopmatrix ergänzt.
- Person, Organisationskontext, Datum, Feiertag, Eintragstyp und Urlaubsstatus mobil ohne horizontal verschobene Desktopmatrix sichtbar gemacht.
- Mobile Eintragsaktionen an den unveränderten `canManage`-Vertrag gebunden und mit mindestens 44 Pixel großen Touch-Zielen versehen.
- Die mobile Tagesliste auf einen einzigen vertikalen App-Scroller umgestellt und einen Floating-Button für die Rückkehr zum Anfang ergänzt.
- Nachtdienste je Tageszelle mit gekapptem Teilzeitraum und Fortsetzungskennzeichnung dargestellt.
- Leere Dialogfehlermeldungen ausgeblendet, statt eine bedeutungslose Fehlerfläche anzuzeigen.
- Mitarbeiter*innen-Auswahl im Eintragsdialog durch eine feste Anzeige ersetzt und nachträgliche API-Umzuordnungen serverseitig gesperrt.
- Kalendergruppen in der Übersicht auf die zentralen Betriebskürzel wie `BO-NO`, `EB-W`, `PFK`, `BO-Pflege` und `IT` umgestellt.

## 0.14.0-rc.2

- Kalenderzeiten beim Schreiben und Lesen explizit als UTC behandelt, damit reale Datenbankzugriffe die lokale Uhrzeit von Terminserien über Sommerzeitgrenzen hinweg stabil halten.
- Bereits gespeicherte Serienvorkommen anhand ihrer Serienzeitzone einmalig und DST-sicher nach UTC korrigiert; ungültige Bestandszeilen werden sichtbar gemeldet und isoliert übersprungen.
- Reale DDEV-Smokes für Terminserien, Urlaubsregeln und DAV-Dienstsynchronisierung in einem app-lokalen Integrationslauf gebündelt.

## 0.14.0-rc.1

- Präzisierte Urlaubslogik umgesetzt: geplanter und genehmigter Urlaub blockieren Dienste und Standardmaterialisierung, während Sperrtermine möglich und bearbeitbar bleiben.
- Urlaubsmarker auf kompakte, schreibgeschützte `U?`-/`U`-Hinweise reduziert und ihre Wirkung gegen die reale Filzmann-Urlaubsplanung-Integration geprüft.
- Fokus-, Kontrast-, Sticky-, Scrollpositions-, Feiertags- und Eintragshöhen-Verträge für die Kalenderoberfläche nachgeschärft; den redundanten Typwähler entfernt.
- Gemeinsamen Leitungs-/Stabsfilter von IT, Sekretariat sowie Finanzen/Lohn getrennt.
- Direkten serverseitigen Mehrfachrollen-Deny und den administrativen Speicherweg mit selbstbereinigenden DDEV-Smokes abgesichert.

## 0.12.0-rc.11

- Kopano-/CalDAV-Fehlerdiagnose mit verständlicher HTTP-405-Meldung im persönlichen Connector und einem rein lesenden administrativen Verbindungstest ergänzt.
- Umschaltbare Zeilen-/Spaltenausrichtung auch in der Monatsansicht sowie fixierte Personenachse beim Scrollen abgesichert.
- Samstage, dunklere Sonntage, gesetzliche Berliner Feiertage und getrennte Markierungen für Heiligabend und Silvester ergänzt, ohne Tagesspalten zu verbreitern.
- Den DAV-Konsistenzjob bei Updates bestehender Installationen idempotent registriert.

## 0.12.0-rc.9

- Google-OAuth-Konfiguration im Nextcloud-Adminabschnitt von Filzmann Kalender ergänzt.
- Client-ID, nur schreibbares sensitives Secret, automatisch erzeugte Redirect-URI, Konfigurationsstatus und Entfernen-Funktion umgesetzt.
- Aufklappbare Schritt-für-Schritt-Anleitung für Google-Cloud-Projekt, API, Zielgruppe, Scope, Webclient und exakte Redirect-URI im Adminbereich ergänzt.
- Speicherung und Entfernung zusätzlich zur Nextcloud-Adminroute serverseitig auf aktive Administrator*innen begrenzt und CSRF-geschützt.
- Secret-, Allow-/Deny-, Controller- und ausführbare Admin-UI-Tests ergänzt.

## 0.12.0-rc.8

- Umschalter zwischen Wochen- und Monatsansicht ergänzt.
- Monatsansicht als vollständig bedienbare Folge der betroffenen Wochenblöcke mit abgedunkelten Randtagen umgesetzt.
- Personenspalte beim horizontalen Scrollen fixiert; der gewählte Zeitraum wird in URL und persönlichem Standard beibehalten.
- Monatsdaten auf einen serverseitig validierten Bereich von höchstens sechs Wochen begrenzt und mit API-, Zustands-, Navigations- und Layouttests abgesichert.

## 0.12.0-rc.7

- Persönliche Verbindungen zu Kopano, Google, Apple und generischem CalDAV im Einstellungs-Tab ergänzt.
- Zugangsdaten und OAuth-Tokens mit Nextcloud verschlüsselt und als sensible Benutzerwerte gespeichert.
- Sichtbare externe Zielkalender „Filzmann Dienste“, einseitige Mehranbieter-Synchronisierung, Verbindungstest und sicheres Trennen umgesetzt.
- Kopano mit der änderbaren Vorgabe `https://mail.adberlin.org` sowie Apple-/CalDAV-Anleitungen im barrierefreien Dialog ergänzt.
- Google-Webserver-OAuth mit engem Kalender-Scope, einmaligem Statuswert, Offline-Refresh und sicherer Widerrufsstrecke vorbereitet.
- CalDAV-, OAuth-, Geheimnis-, SSRF-/Origin-, Controller-, UI- und Mehranbieter-Verträge getestet.

## 0.12.0-rc.6

- Begrenzte tägliche, wöchentliche und monatliche Terminserien ergänzt.
- Einzel- und Gesamtbearbeitung sowie Einzel- und Gesamtlöschung mit unverändert serverseitiger Rechteprüfung umgesetzt.
- Serienmigration, Sommerzeit-, Urlaubs-, Atomaritäts-, UI- und DDEV-Persistenztests ergänzt.

## 0.12.0-rc.1

- Eigenständige Navigation ohne OrgSuite ergänzt.
- Kalenderfähigkeiten über den optionalen LocalBase-Integrationsvertrag veröffentlicht.
- Ungültige harte App-Abhängigkeiten aus den Nextcloud-Metadaten entfernt.

## 0.11.14-rc.1

- Öffentliche Projekt-, Quellcode- und Fehlerkanäle ergänzt.
- Veröffentlichungsvorbereitung mit neutralisierten Assistenzteam-Beispielen.

## 0.11.13-rc.1

- Erster reproduzierbarer Staging-Releasekandidat für Nextcloud 34 und PHP ab 8.3.
- Dynamische Organisation, Hierarchie und bereichsgebundene Bearbeitungsrechte.
- Standarddienste mit gelöschten Einzelvorkommen sowie Urlaubsintegration.
- DDEV-Integration und authentifizierte HTTP-Rechtematrix.
