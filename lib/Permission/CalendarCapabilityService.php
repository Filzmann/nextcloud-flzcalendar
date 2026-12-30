<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Permission;

use OCA\FlzCalendar\Service\CalendarAccessService;

/**
 * Serverseitige Durchsetzung der Kalender-Capabilities. Kapselt die
 * org-basierte Prüfung aus CalendarAccessService je Aktion: lesen und
 * Besprechungslücken suchen (read/meeting.search), Kalendereinträge verwalten
 * (manage-own/-peer/-subordinate; manage-all für native Admins), eigene
 * externe Kalenderverbindungen (connector.manage-own) sowie systemische
 * Integration und Demo-Installation (nur native Admins).
 */
final class CalendarCapabilityService
{
    public function __construct(private CalendarAccessService $access)
    {
    }

    /** Lesen aller sichtbaren Kalenderdaten (calendar.read). */
    public function canRead(): bool
    {
        return $this->access->canView();
    }

    /** Besprechungslücken aus sichtbaren Kalenderdaten suchen (calendar.meeting.search). */
    public function canSearchMeetings(): bool
    {
        return $this->access->canView();
    }

    /** Kalendereintrag eines Mitarbeiters verwalten (manage-own/-peer/-subordinate). */
    public function canManageEntry(string $employeeUid): bool
    {
        return $this->access->canManage($employeeUid);
    }

    /** Alle Einträge verwalten — native Nextcloud-Administration (calendar.entry.manage-all). */
    public function canManageAllEntries(): bool
    {
        return $this->access->isAdminUser();
    }

    /** Eigene externe Kalenderverbindungen verwalten (calendar.connector.manage-own). */
    public function canManageOwnConnectors(): bool
    {
        return $this->access->currentUser() !== null;
    }

    /** Systemische Kalenderintegration administrieren (calendar.integration.manage-system). */
    public function canManageSystemIntegration(): bool
    {
        return $this->access->isAdminUser();
    }

    /** Kalender-Demodaten installieren (calendar.demo.install). */
    public function canInstallDemo(): bool
    {
        return $this->access->isAdminUser();
    }
}
