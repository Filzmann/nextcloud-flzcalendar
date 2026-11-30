<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Service;

use DateTimeImmutable;
use OCA\FlzOrganization\PublicApi\V1\AbsenceEmployeeDiscoveryEvent;
use OCA\FlzOrganization\PublicApi\V1\AbsenceInterval;
use OCA\FlzOrganization\PublicApi\V1\AbsenceQueryEvent;
use OCP\EventDispatcher\IEventDispatcher;

/** Zweck: Kapselt die optionale read-only Abwesenheitsabfrage hinter dem neutralen öffentlichen V1-Event. */
final class AbsenceService {
    public function __construct(private IEventDispatcher $events) {}

    /** @return list<string> */
    public function discover(DateTimeImmutable $start, DateTimeImmutable $end): array {
        // Guard: Pruefe, ob die Provider-Klassen existieren
        // Standalone-Verhalten: wenn Provider fehlt, zurueckgeben leere Liste
        if (!class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\AbsenceEmployeeDiscoveryEvent')) {
            return [];
        }

        $event = new AbsenceEmployeeDiscoveryEvent($start, $end);
        $this->events->dispatchTyped($event);

        return $event->employeeUids();
    }

    /** @return list<AbsenceInterval> */
    public function query(DateTimeImmutable $start, DateTimeImmutable $end, array $employeeUids): array {
        // Guard: Pruefe, ob die Provider-Klassen existieren
        if (!class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\AbsenceQueryEvent')
            || !class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\AbsenceInterval')) {
            return [];
        }

        $event = new AbsenceQueryEvent($start, $end, $employeeUids);
        $this->events->dispatchTyped($event);

        return $event->absences();
    }

    public function assertShiftWritable(string $employeeUid, DateTimeImmutable $start, DateTimeImmutable $end): void {
        foreach ($this->query($start, $end, [$employeeUid]) as $absence) {
            if ($absence->overlaps($start, $end)) {
                throw new \InvalidArgumentException('Urlaub blockiert Dienste in diesem Zeitraum.');
            }
        }
    }
}
