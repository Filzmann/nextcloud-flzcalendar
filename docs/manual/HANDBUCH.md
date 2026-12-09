# Filzmann Kalender

Dienst- und Terminplanung für Mitarbeiter*innen im Büro.

**Positionierung (ab 2026-12-08):** DSGVO-konforme, selbstgehostete On-Prem-Alternative
zu Microsoft 365 Shifts/Places — alle Daten bleiben in der eigenen Nextcloud-Instanz,
kein AVV mit US-Cloud abgeschlossen, bewusst ohne KI-Funktionen.

## Für Anwenderinnen und Anwender

Sie öffnen die App über das App-Menü oben in Nextcloud. Der Kalender zeigt
Dienste, Termine und Sperrtermine in einer Wochen- oder Monatsansicht.

![Wochenplan mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

In der Wochenansicht stehen die Mitarbeiter*innen in den Zeilen und die
Kalendertage in den Spalten. Über `Woche` und `Monat` wechseln Sie die
Ansicht, über `Tage als Zeilen` drehen Sie die Matrix um.

![Monatsplan mit synthetischen Demo-Daten](screenshots/monatsplan.png)

Im Monatsplan sehen Sie den gewählten Monat in einer durchgehenden
Planungsmatrix. Über den Monatswähler springen Sie direkt zu einem anderen
Monat.

Über `Filter und Personenvergleich` blenden Sie die Ansicht auf bestimmte
Rollen, Bereiche oder einzelne Personen ein.

![Filter und Personenvergleich mit synthetischen Demo-Daten](screenshots/bedienung.png)

Mit `Meetinglücke finden` suchen Sie eine gemeinsame freie Zeit von
mindestens zwei Personen. Über das Suchfeld filtern Sie die Liste, zum
Beispiel nach `fin` für das Finanzteam.

![Meetinglückensuche mit Teilnehmersuche mit synthetischen Demo-Daten](screenshots/meetingluecke-suche.png)

Die Teilnehmenden haken Sie in der gefilterten Liste an, Dauer und Titel
legen Sie im Dialog fest. Nach der Suche zeigt der Dialog gemeinsame freie
Zeitfenster oder – wie hier – dass keine Lücke gefunden wurde.

**Raum direkt mitbuchen:** Ist Filzmann Rooms (flzrooms) installiert und stellt
die Capability `ROOM_BOOKING_WRITE` bereit, kann beim Blockieren eines
Meetings direkt ein Raum im gleichen Zeitfenster gebucht werden. Der Dialog
zeigt dann die Auswahl `Raum (optional)` mit dem buchbaren Raumkatalog
(`GET /api/meeting-rooms`, Capability `ROOM_AVAILABILITY_READ`); die gewählte
`roomId` wird mit `POST /api/meetings` gesendet. Der Raum wird vor dem Meeting
gebucht; bei belegtem Raum oder belegtem Zeitfenster wird nichts angelegt
(409). Ohne flzrooms bleibt die Raumauswahl ausgeblendet (fail-closed).

![Meetinglückensuche mit zwei ausgewählten Personen und Ergebnis mit synthetischen Demo-Daten](screenshots/meetingluecke.png)

Im Tab `Einstellungen` schalten Sie die Synchronisation Ihrer Dienste in
einen privaten Nextcloud-Kalender, verbinden externe Kalender (Kopano,
Google, Apple oder manuelles CalDAV) und speichern Ihre Standard-Dienstzeiten
pro Wochentag.

**Portabilität:** Ihre Dienste lassen sich über die externen
Kalenderverbindungen als CalDAV/ICS exportieren (export-only,
SSRF-geschützt, kein Rückimport). Planungsdaten bleiben so auch beim Wechsel
des Systems maschinenlesbar erhalten (Art. 20 DSGVO, EU Data Act ab 2027).

![Einstellungs-Tab mit synthetischen Demo-Daten](screenshots/einstellungen.png)

## Für Administratorinnen und Administratoren

Die App wird in der App-Verwaltung von Nextcloud aktiviert. Im eigenen
Admin-Bereich der App (Einstellungen > Administration > Filzmann Kalender)
richten Sie den Dienstkalender-Abgleich, Kopano-/CalDAV-Vorgaben, den
Google-OAuth-Client und das synthetische Demo-Pack ein.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
