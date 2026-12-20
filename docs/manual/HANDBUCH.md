# Filzmann Kalender

Der Filzmann Kalender planen Dienste, Termine und Sperrtermine im Wochen- oder
Monatsüberblick — mit Personensuche, Gruppenfiltern, Meetinglückensuche,
Urlaubsmarkierungen und persönlichem Export.

## Für Anwenderinnen und Anwender

### Wochenplan (Hauptansicht)

Der Wochenplan zeigt die Dienste und Termine der ausgewählten Personen und Gruppen.
Über die Navigation wechseln Sie Woche oder Monat; die Ansicht lässt sich zwischen
„Tage als Zeilen“ und „Personen als Zeilen“ umschalten. Gesetzliche Feiertage der
organisationsweiten Kalenderregion sind namentlich gekennzeichnet; Urlaub wird als
read-only Markierung angezeigt.

![Wochenplan mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Monatsplan

Der Monatsplan zeigt den ganzen Monat in einer durchgehenden Planungsmatrix — mit
denselben Umschaltmöglichkeiten wie die Woche. Randtage des Vormonats/ Folgemonats
sind abgedunkelt, Wochenenden kompakt dargestellt.

![Monatsplan mit synthetischen Demo-Daten](screenshots/monatsplan.png)

### Filter und Personenvergleich

Über „Filter und Personenvergleich“ schalten Sie Gruppenfilter und den
Leitungs-/Stabsblock; bereichsgebundene Rollen werden nur bei passender Bereichsauswahl
gefiltert, globale Rollen bleiben sichtbar. Der geöffnete Filter liegt als eigenes
Panel über der Übersicht und schließt per Escape.

![Filter mit synthetischen Demo-Daten](screenshots/bedienung.png)

### Meetinglückensuche

Die Meetinglückensuche findet gemeinsame freie Zeitfenster der gewünschten Personen —
inklusive Suchformular und Ergebnisliste.

![Meetinglückensuche mit synthetischen Demo-Daten](screenshots/meetingluecke-suche.png)

![Meetinglücke mit synthetischen Demo-Daten](screenshots/meetingluecke.png)

### Einstellungen

Zeitraum, Ausrichtung und Filter lassen sich als persönlicher Standard speichern;
Standarddienstzeiten und externe dienst-only Kalender werden hier konfiguriert.

![Einstellungen mit synthetischen Demo-Daten](screenshots/einstellungen.png)

## Für Administratorinnen und Administratoren

### Einrichtung

Aktivieren Sie die App; Laufzeitbasis ist ein aktiviertes `flz_organization` mit
öffentlichem V1-Vertrag (Kalenderkontext, Feiertage, Zeitzone). Ohne Provider arbeitet
der Kalender fail-closed im Standalone-Zustand.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ flzcalendar:demo:seed` / `occ flzcalendar:demo:cleanup`; zentral (de-)aktivierbar
über `flz_organization`.

### Querverträge zu anderen Apps

- **flzurlaub** ist die empfohlene Ergänzung: genehmigte Urlaube erscheinen als
  blockierende Markierung im Kalender, geplante als Hinweis. Deshalb ist es ratsam,
  beim Kalender auch den Urlaubsplaner zu betreiben.
- **flz_organization** liefert Feiertage, Kalenderkontext und Absenzen (V1);
  **flzplaner** und **flz_kapazitaet** liefern Dienst- und Kapazitätsdaten über
  öffentliche Events; **flzroom** bucht Räume kollisionsfrei über
  `RoomBookingRequestEvent`.
- **flz_data_protection** bündelt Auskunft/Retention, **flz_permission_matrix** die
  Berechtigungen.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- `ProductFamilyCapability` (Version 1.0), Produktfamilie `flz`; Consumer von
  `IntegrationCapabilityQueryEvent` (flz_organization).
- Öffentliche V1-Events: Urlaubs-/Absenz-Markierungen über die
  flz_organization-Absence-Events; fail-closed ohne Provider.
- Demo-Content-Vertrag DC-01: `flzcalendar:demo:seed` / `flzcalendar:demo:cleanup`.
- Handshake und Fehlersemantik siehe `docs/contracts/public-v1-registry.md` (Parent).

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
