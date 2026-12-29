<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Service;

use DateTimeImmutable;
use OCA\FlzCalendar\Repository\CalendarEntryRepository;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient;

/**
 * Mitloggen von Terminblockierungen (MeetingService::block) an DPA-AS mit
 * Merkmal „D“ in flz_calendar_dpa_log. Fail-closed: ohne flz_dpa bzw. ohne
 * erkanntes D-Merkmal wird nichts geschrieben (Standalone bleibt der Log leer).
 */
final class DpaOfferLogger
{
    public function __construct(
        private readonly DpaDMarkClient $dMark,
        private readonly CalendarEntryRepository $entries,
        private readonly CapacityQueryClient $capacityCheck,
    )
    {
    }

    /** Terminblockierung (Schichtangebot) für eine D-markierte Assistenz. */
    public function logBlock(string $meetingUid, string $employeeUid, DateTimeImmutable $start, DateTimeImmutable $end, string $actorUid): void
    {
        if (!$this->dMark->isDMarked($employeeUid))
        {
            return;
        }
        // Korrelation mit den deklarierten Arbeitskapazitäten (flz_kapazitaet V1, fail-closed).
        $capacityCheck = $this->capacityCheck->check($employeeUid, $start, $end);
        $now = new DateTimeImmutable();
        $this->entries->addDpaLog([
            'meeting_uid' => $meetingUid,
            'employee_uid' => $employeeUid,
            'kind' => 'offer',
            'channel' => 'calendar',
            'outcome' => null,
            'blocked_start' => $start->format(DATE_ATOM),
            'actor_uid' => $actorUid,
            'occurred_at' => $now->format(DATE_ATOM),
            'created_at' => $now->format(DATE_ATOM),
            'capacity_check' => $capacityCheck,
            'capacity_hundredths' => $this->dMark->capacityFor($employeeUid),
        ]);
    }
}
