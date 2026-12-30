<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Permission;

/**
 * Kanonische Capability-Schlüssel des Kalenders. Dieselben Konstanten werden
 * vom PermissionProvider (Projektion in die Berechtigungsmatrix) und vom
 * CalendarCapabilityService (serverseitige Durchsetzung je Aktion) verwendet;
 * so greifen die in der Matrix gezeigten Berechtigungen wirklich im Runtime-Pfad.
 */
final class CalendarCapability
{
    public const READ = 'calendar.read';
    public const MEETING_SEARCH = 'calendar.meeting.search';
    public const ENTRY_MANAGE_OWN = 'calendar.entry.manage-own';
    public const ENTRY_MANAGE_PEER = 'calendar.entry.manage-peer';
    public const ENTRY_MANAGE_SUBORDINATE = 'calendar.entry.manage-subordinate';
    public const ENTRY_MANAGE_ALL = 'calendar.entry.manage-all';
    public const CONNECTOR_MANAGE_OWN = 'calendar.connector.manage-own';
    public const INTEGRATION_MANAGE_SYSTEM = 'calendar.integration.manage-system';
    public const DEMO_INSTALL = 'calendar.demo.install';

    private function __construct()
    {
    }
}
