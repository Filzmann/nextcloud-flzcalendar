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

    /**
     * Aktionsspezifische Prüfung: Organigramm-Logik (canManage) ODER explizites
     * app-lokales Raster (calendar.<entry|service>.<scope>.<action>). $entryType
     * ist der Modelltyp (shift = Dienst, appointment = Termin).
     */
    public function canCreateEntry(string $targetUid, string $entryType = 'appointment'): bool
    {
        return $this->access->canManage($targetUid) || $this->access->gridAllows($targetUid, $entryType, 'write');
    }

    public function canEditEntry(string $targetUid, string $entryType = 'appointment'): bool
    {
        return $this->access->canManage($targetUid) || $this->access->gridAllows($targetUid, $entryType, 'edit');
    }

    public function canDeleteEntry(string $targetUid, string $entryType = 'appointment'): bool
    {
        return $this->access->canManage($targetUid) || $this->access->gridAllows($targetUid, $entryType, 'delete');
    }

    public function canReadEntry(string $targetUid, string $entryType = 'appointment'): bool
    {
        return $this->access->canView() || $this->access->gridAllows($targetUid, $entryType, 'read');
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
