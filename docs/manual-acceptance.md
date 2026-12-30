# Manuelles Abnahmeformular – Filzmann Kalender

Dieses Formular dokumentiert die fachliche und visuelle Abnahme auf einem
realitätsnahen Staging-System. Pro Prüffall wird genau ein Ergebnis markiert
und unter „Warum/Beleg/Abweichung“ knapp festgehalten, was beobachtet wurde.
Keine Passwörter, Tokens, personenbezogenen Echtdaten oder internen
Kalenderkennungen eintragen. Für Screenshots ausschließlich neutrale
Testkonten und synthetische Termine verwenden.

## Technischer Organisationsnachweis vom 22. November 2026

`php tests/run.php` und `node tests/run-js.mjs` bestehen mit dem
öffentlichen V1-Provider von `flz_organization` als Organisationsquelle.
Die vorhandenen Consumer-Tests belegen erlaubte und verweigerte Rechte,
fehlende beziehungsweise inkompatible Provider und ausbleibende lokale
Fallbacks. Der Browser-Build wurde zusätzlich aus der kanonischen
Shared-Quelle neu erzeugt; alle sechs ausgelieferten Artefakte stimmen
bytegenau einschließlich vollständiger AGPL-Lizenz überein.

Die frühere Feiertagsadapterklasse aus `91c93b2` scheitert beim Laden am
tatsächlich finalen LocalBase-Service (Exit 255). Der aktuelle Adapter lässt
sich im echten lokalen Nextcloud-Container auflösen; Organisationsdefinition,
Kalenderkontext, erlaubte und verweigerte synthetische Rollenentscheidung
sowie Feiertagsprojektion wurden dort rein lesend erfolgreich geprüft.
Dieser nachträgliche Regression-/Laufzeitnachweis rekonstruiert keinen
ursprünglichen zeitlichen Red–Green-Ablauf. Dessen fehlender historischer
Nachweis bleibt eine ausdrücklich begründete Abweichung bei der Übernahme
des bereits bestehenden Integrationsstands. Die gebündelte
Browser-Namespaceumstellung ist verhaltensbewahrend und durch die echten
Consumer-VM-Smokes abgesichert.

Die genannten technischen Prüfungen ersetzen keine erneute interaktive
Browser- oder vollständige HTTP-CSRF-Abnahme.

## Kopfdaten

| Feld | Eintrag |
|---|---|
| Datum und Uhrzeit | |
| Prüfer*in | |
| Umgebung und URL | |
| Filzmann-Kalender-Version | |
| Nextcloud-Version | |
| Browser und Version | |
| Fenstergröße / Zoom | |
| Verwendete neutrale Testkonten und Rollen | |

Ergebniskennzeichnung: `[ ] erfolgreich` / `[ ] nicht erfolgreich` /
`[ ] nicht geprüft`. Bei „nicht erfolgreich“ oder „nicht geprüft“ ist eine
Begründung verpflichtend. Ergebnis und Beleg bleiben leer, bis die aktuelle
Prüfung durchgeführt wird.

## A. Navigation, Wochen- und Monatsansicht

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| A1 | Wochenansicht als Ausgangszustand | App öffnen, „Woche“ wählen und zwischen beiden Ausrichtungen wechseln. | Eine Wochenmatrix erscheint; Personen-/Tagesachsen, Einträge und Aktionen bleiben bedienbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A2 | Durchgehende Monatsmatrix, Tage als Spalten | „Monat“ und anschließend „Tage als Zeilen“ wählen, sodass Personen die Zeilen bilden. Vorherigen und nächsten Monat aufrufen. | Der gesamte Zeitraum erscheint als eine Matrix ohne KW-Blöcke oder wiederholte Tabellenköpfe. Randtage sind gedimmt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A3 | Durchgehende Monatsmatrix, Tage als Zeilen | Auf „Personen als Zeilen“ umschalten, sodass Tage die Zeilen bilden. Vorherigen und nächsten Monat aufrufen. | Der gesamte Zeitraum erscheint als eine Matrix ohne KW-Blöcke oder wiederholte Tabellenköpfe. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A4 | Erreichbare horizontale Scrollleiste | Einen Monat und so viele Personen anzeigen, dass die Matrix breiter und höher als das Fenster ist. Ohne zum Inhaltsende zu scrollen die horizontale Leiste am unteren Rand des sichtbaren Kalenderbereichs suchen und bis ganz rechts sowie zurück bewegen. Danach die Ausrichtung wechseln und wiederholen. | Die horizontale Leiste bleibt unabhängig von der Inhaltshöhe am unteren Rand des sichtbaren Kalender-Viewports erreichbar. Die vertikale Leiste bleibt ebenfalls bedienbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A5 | Scrollen bei geöffnetem Filter und kleinem Viewport | Filter öffnen, Browserfenster verkleinern und A4 wiederholen. Filter schließen und erneut prüfen. | Navigation und Scrollleisten bleiben sichtbar und erreichbar; es entsteht kein zweiter horizontaler Seiten-Scrollbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A6 | Fixierte Personenachse | Eine große Matrix horizontal und vertikal scrollen. | Die zu Personen gehörende erste Spalte beziehungsweise Kopfzeile bleibt sichtbar; Inhalte überdecken sie nicht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A7 | Wochenendbezeichnung | Samstag und Sonntag in beiden Ausrichtungen ansehen. | Es stehen nur Wochentag und Datum dort; das zusätzliche Wort „Wochenende“ erscheint nicht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A8 | Kompakte leere Sondertage | Einen leeren Samstag, Sonntag und gesetzlichen Feiertag in beiden Ausrichtungen anzeigen. | Leere Sondertage sind deutlich platzsparender; bei Tagen als Spalten besitzen sie eine feste schmale Breite. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A9 | Urlaubsmarker und Kompaktklasse | Auf einem sonst leeren Wochenend- oder Feiertag nur einen geplanten beziehungsweise genehmigten Urlaubsmarker anzeigen. | Der Urlaubsmarker allein vergrößert den Tag nicht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A10 | Automatische Normalgröße bei Einträgen | Auf einem kompakten Sondertag für eine sichtbare Person einen Dienst oder Termin anlegen und danach löschen. | Mit Eintrag verwendet der gesamte Tag Normalgröße; nach dem Löschen wird er wieder kompakt, sofern kein anderer Dienst oder Termin vorliegt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A11 | Tastatur und Fokus | Tabs, Zeitraum, Navigation, Ausrichtung, Filter, Schnellaktionen und Dialoge nur mit Tab, Umschalt+Tab, Eingabe und Escape bedienen. | Alle Funktionen sind erreichbar; Fokus ist sichtbar; kein Dialog erzeugt eine Tastaturfalle. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## B. Personen-, Rollen- und Bereichsfilter

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| B1 | Personenfilter | Nach einem neutralen Testkonto suchen, auswählen und die Auswahl wieder zurücksetzen. | Nur die ausgewählte Person erscheint; Status und Rücksetzen sind verständlich und vollständig. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B2 | ODER innerhalb der Rollen | Zwei Rollen auswählen, die jeweils mindestens ein unterschiedliches Testkonto enthalten. | Personen mit Rolle A oder Rolle B erscheinen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B3 | ODER innerhalb der Bereiche | Zwei Bürobereiche auswählen. | Personen aus Bereich A oder Bereich B erscheinen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B4 | Schnittmenge Rolle und Bereich | Eine bereichsgebundene Rolle und genau einen Bereich auswählen. | Nur Personen erscheinen, die beide Kriterien erfüllen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B5 | Vorrangige Rolle | Ein Testkonto mit Leitungsrolle und zusätzlicher unterstellter Rolle über beide Rollenfilter suchen. | Die Person wird nur über ihre nach Organisationsreihenfolge vorrangige Rolle gefunden. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B6 | Bereichsübergreifende Büroleitung | Eine Büroleitung mit Nordost und West nacheinander über beide Bereichsfilter sowie gemeinsam anzeigen. | Sie wird über beide Bereiche gefunden, erscheint in der Matrix aber nur einmal. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B7 | Leitungs-/Stabsblock | Den gemeinsamen Anzeigen-/Ausblenden-Schalter für GF, PDL, Sekretariat, HR, QMB und Assistenz GF Digi betätigen. | Der Block wird vollständig ein- beziehungsweise ausgeblendet und gemäß Organisationshierarchie sortiert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B8 | Persönlicher Standard | Filter, Zeitraum und Ausrichtung wählen, „Zum Standard machen“ drücken, App neu laden und anschließend eine andere Konfiguration ohne Speichern testen. | Nur bewusst gespeicherte Werte werden nach dem Neuladen wiederhergestellt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## C. Reihenfolge, Hierarchie und Bearbeitungsrechte

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| C1 | Gruppenreihenfolge und Betriebskürzel | BO und EB aus mehreren Bereichen sowie PFK, Büroorganisation Pflege, IT, Stv. PDL, Fahrzeugverwaltung und Empfang gemeinsam anzeigen. | Die Übersicht zeigt unter anderem `BO-NO`, `EB-W`, `PFK`, `BO-Pflege` und `IT`; Stv. PDL steht vor Büroorganisation Pflege und PFK, Fahrzeugverwaltung folgt auf IT und Empfang auf Sekretariat. Filter und Administration behalten die Langnamen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C2 | Hierarchie der globalen Gruppen | Mit passenden neutralen Leitungskonten Einträge der jeweils unterstellten Testkonten anlegen oder ändern. Gegenrichtung ebenfalls versuchen. | PDL/Stv. PDL, GF Digi/Fahrzeugverwaltung und Sekretariat/Empfang folgen der festgelegten Hierarchie; Untergebene dürfen Vorgesetzte nicht bearbeiten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C3 | Bereichsgebundene Führung | Mit BL und StvBL BO/EB im eigenen und in einem fremden Bereich bearbeiten. PFK ebenfalls versuchen. | BO/EB im passenden Bereich sind bearbeitbar; fremder Bereich und PFK sind nicht bearbeitbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C4 | Schutz bei Mehrfachrollen | Mit einem normalen EB-Konto versuchen, eine StvBL zu bearbeiten, die zusätzlich EB ist. | Die Leitungsrolle schützt die Person; Bearbeitung wird serverseitig abgewiesen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C5 | Eigene Einträge | Mit einem normalen Testkonto eigenen Dienst und eigenen Termin anlegen, ändern und löschen. | Eigene Einträge sind vollständig bearbeitbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## D. Dienste, Termine, Meetings, Standards und Urlaub

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| D1 | Dienst mit zugeordnetem Termin | Dienst anlegen und darin einen Termin anlegen. | Der Termin erscheint innerhalb des Dienstes und bleibt diesem fachlich zugeordnet. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D2 | Sperrtermin | Termin außerhalb eines Dienstes anlegen. | Er erscheint ausdrücklich als Sperrtermin und nicht nur mit einer anderen Farbe. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D3 | Wiederholter Termin | Eine tägliche, wöchentliche und monatliche Testserie mit Enddatum anlegen; ein Vorkommen einzeln ändern und löschen. | Serie und Einzelabweichungen folgen den gewählten Regeln; ungültige Serien werden verständlich abgewiesen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D4 | Meeting-Lückensuche | Mindestens zwei Personen auswählen, eine Mindestdauer setzen, freie Woche suchen, weitersuchen und eine Person abwählen. | Nur gemeinsame freie Zeiten innerhalb vorhandener Dienste erscheinen; Termine und genehmigte Urlaube werden abgezogen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D5 | Atomares gemeinsames Meeting | Einen gefundenen Slot mit berechtigtem Konto blockieren, gemeinsam ändern und löschen. Danach mit fehlendem Recht auf mindestens eine Person wiederholen. | Berechtigt entstehen/ändern/löschen sich alle Einträge gemeinsam; bei fehlendem Recht entsteht kein Teileintrag. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D6 | Standard-Dienstzeiten | Für einen Wochentag Beginn/Ende speichern, Woche öffnen und einen Standard über Mitternacht testen. | Standards werden als normale Dienste materialisiert; Ende vor Beginn reicht in den Folgetag. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D7 | Abweichung und Lösch-Tombstone | Einen materialisierten Standarddienst ändern und einen anderen löschen; Woche neu laden. | Änderung bleibt einmalig erhalten; gelöschter Dienst erscheint für genau dieses Datum nicht erneut. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D8 | Geplanter Urlaub | Mit aktiver Filzmann-Urlaubsplanung-Integration einen geplanten Urlaub anzeigen und am selben Tag einen Dienst sowie einen Sperrtermin anlegen. Standardmaterialisierung und Meetinglücke ebenfalls prüfen. | `U?` erscheint read-only, blockiert Dienste und Standardmaterialisierung, lässt Sperrtermine zu und wird nicht aus Meetinglücken entfernt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D9 | Genehmigter Urlaub | Einen genehmigten Urlaub anzeigen und Dienst, Sperrtermin, Standardmaterialisierung sowie Meetinglücke für diesen Tag prüfen. | `U` erscheint read-only, blockiert Dienste und Standardmaterialisierung, lässt Sperrtermine zu und wird aus Meetinglücken entfernt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D10 | Assistenzkonflikt mit aktivem FlzPlaner | Für ein neutrales in beiden Apps schichtfähiges Konto eine Assistenzschicht belegen. In breiter und schmaler Kalenderzelle ansehen; einen überlappenden und einen direkt anschließenden Dienst sowie einen regelmäßigen Standarddienst versuchen. Danach FlzPlaner deaktivieren und mit synthetischen Daten erneut prüfen. | Die Sperrzeit erscheint read-only als `Assistenz` beziehungsweise `AS`. Echte Überlappungen werden manuell und automatisch verhindert, direkte Anschlüsse bleiben möglich. Ohne FlzPlaner bleibt der Kalender nutzbar und zeigt keine Assistenzsperre. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## E. Persönlicher Nextcloud-Dienstkalender

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| E1 | Erster einseitiger Abgleich | Für ein neutrales Konto mit vorhandenem Dienst die Synchronisation aktiviert lassen und den nächsten Abgleich abwarten. Nextcloud-Kalender öffnen. | Ein privater Kalender mit dem aktuell administrativ konfigurierten Namen entsteht und enthält den vorhandenen Dienst. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E2 | Ausschließlich eigene Dienste | Eigenen und fremden Dienst sowie eigenen Termin und Urlaub vergleichen. | Im persönlichen Zielkalender erscheinen ausschließlich die Dienste des Kontos. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E3 | Idempotente Aktualisierung | Einen Dienst ändern, den Abgleich abwarten und denselben Abgleich ohne weitere Änderung erneut abwarten. | Das vorhandene Kalenderobjekt wird aktualisiert; es entsteht kein Duplikat. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E4 | Löschung | Einen synchronisierten Dienst im Filzmann Kalender löschen und den Abgleich abwarten. | Nur das zugehörige app-eigene Kalenderobjekt wird entfernt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E5 | Opt-out und fremdes Objekt | Im Zielkalender ein neutrales fremdes Objekt anlegen, Synchronisation deaktivieren und den Abgleich abwarten. | App-eigene Dienst-, Termin- und Urlaubsobjekte verschwinden; das fremde Objekt bleibt. Der Kalender wird nur gelöscht, wenn er anschließend leer ist. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E6 | Erneute Aktivierung | Synchronisation wieder aktivieren und den Abgleich abwarten. | Der vollständige aktuelle Bestand eigener Dienste, Termine und bounded gelesener Urlaube wird wiederhergestellt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E7 | Aggregierter Hintergrundstatus | Einen erfolgreichen Abgleich und anschließend mit einem neutralen absichtlich nicht erreichbaren Testprovider einen Teilfehler auslösen. Als Admin den Filzmann-Kalender-Abschnitt öffnen; als Nichtadmin denselben Bereich versuchen. | Der Admin sieht Zeitpunkt und ausschließlich aggregierte Anzahlen sowie Erfolg/Warnung. Nichtadmin erhält keinen Adminbereich. Konten, Kalender, Provider, URLs, Kennungen, Zugangsdaten und Fehlerdetails erscheinen nicht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## F. Kopano und manuelles CalDAV

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| F1 | Kopano-Verbindung | Unter „Einstellungen“ Kopano öffnen, vorbelegte Adresse prüfen, gültiges neutrales Testkonto verbinden und Passwort nicht dokumentieren. | Verbindung wird bestätigt; das Passwort ist danach nicht mehr im Formular sichtbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F2 | Manueller CalDAV-Anbieter | Einen freigegebenen HTTPS-CalDAV-Endpunkt mit neutralem Testkonto verbinden. | Verbindung wird bestätigt; unsichere oder ungültige Adressen werden verständlich abgewiesen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F3 | Externer Exportvertrag | Nach F1/F2 Dienst anlegen, ändern und löschen; beim Anbieter jeweils den Kalender mit dem aktuell administrativ konfigurierten Namen prüfen. Zusätzlich einen Termin und Urlaub anlegen. | Dienst wird ohne Duplikate nachgeführt und gelöscht; Termin und Urlaub werden nicht exportiert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F4 | Kein Rückimport | Im externen Zielkalender ein neutrales Objekt anlegen und Filzmann Kalender neu laden. | Das externe Objekt erscheint nicht im Filzmann Kalender. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F5 | Parallele Verbindungen und Fehlerisolation | Kopano und manuelles CalDAV parallel verbinden; einen Anbieter vorübergehend mit ungültigen Testdaten stören und einen Dienst ändern. | Der andere Anbieter und die führenden FLZ-Daten bleiben funktionsfähig. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F6 | Trennen | Beide Provider einzeln trennen. | Status wird je Provider aktualisiert; die jeweils andere Verbindung bleibt unberührt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F7 | Administrativer read-only Kopano-Test | Als Nextcloud-Admin Adresse und temporäre Zugangsdaten im Filzmann-Kalender-Adminabschnitt prüfen; danach als Nichtadmin denselben API-/UI-Weg versuchen. | Admin erhält das Ergebnis einer reinen Leseprüfung; Passwort wird geleert und nicht gespeichert. Nichtadmin-Zugriff wird abgewiesen. Es wird kein Kalender angelegt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F8 | Diagnose eines nicht freigegebenen Endpunkts | Einen dafür vorgesehenen Testendpunkt verwenden, der CalDAV mit HTTP 405 ablehnt. | Die Meldung erklärt den nicht freigegebenen CalDAV-Zugriff und behauptet nicht, Filzmann Kalender könne ihn selbst freischalten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## G. Administrative Kalenderdefaults und Bestandsumbenennung

Für diese Fälle zuerst einen neutralen Ausgangsnamen und eine ausschließlich
für die Abnahme vorgesehene gültige HTTPS-CalDAV-Adresse verwenden. Nach der
Prüfung die gewünschten Betriebswerte wiederherstellen. Keine internen
Kalender- oder Providerkennungen in diesem Formular notieren.

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| G1 | Markenneutrale Defaults ohne gesetzte Konfiguration | Vor der ersten bewussten Speicherung den Filzmann-Kalender-Adminabschnitt und einen neuen persönlichen Kopano-Dialog öffnen. | Die Serveradresse ist leer und `Filzmann Dienste` erscheint als sichtbarer Kalendername. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G2 | Gültiges administratives Speichern | Als Nextcloud-Admin eine gültige HTTPS-CalDAV-Vorgabe und einen neutralen neuen Kalendernamen speichern, Seite neu laden und einen noch nicht verbundenen persönlichen Kopano-Dialog öffnen. | Beide normalisierten Werte bleiben nach dem Neuladen erhalten; der neue Dialog verwendet die neue URL-Vorgabe und neue Kalender erhalten den neuen Namen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G3 | Validierung ohne Teilkonfiguration | Nacheinander HTTP, direkte IP, URL mit Zugangsdaten, leeren Namen, Namen über 255 Zeichen und Namen mit Steuerzeichen absenden; danach die Adminseite neu laden. | Jeder ungültige Versuch wird abgewiesen und beide zuvor gültigen Werte bleiben gemeinsam unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G4 | Admin-, Anonym- und CSRF-Schutz | Als Nichtadmin den Adminabschnitt und den Speichervorgang versuchen. Den API-Aufruf zusätzlich ohne gültiges Requesttoken sowie ohne Sitzung wiederholen, ohne Zugangsdaten im Werkzeug zu protokollieren. | Nur der bestätigte Admin mit gültigem CSRF-Token darf speichern; alle anderen Versuche ändern keinen AppConfig-Wert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G5 | Gespeicherte persönliche Serveradresse bleibt stabil | Vor G2 ein neutrales Kopano-/CalDAV-Testkonto mit einer von der Vorgabe abweichenden HTTPS-Adresse verbinden. G2 durchführen, Dienst abgleichen und persönlichen Status erneut öffnen. | Die bereits gespeicherte persönliche Server- und Kalenderadresse bleibt unverändert; nur der sichtbare app-eigene Kalendername wird fällig. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G6 | Interne Bestandsumbenennung | Für ein neutrales Konto mit bestehendem internem Dienstkalender einen Dienst synchronisieren, den Kalendernamen administrativ ändern und den nächsten ausgehenden Abgleich abwarten. Den Dienst danach ändern und erneut abgleichen. | Derselbe Kalender trägt den neuen sichtbaren Namen; Dienst und Aktualisierung bleiben ohne Duplikat erhalten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G7 | Externe CalDAV-Bestandsumbenennung | Mit einer bestehenden neutralen CalDAV-Verbindung und synchronisiertem Dienst den Namen administrativ ändern und den nächsten Abgleich abwarten. Danach denselben Abgleich wiederholen. | Derselbe externe Kalender trägt den neuen Namen; URL und Dienstobjekte bleiben stabil und die Wiederholung erzeugt weder weiteren Kalender noch Duplikat. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G8 | Fremdkalenderschutz | Den sichtbaren Namen eines verbundenen Testkalenders direkt beim Anbieter auf einen dritten, Filzmann Kalender unbekannten Namen ändern und anschließend einen neuen administrativen Namen sowie einen Abgleich auslösen. | Filzmann Kalender benennt den nicht mehr sicher als app-eigen belegten Kalender nicht um und meldet den Providerfehler, ohne führende FLZ-Daten zu verändern. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G9 | Providerfehler, Isolation und Wiederholung | Zwei neutrale Provider parallel verbinden. Einen davon während einer fälligen Umbenennung unerreichbar machen, abgleichen, anschließend wieder erreichbar machen und erneut abgleichen. | Der erreichbare Provider wird umbenannt und weiter synchronisiert; der Fehler des anderen blockiert ihn nicht. Nach Wiederherstellung wird die ausstehende Umbenennung erfolgreich nachgeholt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| G10 | Kontextgerechte Ausgabe des Namens | Einen gültigen Testnamen mit `&`, `<`, `>`, Anführungszeichen und Umlauten speichern und in Adminseite, persönlicher Einstellung sowie an einem Test-CalDAV-Ziel prüfen. | Der Name erscheint als Text und als korrekter DAV-Anzeigename; kein Zeichen wird als HTML oder XML ausgeführt und es entsteht kein Markupfehler. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## H. Aufgeschobene Providerabnahme

Die folgenden optionalen Providerprüfungen werden bei verfügbarer, freigegebener Testumgebung ausgeführt.

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| H1 | Google OAuth und Export | OAuth-Konfiguration prüfen, neutrales Testkonto verbinden und Dienstexport/-aktualisierung/-löschung sowie fehlenden Rückimport prüfen. | Autorisierung verwendet den angezeigten Redirect und begrenzten Scope; ausschließlich Dienste werden idempotent exportiert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| H2 | Apple CalDAV und Export | Mit app-spezifischem Testpasswort verbinden und F3 bis F6 wiederholen. | Ausschließlich Dienste werden idempotent exportiert; keine Zugangsdaten erscheinen in Anzeige oder Formular. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## I. Lokalisierung

Für den Sprachwechsel nur neutrale Testdaten verwenden; technische IDs und
konfigurierte Eigennamen dürfen sich nicht ändern.

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| I1 | Deutsche und englische Oberfläche | Nextcloud-Sprache nacheinander auf Deutsch und English (United Kingdom) stellen. Kalender, persönliche Einstellungen, Dialoge und Adminbereich jeweils neu laden. | Alle sichtbaren Bedienelemente, Hilfen, Status- und Fehlermeldungen folgen der aktiven Sprache; es erscheinen keine gemischten deutschen/englischen Rohtexte oder internen Schlüssel. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| I2 | Lange Beschriftungen und kleine Viewports | In englischer Sprache Kalendernavigation, Zeitraumumschalter, Filter, Dialoge und Adminbereich bei normaler Breite sowie höchstens 700 px prüfen. | Beschriftungen umbrechen ohne Überlagerung oder abgeschnittene Bedienaktionen; Fokus, Scrollleisten und Dialogaktionen bleiben erreichbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| I3 | Plural und dynamische Werte | Suchergebnisse, Filterstatus und Serienaktionen jeweils mit einem und mehreren Treffern/Vorkommen auslösen. Einen neutralen Kalendernamen mit Umlauten und HTML-Sonderzeichen verwenden. | Singular/Plural und eingesetzte Zahlen/Namen sind grammatisch und vollständig; keine Platzhalter bleiben sichtbar und Sonderzeichen werden nicht als Markup ausgeführt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| I4 | Lokalisierte Fehler bei stabilen Codes | In beiden Sprachen je eine ungültige Eintrags-, Provider- und Adminaktion auslösen und die JSON-Antwort nur ohne Geheimnisse prüfen. | Die Meldung wechselt die Sprache; maschinenlesbarer Fehlercode und HTTP-Status bleiben identisch. Keine URL, Kennung oder Zugangsdaten erscheinen in der Meldung. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| I5 | Veröffentlichte Dienstereignisse | Einen betitelten und einen unbetitelten synthetischen Dienst in den privaten Nextcloud-Kalender sowie – sobald H1 freigegeben ist – nach Google synchronisieren. | Eigene Titel bleiben unverändert. Fallbacktitel und Beschreibung folgen der aktiven Locale; technische Event-ID, Eigentumsmarker und konfigurierter Kalendername bleiben stabil. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| I6 | Sprachwechsel ohne fachliche Zustandsänderung | Zeitraum, Ausrichtung, Filter, Serienstatus und Providerverbindungen merken, Sprache wechseln und dieselben Objekte erneut öffnen. | Nur die Darstellung ändert sich. Rechte, Auswahl, technische Statuswerte, Termine, Serien und Verbindungen bleiben unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## J. Native Kalender-Adminausnahme

Diese Runtime-Abnahme verwendet ausschließlich neutrale Testkonten und prüft
die ausdrücklich auf Filzmann Kalender begrenzte Ausnahme. Sie bleibt offen,
bis eine ausdrücklich freigegebene DDEV- oder Staging-Umgebung verfügbar ist.

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| J1 | Nativer Admin | Mit einem neutralen nativen Testadmin Kalender öffnen und einen fremden synthetischen Eintrag anlegen, ändern und löschen. | Alle Aktionen gelingen ohne app-lokale Freigabe; jede Aktion bleibt auf Filzmann Kalender begrenzt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| J2 | Nichtadmin außerhalb des Organigramms | Mit einem gewöhnlichen Konto ohne Organigrammrolle Kalenderseite und Lese-/Schreib-API direkt aufrufen. | Ansicht und Mutationen werden serverseitig verweigert; keine Daten ändern sich. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| J3 | Rollenverlust | Ein neutrales Organigrammkonto öffnen, danach seine letzte Organigrammrolle entfernen und dieselben Lese-/Schreibaufrufe wiederholen. | Nach Rollenverlust werden Lesen, Eigenbearbeitung und Meetinglückensuche verweigert; vorhandene Daten bleiben unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| J4 | Nur direkte Hierarchie | Mit einer direkten und einer ausschließlich indirekten vorgesetzten Rolle denselben synthetischen Zielkalender bearbeiten. | Die direkte Führung darf bearbeiten; die nur indirekte Führung wird ohne Seiteneffekt abgewiesen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| J5 | Entfallene Freigabesteuerung | Hauptbereich, Routen und direkte Requests auf den früheren Pfad `/api/admin/full-access` prüfen. | Keine Freigabeoberfläche und keine aktive API sind vorhanden; frühere Historie erteilt keine Rechte. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |



## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): freigegebene Tags: store-1, v0.15.0; Entwicklungsreferenzstand `8b06771` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `6bcb83e`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): BESTANDEN – HTTP 200; Menüpunkt „Kalender“ aktiv, App-Root sichtbar, Bezeichnung korrekt. Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | Abschnitt A: Navigation, Wochen- und Monatsansicht | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | Abschnitt B: Personen-, Rollen- und Bereichsfilter | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | Abschnitt C: Reihenfolge, Hierarchie und Bearbeitungsrechte | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R4 | Abschnitt D: Dienste, Termine, Meetings, Standards und Urlaub | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R5 | Abschnitt E: Persönlicher Nextcloud-Dienstkalender | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R6 | Abschnitt F: Kopano und manuelles CalDAV | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |

### Bedienungsregression Release 0.15.8 (2026-12-31)

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | freigegebener Store-Release 0.15.7 (signiert, `flzcalendar-store-0.15.7-signed.tar.gz`) → Kandidat 0.15.8 aus `main` `106821f` |
| Plattformversion (Nextcloud) | 35.0.4.3 (lokale DDEV-Runtime nextcloud-dev) |
| Referenzstand freigegeben? | [x] ja — 0.15.7 ist live im Nextcloud App Store |
| Betroffene Rollen | alle Kalender-Nutzer (BR-Mitglieder, Admin, ggf. Peer-Gruppen) |
| Betroffene Kernabläufe | keine — Änderungen seit 0.15.7 sind backend-seitig/additiv (geplante Belastung an flz_kapazitaet gemeldet, DPA-Log um Kapazitäts-Korrelation ergänzt, DPA-Angebotsdokumentation); Bedienoberfläche unverändert |

Ergebnis: R1–Rn nicht betroffen — keine Änderung an Navigation, Bezeichnungen, Reihenfolge oder Interaktionen der Kalender-Oberfläche; PHP-/JS-Suiten grün auf `main` `106821f`; DDEV-Abnahme (484 Fälle gesamt über alle Apps) bestanden; additive Verträge nach ADR 0005 (keine Breaking Changes). Store-Review-Dry-Run (frische gepinnte NC 35, Aktivierung ohne WARN/ERROR, `occ app:check-code`) grün — siehe Evidence im Release-Bericht.

## DDEV-Abnahmelauf 2026-12-06 (FLZC-STAGING-ACCEPTANCE, maschinell prüfbarer Anteil)

Beauftragter DDEV-Lauf gegen die lokale Runtime (Nextcloud 35.0.3.2,
flzcalendar 0.15.5 aktiv, `occ status`: installed, maintenance false,
needsDbUpgrade false):

- App-Seite: `GET /index.php/apps/flzcalendar/` als admin → HTTP 200.
- Assets über HTTPS mit korrektem Content-Type: `css/style.css` → 200
  `text/css`; sämtliche `js/*.js` (inkl. `js/main.js`, Komponenten, Shared-
  Bundle) → 200 `text/javascript`.
- `tests/http-smoke.sh` (admin) → OK.
- `tests/access-http-smoke.sh` (flz-demo-eb-west,
  `FLZC_EXPECTED="flz-demo-eb-west=true,flz-demo-eb-no=false"`) → OK
  (eigene Einträge bearbeitbar, fremde nicht; Deny-Pfad ohne Nebenwirkung).
- `tests/access-matrix-ddev-smoke.sh` (selbstaufräumend) → OK.
- `tests/reconciliation-status-ddev-smoke.sh` (selbstaufräumend) → OK.
- Browser-Smoke (Parent `scripts/browser-ddev-smoke.sh`, flz-demo-eb-west,
  Flow `flzcalendar/tests/js/browser-ddev-smoke.mjs`) → STATUS 200, Flow OK.

Nicht automatisiert geprüft in diesem Lauf (manuelle Browser-Abnahme
erforderlich): die Einzelfälle A5, B7, C1 aus FLZC-STAGING-FOLLOWUP
(Filter-Overlay, Fokus/Escape, Leitungs-/Stabsschalter, bereichsabhängige
Filtersemantik) sowie FLZC-MOBILE-ACCEPTANCE (reale Smartphone-Browser) —
diese bleiben offen und sind hier als „nicht geprüft" zu werten.

## Abschlussentscheidung

| Feld | Eintrag |
|---|---|
| Anzahl erfolgreich | |
| Anzahl nicht erfolgreich | |
| Anzahl nicht geprüft | |
| Kritische Abweichungen / Ticketreferenzen | |
| Erneute Prüfung erforderlich bis | |
| Gesamtentscheidung | [ ] abgenommen [ ] mit Auflagen abgenommen [ ] nicht abgenommen |
| Begründung der Gesamtentscheidung | |
| Name / Datum | |

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get flzcalendar enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/flzcalendar/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- `tests/http-smoke.sh` (brwcheck): OK. `tests/access-http-smoke.sh` (flz-demo-eb-west, FLZC_EXPECTED="flz-demo-eb-west=true,flz-demo-eb-no=false"): OK. `tests/access-matrix-ddev-smoke.sh`: OK. `tests/admin-defaults-ddev-smoke.sh`: OK. `tests/integration-ddev-smoke.sh`: OK. `tests/reconciliation-status-ddev-smoke.sh`: OK.

In diesem Lauf behobene Befunde (separate Commits, lokal): showModal-Guard gegen InvalidStateError bei bereits offenem Dialog (flz_akut, flz_kapazitaet, brsprechstundenbuch, flzcalendar, flzrecruitment, flzroom); orgsuite-Katalog-Test; flz_prognose-Template-Parsefehler; flz_kapazitaet-Locale; flz_akut-CSS-Reihenfolge.

Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.

---

## Automatisierte Abnahme (DDEV)

Die oben aufgeführten Fälle werden – soweit automatisierbar – per DDEV abgenommen:

```bash
# im Parent-Workspace (br-nextcloud-apps), alle Apps:
bash scripts/check-manual-acceptance-ddev.sh
# nur diese App:
bash scripts/check-manual-acceptance-ddev.sh flzcalendar
```

App-spezifische Prüfschritte liegen in `tests/acceptance-ddev.cases.sh` dieser App
(`handle_case <ID> ...`, Rückgabe 0 = automatisiert bestanden, 2 = manuell).
Rein fachliche UI-/API-Flows (Anlegen/Bearbeiten/Löschen von Fachobjekten,
Berechtigungsworkflows mit mehreren Akteuren) bleiben manuelle Abnahmefälle;
der Lauf weist sie als „manuell ausstehend" aus und schlägt nur bei echten
Fehlern (FAIL) fehl. Synthetische Akzeptanz-Konten (`flz-accept-*`) werden
vor dem Lauf angelegt und danach entfernt.
