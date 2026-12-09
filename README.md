# Filzmann Kalender

Wochen- und monatsbasierte Dienst- und Terminplanung mit wiederkehrenden Terminen, Personensuche, Gruppenfiltern, Meetinglückensuche, Standarddienstzeiten, read-only Urlaubsmarkierungen und persönlichem Export eigener Dienste, Termine und Urlaube nach Nextcloud sowie dienst-only externe Kalender.

Die Monatsansicht stellt den vollständigen sichtbaren Monatszeitraum in einer einzigen durchgehenden Planungsmatrix dar und lässt sich wie die Wochenansicht zwischen „Tage als Zeilen“ und „Personen als Zeilen“ umschalten. Sie wiederholt keine Wochenblöcke: Die gemeinsame Tagesachse wächst je nach Ausrichtung um Zeilen oder Spalten. Vor und nach dem gewählten Monat erscheinen jeweils höchstens drei abgedunkelte Randtage; die erste und letzte sichtbare Woche dürfen dadurch unvollständig sein. Die zu den Personen gehörende erste Spalte beziehungsweise Kopfzeile bleibt beim Scrollen sichtbar. Samstag und Sonntag werden ausschließlich über ihren Wochentagsnamen gekennzeichnet. Leere Wochenend- und Feiertagstage erscheinen kompakt und erhalten bei „Tage als Spalten“ eine feste schmale Breite. Sie wechseln nur bei vorhandenen Diensten oder Terminen automatisch auf Normalgröße; ein Urlaubsmarker allein verhindert die kompakte Darstellung nicht. Die Kalendermatrix scrollt innerhalb des sichtbaren Tabellenbereichs in beide Richtungen; ihre horizontale Leiste bleibt unabhängig von der Inhaltshöhe am unteren Rand dieses Bereichs erreichbar. Der geöffnete Filter liegt als eigenes scrollbar begrenztes Panel über der Übersicht und lässt sich per Escape schließen. Bereichsfilter schneiden nur bereichsgebundene Rollen; globale Rollen bleiben sichtbar. Der Leitungs-/Stabsblock ist ohne zusätzliche Bereichsauswahl schaltbar. Gesetzliche Feiertage der organisationsweit konfigurierten Kalenderregion werden über den öffentlichen V1-Vertrag von `flz_organization` geliefert, namentlich gekennzeichnet und bleiben ohne Auswirkung auf Dienste, Termine oder Rechte. Zeitraum und Ausrichtung können zusammen mit den Filtern als persönlicher Standard gespeichert werden.

## Staging-Kompatibilität

- Nextcloud 33 bis 35
- PHP 8.3 oder neuer innerhalb des von Nextcloud 33 bis 35 unterstützten Bereichs
- Laufzeitbasis: ein kompatibles, aktiviertes
  `flz_organization` mit öffentlichem V1-Vertrag; `orgsuite` ist ab zwei
  FLZ-Fachprodukten optional aktiv
- App-ID und Installationsordner: `flzcalendar`

## Installation

Das Produktbundle `flz-product-flzcalendar-<release>.tar.gz` ist erst wieder
auslieferungsfähig, wenn sein `install.sh`
`flz_organization` in einer V1-kompatiblen Version prüft und installiert. Bis
dahin muss `flz_organization` vor Filzmann Kalender separat kompatibel
installiert und aktiviert werden. Ein fehlender, deaktivierter, inkompatibler
oder ungültiger Organisationsprovider schließt Organisationssicht und
organisationsbasierte Fachrechte kontrolliert; die ausdrücklich dokumentierte
native Kalender-Adminausnahme bleibt davon getrennt.

Filzmann Kalender funktioniert einzeln — auch installiert direkt aus dem
Nextcloud App Store ohne Begleit-Apps. Fehlende oder zu alte optionale
Provider (`flz_organization`, FlzPlaner, Filzmann Urlaubsplanung) erzeugen
keine Fehler, sondern fail-closed Standalone-Verhalten (z. B. leere
`holidayCalendars` und `planningConflictStatus: available`). Ohne Filzmann
Urlaubsplanung stehen manuelle Sperrtermine zur Verfügung; die read-only
Urlaubsmarkierungen entfallen.

Ist FlzPlaner aktiv, erscheinen belegte Assistenzschichten über den
öffentlichen V1-Konfliktvertrag von `flz_organization` als nicht bearbeitbare Sperrzeiten.
Breite Zellen zeigen `Assistenz`, schmale Zellen `AS`. Überlappende manuelle
und regelmäßige Kalenderdienste werden verhindert; ohne FlzPlaner bleibt der
Kalender unverändert eigenständig nutzbar.

Der Befehl `flzcalendar:demo:seed` ist ausschließlich für synthetische Testdaten gedacht und darf auf einem realitätsnahen Staging-System nicht ohne bewusste Entscheidung ausgeführt werden.

## Externe Kalender

Jede angemeldete Person verwaltet Kopano-, Google-, Apple- und manuelle CalDAV-Verbindungen im eigenen Tab `Einstellungen`. Filzmann Calendar erzeugt beim Anbieter einen sichtbaren Kalender mit dem administrativ konfigurierten Namen und exportiert ausschließlich Dienste. Ohne gesetzte Konfiguration bleibt `Filzmann Dienste` der Bestandsdefault. Anbieterinhalte werden nicht in Filzmann Calendar eingeblendet oder zurückimportiert.

- Nextcloud-Admins verwalten die Kopano-/CalDAV-Vorgabe und den sichtbaren Zielkalendernamen unter `Administrationseinstellungen` → `Filzmann Kalender` → `Kopano und CalDAV`. Ohne gesetzte Konfiguration bleibt die Serveradresse leer und muss bewusst eingetragen werden.
- Die Kopano-Adresse bleibt im persönlichen Verbindungsdialog änderbar. Bereits gespeicherte persönliche Serveradressen werden durch spätere Änderungen der administrativen Vorgabe nicht überschrieben.
- Vorhandene sicher erkannte app-eigene Kalender werden beim nächsten ausgehenden Abgleich auf den neuen sichtbaren Namen umbenannt. Technische Kalender-, Provider-, Objekt- und Ereigniskennungen bleiben unverändert; fremde Kalender werden nicht umbenannt.
- Der Kopano-Betreiber muss einen HTTPS-CalDAV-Endpunkt bereitstellen. HTTP 405 wird im Connector ausdrücklich als nicht freigegebener CalDAV-Zugriff erklärt; die notwendige Serverfreigabe kann nicht durch Filzmann Kalender erfolgen.
- Nextcloud-Admins können Adresse und Zugang im Filzmann-Kalender-Adminabschnitt mit einer ausschließlich lesenden CalDAV-Anfrage prüfen. Das Passwort wird weder gespeichert noch zurückgegeben; der Test legt keinen Kalender an.
- Apple und manuelles CalDAV verwenden ein Anbieter- beziehungsweise app-spezifisches Passwort.
- CalDAV-Ziele müssen HTTPS verwenden. Nextclouds HTTP-Client erzwingt zusätzlich seine serverseitige SSRF-Sperre.
- Persönliche Passwörter und Google-Tokens liegen verschlüsselt und als sensible Nextcloud-Benutzerkonfiguration vor.

Google benötigt einmalig einen systemweiten Web-OAuth-Client. Nextcloud-Admins hinterlegen ihn unter `Administrationseinstellungen` → `Filzmann Kalender` → `Google Calendar OAuth`. Die Oberfläche zeigt die installationsspezifische Redirect-URI, speichert das Secret als `lazy` und `sensitive` und gibt es nach dem Speichern nicht wieder aus.

In Google Cloud sind die Google Calendar API, ein OAuth-Zustimmungsbildschirm und ein OAuth-Client vom Typ `Webanwendung` erforderlich. Als autorisierte Redirect-URI wird exakt der Wert aus dem Filzmann-Kalender-Adminabschnitt übernommen. Technisch verwendet die App die Schlüssel `google_oauth_client_id` und `google_oauth_client_secret` sowie den eng begrenzten Scope für app-erzeugte Kalender.

Die allgemeine Form der Weiterleitungsroute lautet:

    <NEXTCLOUD-BASIS>/index.php/apps/flzcalendar/oauth/google/callback

Bei installationsweit aktivem Pretty-URL-Rewriting kann `index.php` entfallen. Maßgeblich ist ausschließlich der in der Adminoberfläche angezeigte Wert.

## Datenschutz-Auskunft

Ist `flz_data_protection` kompatibel aktiv, registriert Filzmann Kalender lazy
einen Standalone-V1-Provider für Nextcloud-Konten. Er weist subjectgebunden
eigene Dienste und Termine, bewusst gespeicherte Filterstandards,
Standard-Dienstzeiten, den explizit gespeicherten Zustand des privaten
Nextcloud-Kalenderabgleichs sowie vorhandene externe Kalenderanbieter aus.

Bei gemeinsamen Terminen werden weitere Beteiligte nur abstrakt genannt.
Ausgewählte Personen im persönlichen Filter werden ausschließlich gezählt.
Serveradressen, Kontonamen, Kalender- und Providerkennungen, Passwörter,
Tokens, OAuth-State und fremde Kalendereinträge werden weder entschlüsselt
noch ausgegeben. Der private Nextcloud-DAV-Kalender und externe Zielkalender
sind abgeleitete Kopien der führenden Filzmann-Kalenderdaten; ihre Objekte werden
nicht zusätzlich als zweite Datenquelle ausgelesen. Filzmann Kalender speichert
keine Daten in Files oder Team Folders.

Der app-eigene Processing-Katalog beschreibt Kalenderplanung, persönliche
Standards, externe Verbindungen, abgeleitete Kalenderveröffentlichungen und
historische, nicht mehr als Berechtigungsquelle verwendete Adminfreigaben über den öffentlichen V1-Vertrag des
Datenschutz-Centers. Er enthält ausschließlich Policy-Metadaten und keine
entschlüsselten Zugangsdaten oder personenbezogenen Laufzeitdatensätze.
Offene Rechtsgrundlagen, Retention-, Backup-, Restore- und
Drittlandentscheidungen bleiben als `PRIVACY-DECISION-REQUIRED` sichtbar.

## Rechte und Administration

Kalenderansicht, eigene Einträge und Meetinglückensuche stehen Personen mit einer Rolle im kanonischen Organigramm offen. Fremde Kalender dürfen direkte Vorgesetzte sowie für ihre Fachrolle freigeschaltete Kolleg*innen bearbeiten; bei BO und EB bleibt ein gemeinsamer Bürobereich erforderlich. Gemeinsame Meetings leiten ihre Rechte vollständig aus den Rechten an allen beteiligten Kalendern ab.

Als ausdrücklich dokumentierte App-Ausnahme dürfen aktuell bestätigte native Nextcloud-Admins alle Kalendereinträge verwalten und das synthetische Demo-Pack installieren. Eine temporäre app-lokale Freigabe ist dafür nicht mehr erforderlich und kann nicht mehr erteilt werden. Frühere Freigaben bleiben ausschließlich als subjectgebundene read-only Datenschutzprojektion erhalten. Technische OAuth-, CalDAV- und Kalenderdefault-Konfiguration bleibt im Nextcloud-Adminbereich; persönliche Konnektoren verwaltet jedes angemeldete Konto ausschließlich für sich selbst.

## Frontend-Unterbau

Die clientseitige Lokalisierung (`window.FlzCalendar.l10n`) und die übrigen Kategorie-A-Frontend-Module (`ApiClient`, `Model`, `Repository`, `Notice`) kommen aus dem app-lokal gebündelten `flz_shared`-Browser-Bundle unter `js/shared/` (Lock: `js/shared/flz-shared.lock.json`), geladen als `shared/l10n` bzw. `shared/*` in den Templates. Das bewahrte App-Global `window.FlzCalendar.l10n` bleibt unverändert.

## Menü und Navigation

Der `StandaloneNavigationListener` (Order 80) registriert den Eintrag „Kalender“, wenn OrgSuite nicht aktiv ist oder der öffentliche `SuiteMenuCapability`-Vertrag (orgsuite, Simon 2026-12-01) `menu_enabled === false` oder eine `menu_apps`-FLZ-Liste ohne `flzcalendar` meldet (Fallback gegen stilles Verschwinden). Gelesen wird der Vertrag ausschließlich über das zentrale Modul `SuiteNavigation` aus dem app-lokalen Vendor-Bundle `flz_shared` 0.5.0 (`SuiteMenuReader` auf der öffentlichen `ICapabilitiesManager`-API); private Nextcloud-APIs werden nicht verwendet. Navigation erteilt keine Rechte.

## Roadmap

Geplante Erweiterungen und offene Produktentscheidungen stehen in der [Roadmap](ROADMAP.md).

Für die fachliche Prüfung auf Staging steht ein ausfüllbares [manuelles Abnahmeformular](docs/manual-acceptance.md) bereit. Zugangsdaten, Tokens und personenbezogene Echtdaten werden darin nicht dokumentiert.

Installations-, Betriebs- und Abnahmeunterlagen stehen im öffentlichen [Filzmann Nextcloud Plugins-Projekt](https://github.com/Filzmann/flz-full-suite).

## Dokumentation

- [Architektur](docs/architecture.md)
- [Lokalisierungsinventar](docs/l10n-inventory.md)
- [Manuelle Abnahme](docs/manual-acceptance.md)
- [Handbuch](docs/manual/HANDBUCH.md)
- [Roadmap](ROADMAP.md)
- [Changelog](CHANGELOG.md)
- [Arbeitsregeln](AGENTS.md)
