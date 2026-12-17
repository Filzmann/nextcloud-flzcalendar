<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\CalendarSync;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use OCA\FlzCalendar\Model\CalendarEntry;
use OCA\FlzOrganization\PublicApi\V1\AbsenceInterval;
use OCP\IL10N;

/** Zweck: Serialisiert eigene persistierte FLZ-Einträge und datensparsame Urlaube als private VEVENTs. */
class ShiftCalendarEventSerializer {
    public function __construct(private IL10N $l10n) {}

    public function objectUri(CalendarEntry $entry): string {
        $this->assertPublishable($entry);
        return 'flzcalendar-' . $entry->type() . '-' . $entry->id() . '.ics';
    }

    public function serialize(CalendarEntry $entry, ?string $dateStamp = null): string {
        $this->assertPublishable($entry);
        $dateStamp ??= (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Ymd\THis\Z');
        $this->assertDateStamp($dateStamp);

        $title = $entry->title() !== '' ? $entry->title() : $this->l10n->t('Dienst');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Filzmann Nextcloud Plugins//Filzmann Kalender//DE',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:flzcalendar-' . $entry->type() . '-' . $entry->id() . '@local',
            'DTSTAMP:' . $dateStamp,
            'DTSTART:' . $this->utc($entry->start()),
            'DTEND:' . $this->utc($entry->end()),
            'SUMMARY:' . $this->text($title),
            'DESCRIPTION:' . $this->text($this->l10n->t('Automatisch aus Filzmann Kalender synchronisiert. Änderungen bitte dort vornehmen.')),
            'CLASS:PRIVATE',
            'TRANSP:OPAQUE',
            'X-FLZ-CALENDAR-SOURCE:flzcalendar',
            'X-FLZ-CALENDAR-ENTRY-ID:' . $entry->id(),
            'X-FLZ-CALENDAR-ENTRY-TYPE:' . $entry->type(),
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        return implode("\r\n", array_map($this->fold(...), $lines)) . "\r\n";
    }

    public function absenceObjectUri(AbsenceInterval $absence): string {
        return 'flzcalendar-absence-' . $this->absenceId($absence) . '.ics';
    }

    /**
     * Seam: Ueberschreibbar für Tests, um den "Provider fehlt"-Zweig zu testen.
     */
    protected function providerAvailable(): bool
    {
        return class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\AbsenceInterval');
    }

    public function serializeAbsence(AbsenceInterval $absence, ?string $dateStamp = null): string {
        // Guard: Pruefe, ob die AbsenceInterval-Klasse existiert
        // Diese Methode wird nur aufgerufen, wenn Urlaube vorhanden sind
        // und der Provider installiert ist
        if (!$this->providerAvailable()) {
            // Fallback: Gib eine leere ICs-Darstellung zurueck
            return '';
        }

        $dateStamp ??= (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Ymd\THis\Z');
        $this->assertDateStamp($dateStamp);
        $absenceId = $this->absenceId($absence);
        $planned = $absence->status() === AbsenceInterval::STATUS_PLANNED;
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Filzmann Nextcloud Plugins//Filzmann Kalender//DE',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:flzcalendar-absence-' . $absenceId . '@local',
            'DTSTAMP:' . $dateStamp,
            'DTSTART;VALUE=DATE:' . $absence->start()->format('Ymd'),
            'DTEND;VALUE=DATE:' . $absence->end()->format('Ymd'),
            'SUMMARY:' . $this->text($planned ? $this->l10n->t('Geplanter Urlaub') : $this->l10n->t('Urlaub')),
            'DESCRIPTION:' . $this->text($this->l10n->t('Automatisch aus Filzmann Kalender synchronisiert. Änderungen bitte dort vornehmen.')),
            'CLASS:PRIVATE',
            'STATUS:' . ($planned ? 'TENTATIVE' : 'CONFIRMED'),
            'TRANSP:' . ($planned ? 'TRANSPARENT' : 'OPAQUE'),
            'X-FLZ-CALENDAR-SOURCE:flzcalendar',
            'X-FLZ-CALENDAR-ABSENCE-ID:' . $absenceId,
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        return implode("\r\n", array_map($this->fold(...), $lines)) . "\r\n";
    }

    private function assertPublishable(CalendarEntry $entry): void {
        if (!in_array($entry->type(), [CalendarEntry::TYPE_SHIFT, CalendarEntry::TYPE_APPOINTMENT], true) || $entry->id() === null) {
            throw new InvalidArgumentException('Nur persistierte Dienste und Termine können veröffentlicht werden.');
        }
    }

    private function assertDateStamp(string $dateStamp): void {
        if (preg_match('/^\d{8}T\d{6}Z$/', $dateStamp) !== 1) throw new InvalidArgumentException('Der ICS-Zeitstempel ist ungültig.');
    }

    private function absenceId(AbsenceInterval $absence): string {
        return hash('sha256', implode("\0", [
            $absence->employeeUid(),
            $absence->start()->format('Y-m-d'),
            $absence->end()->format('Y-m-d'),
        ]));
    }

    private function utc(DateTimeImmutable $value): string {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }

    private function text(string $value): string {
        return str_replace(
            ["\\", "\r\n", "\r", "\n", ';', ','],
            ["\\\\", '\\n', '\\n', '\\n', '\\;', '\\,'],
            $value,
        );
    }

    /** RFC 5545: Inhaltszeilen umfassen höchstens 75 Oktette; Fortsetzungen beginnen mit einem Leerzeichen. */
    private function fold(string $line): string {
        if (strlen($line) <= 75) return $line;
        $characters = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) throw new InvalidArgumentException('Der ICS-Inhalt enthält ungültiges UTF-8.');
        $result = [];
        $current = '';
        foreach ($characters as $character) {
            if (strlen($current) + strlen($character) > 75) {
                $result[] = $current;
                $current = ' ' . $character;
                continue;
            }
            $current .= $character;
        }
        if ($current !== '') $result[] = $current;
        return implode("\r\n", $result);
    }
}
