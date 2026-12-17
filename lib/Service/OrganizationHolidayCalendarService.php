<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Service;

use RuntimeException;

/**
 * Read-only holiday projection from the public flz_organization V1 contract.
 */
final class OrganizationHolidayCalendarService
{
    public function __construct(private OrganizationRuntime $organization)
    {
    }

    /**
     * Standalone-faehig: Liefert null statt zu werfen, wenn der Provider fehlt oder
     * kein Ferienkalender-Snapshot verfuegbar ist.
     */
    public function tryForYear(int $year): ?object
    {
        return $this->organization->holidayCalendar($year);
    }

    /**
     * Returns the timezone for the organization.
     * 
     * @return string The IANA timezone identifier
     */
    public function timezone(): string {
        $context = $this->organization->calendarContext();
        if ($context === null)
        {
            throw new RuntimeException('Der Organisations-Kalenderkontext ist nicht verfügbar.');
        }
        return $context->timezone();
    }
}
