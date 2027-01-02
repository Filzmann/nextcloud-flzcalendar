<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Permission;

use DomainException;
use InvalidArgumentException;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (BPM-RIGHT-CHANGE).
 *
 * Native Ablage: pro Capability (calendar.<entry|service>.<scope>.<action>) die
 * Liste der berechtigten Nextcloud-Gruppen in CalendarPermissionSettings (AppConfig).
 * grant/revoke schreibt ausschließlich diese Liste. Zeilen anderer Apps und
 * unbekannte Capability-Keys bleiben read-only bzw. werden abgelehnt.
 */
final class CalendarPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    public function __construct(
        private CalendarPermissionSettings $settings,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor('flzcalendar', 'Filzmann Kalender', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === 'flzcalendar';
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === 'flzcalendar' && CalendarPermissionSettings::isCapability($permission);
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        $this->assertSupported($appId, $permission);
        $group = trim($group);
        if ($group === '') {
            throw new InvalidArgumentException('Die Gruppe darf nicht leer sein.');
        }
        $before = $this->settings->groupsFor($permission);
        if (!in_array($group, $before, true)) {
            $this->settings->update([$permission => [...$before, $group]]);
        }
        $after = $this->settings->groupsFor($permission);

        return ['before' => $this->encode($before), 'after' => $this->encode($after)];
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        $this->assertSupported($appId, $permission);
        $before = $this->settings->groupsFor($permission);
        $remaining = array_values(array_filter($before, static fn(string $g): bool => $g !== $group));
        if (count($remaining) !== count($before)) {
            $this->settings->update([$permission => $remaining]);
        }
        $after = $this->settings->groupsFor($permission);

        return ['before' => $this->encode($before), 'after' => $this->encode($after)];
    }

    private function assertSupported(string $appId, string $permission): void
    {
        if ($appId !== 'flzcalendar' || !CalendarPermissionSettings::isCapability($permission)) {
            throw new InvalidArgumentException('Die Matrixzeile wird von flzcalendar nicht verwaltet.');
        }
    }

    /** @param list<string> $groups */
    private function encode(array $groups): string
    {
        return (string)json_encode(array_values($groups), JSON_UNESCAPED_UNICODE);
    }
}
