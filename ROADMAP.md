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

- **Entschieden 29.11.2026 (Simon):** sichtbarer Name bleibt „Filzmann Kalender" (DE),
  App-ID und alle technischen Identifier bleiben `flzcalendar` — kein Rebrand nötig
  (ADR 0001-Regel „Rebrand vor Store-Publikation" ist damit bereits erfüllt).

### CAL-STORE-03 – Paketaufbau für Store-Archiv vorbereiten

### CAL-STORE-04 – Rebrand-Umsetzung nach Entscheidung CAL-STORE-02

- Gegenstrandslos nach CAL-STORE-02-Entscheidung (29.11.2026): keine Umbenennung.

### CAL-STORE-05 – Lizenz-/Urheberrechtsinventar prüfen

### CAL-STORE-06 – Kategorie-A/B-Abhängigkeiten store-konform bündeln/dokumentieren

### CAL-STORE-07 – Review-Prozess/App-Store-Account vorbereiten

### CAL-STORE-08 – Code-Signing und Veröffentlichung (eigener Freigabeschritt)

## Offene Abnahmen

### FLZC-STAGING-ACCEPTANCE – bestehenden Kernumfang fachlich abnehmen

- Wochen- und Monatsplanung, Meeting-Lückensuche, persönliche Standards,
  Rollen-/Bereichsfilter und Urlaubsmarkierungen auf Staging prüfen.
- Globale Rollen, Backend-Reihenfolge und Hierarchie sichtbar abnehmen.
- Internen DAV-Abgleich, administrativen Zielkalendernamen,
  Bestandsumbenennung und datensparsame Jobstatusanzeige prüfen.
- Die ausdrücklich entschiedene native Kalender-Adminausnahme mit einem
  neutralen Admin- und einem Nichtadmin-Konto in DDEV oder Staging prüfen;
  direkte API-Aufrufe, Rollenverlust und ausbleibende Seiteneffekte einschließen.
- Ergebnisse ausschließlich in `docs/manual-acceptance.md` dokumentieren.

### FLZC-STAGING-FOLLOWUP – Abweichungen der laufenden Abnahme schließen

- Die lokal automatisiert abgesicherte Nacharbeit für Filter-Overlay,
  Fokus/Escape, Leitungs-/Stabsschalter und bereichsabhängige Filtersemantik
  auf Staging über die Fälle A5, B7 und C1 erneut prüfen.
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
