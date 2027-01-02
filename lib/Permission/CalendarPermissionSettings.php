<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Permission;

use DomainException;
use OCA\FlzCalendar\AppInfo\Application;
use OCA\FlzCalendar\Service\OrganizationRuntime;
use OCP\IAppConfig;

/**
 * App-lokale Gruppen-Berechtigungen des Kalenders (Ergaenzung zur Organigramm-Logik).
 *
 * Raster: Objekttyp (Termin = entry, Dienst = service) x Umfang (own/group/foreign)
 * x Aktion (read/write/edit/delete) = 24 Capability-Keys. Pro Key wird die Liste der
 * Nextcloud-Gruppen in AppConfig gespeichert (permission_groups_*). Die Matrix zeigt
 * diese Regeln und schreibt ueber den CalendarPermissionChangeHandler hierher.
 *
 * Default: Die BR-Gruppe erhaelt volle Rechte auf eigene Termine/Dienste und nur
 * Leserechte auf Gruppen-/fremde Termine/Dienste (ueber die Organigramm-Rolle
 * works_council_member aufgeloest; ohne Organisationsdefinition bleiben die
 * Defaults leer).
 */
final class CalendarPermissionSettings {
    public const TYPE_ENTRY = 'entry';
    public const TYPE_SERVICE = 'service';

    public const SCOPES = ['own', 'group', 'foreign'];
    public const ACTIONS = ['read', 'write', 'edit', 'delete'];

    public const ACTION_LABELS = [
        'read' => 'Lesen',
        'write' => 'Anlegen',
        'edit' => 'Bearbeiten',
        'delete' => 'Löschen',
    ];

    public const SCOPE_LABELS = [
        'own' => 'Eigene',
        'group' => 'Gruppen-',
        'foreign' => 'Fremde',
    ];

    public function __construct(
        private IAppConfig $config,
        private ?OrganizationRuntime $organization = null,
    ) {
    }

    /** @return list<string> alle 24 Capability-Keys */
    public static function capabilities(): array {
        $keys = [];
        foreach ([self::TYPE_ENTRY, self::TYPE_SERVICE] as $type) {
            foreach (self::SCOPES as $scope) {
                foreach (self::ACTIONS as $action) {
                    $keys[] = self::capabilityKey($type, $scope, $action);
                }
            }
        }
        return $keys;
    }

    public static function capabilityKey(string $type, string $scope, string $action): string {
        return 'calendar.' . $type . '.' . $scope . '.' . $action;
    }

    public static function isCapability(string $capability): bool {
        return in_array($capability, self::capabilities(), true);
    }

    /** @return list<string> */
    public function groupsFor(string $capability): array {
        $key = $this->configKeyFor($capability);
        if ($key === null) {
            return [];
        }
        $stored = $this->config->getValueString(
            Application::APP_ID,
            $key,
            self::encode($this->defaultsFor($capability)),
        );
        return $this->decode($stored);
    }

    /** Darf mindestens eine der Actor-Gruppen diese Capability ausueben? */
    public function allows(array $actorGroups, string $capability): bool {
        $granted = $this->groupsFor($capability);
        foreach ($actorGroups as $group) {
            if (in_array((string)$group, $granted, true)) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string,list<string>> */
    public function current(): array {
        $result = [];
        foreach (self::capabilities() as $capability) {
            $result[$capability] = $this->groupsFor($capability);
        }
        return $result;
    }

    /** @param array<string,mixed> $assignments @return array<string,list<string>> */
    public function update(array $assignments): array {
        $validated = [];
        foreach ($assignments as $capability => $groups) {
            $key = $this->configKeyFor((string)$capability);
            if ($key === null || !is_array($groups) || !array_is_list($groups)) {
                throw new DomainException('Die Berechtigungszuordnung enthält einen unbekannten oder ungültigen Eintrag.');
            }
            $validated[$key] = array_values(array_unique(array_map('strval', $groups)));
        }
        foreach ($validated as $key => $groups) {
            $this->config->setValueString(Application::APP_ID, $key, self::encode($groups));
        }
        return $this->current();
    }

    private function configKeyFor(string $capability): ?string {
        if (!self::isCapability($capability)) {
            return null;
        }
        // calendar.entry.own.read -> permission_groups_entry_own_read
        return 'permission_groups_' . str_replace('.', '_', substr($capability, strlen('calendar.')));
    }

    /** @return list<string> Default-Gruppen je Capability (BR-Rolle, falls aufloesbar). */
    private function defaultsFor(string $capability): array {
        $br = $this->brGroupIds();
        if ($br === []) {
            return [];
        }
        $parts = explode('.', $capability); // calendar.<type>.<scope>.<action>
        $scope = $parts[2] ?? '';
        $action = $parts[3] ?? '';
        if ($scope === 'own') {
            return $br;
        }
        return $action === 'read' ? $br : [];
    }

    /** @return list<string> */
    private function brGroupIds(): array {
        $org = $this->organization?->organization();
        if ($org === null) {
            return [];
        }
        $identityGroups = $org->definition()['identityGroups'] ?? [];
        $groupId = $identityGroups['works_council_member']['groupId'] ?? null;
        return is_string($groupId) && $groupId !== '' ? [$groupId] : [];
    }

    /** @param list<string> $groups */
    private static function encode(array $groups): string {
        return (string)json_encode(array_values($groups), JSON_UNESCAPED_UNICODE);
    }

    /** @return list<string> */
    private function decode(string $raw): array {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_values(array_filter(array_map('strval', $decoded), static fn(string $g): bool => $g !== ''));
    }
}
