<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;

final class CalendarPermissionProvider implements PermissionProvider {
    public function __construct(
        private CalendarPermissionSourceInterface $source,
        private ?CalendarPermissionSettings $settings = null,
    ) {}

    public function descriptor(): PermissionProviderDescriptor {
        return new PermissionProviderDescriptor('flzcalendar', 'Filzmann Kalender', '1.0', ['permissions']);
    }

    public function collect(): PermissionProviderResult {
        $rules = [
            $this->rule('Kalendereintrag', 'Alle Einträge', 'Ausdrücklich entschiedene app-spezifische Ausnahme für native Nextcloud-Administration', CalendarCapability::ENTRY_MANAGE_ALL, 'Alle Einträge verwalten', 'all-entries', PermissionCondition::nextcloudAdmin()),
            $this->rule('Kalenderintegration', 'Eigene externe Kalenderverbindungen', 'Nur das angemeldete Konto', CalendarCapability::CONNECTOR_MANAGE_OWN, 'Eigene Kalenderverbindungen verwalten', 'own-connectors', PermissionCondition::self()),
            $this->rule('Kalenderintegration', 'OAuth, CalDAV und Systemvorgaben', 'Technische App-Konfiguration', CalendarCapability::INTEGRATION_MANAGE_SYSTEM, 'Kalenderintegration administrieren', 'system-integration', PermissionCondition::nextcloudAdmin()),
            $this->rule('Demodaten', 'Kalender-Demo-Pack', 'Nur synthetische Demodaten', CalendarCapability::DEMO_INSTALL, 'Kalender-Demodaten installieren', 'demo-data', PermissionCondition::nextcloudAdmin()),
            $this->rule('Kalender', 'Alle Kalenderdaten', 'Native Adminausnahme für fachliche Gesamtverwaltung', CalendarCapability::READ, 'Lesen', 'all-calendars', PermissionCondition::nextcloudAdmin()),
            $this->rule('Besprechungslücken', 'Gemeinsame freie Zeiten', 'Native Adminausnahme für fachliche Gesamtverwaltung', CalendarCapability::MEETING_SEARCH, 'Besprechungslücken suchen', 'visible-calendars', PermissionCondition::nextcloudAdmin()),
        ];
        // Explizites Berechtigungsraster (app-lokal) wird auch ohne Organigramm
        // projiziert — es ist die eigenständige Quelle der Gruppen-Rechte.
        foreach ($this->gridRules() as $gridRule) {
            $rules[] = $gridRule;
        }
        $definition = $this->source->definition();
        if ($definition === null)
        {
            return new PermissionProviderResult(
                $rules,
                false,
                ['flz_organization V1 ist nicht verfügbar; Organisations- und Peerregeln fehlen.'],
            );
        }
        $organizationConditions = array_map(
            static fn(string $groupId): PermissionCondition => PermissionCondition::group($groupId),
            $definition->roleGroupIds(),
        );
        $rules[] = $this->rule('Kalendereintrag', 'Eigene Einträge', 'Selbstbezug innerhalb des Organigramms', CalendarCapability::ENTRY_MANAGE_OWN, 'Eigene Einträge verwalten', 'own-entry', PermissionCondition::all([PermissionCondition::self(), PermissionCondition::any($organizationConditions)]));

        // Lesen und Lückensuche werden nicht pro Organigrammrolle einzeln projiziert,
        // sondern einmal mit allen Rollen alternativ (any).
        if ($organizationConditions !== []) {
            $anyRoles = PermissionCondition::any($organizationConditions);
            $rules[] = $this->rule('Kalender', 'Alle Kalenderdaten', 'Mitgliedschaft in einer beliebigen Organigrammrolle', CalendarCapability::READ, 'Lesen', 'all-calendars', $anyRoles);
            $rules[] = $this->rule('Besprechungslücken', 'Gemeinsame freie Zeiten', 'Suche aus bereits sichtbaren Kalenderdaten', CalendarCapability::MEETING_SEARCH, 'Besprechungslücken suchen', 'visible-calendars', $anyRoles);
        }

        foreach ($definition->hierarchy() as $actorKey => $directTargets) {
            $actorGroup = $definition->roleGroupId((string)$actorKey);
            if ($actorGroup === null) continue;
            foreach ($directTargets as $targetKey) {
                $area = $definition->roleManagementIsAreaScoped((string)$actorKey) ? '; gemeinsamer Bürobereich erforderlich' : '';
                $rules[] = $this->rule(
                    'Kalendereintrag',
                    'Unterstellte Rolle ' . $definition->roleLabel((string)$targetKey),
                    'Direkte Organisationshierarchie' . $area,
                    CalendarCapability::ENTRY_MANAGE_SUBORDINATE,
                    'Unterstellte Einträge verwalten',
                    'target-role:' . $targetKey,
                    PermissionCondition::group($actorGroup)
                );
            }
        }
        // Peer-Rechte werden einmal konsolidiert (any über alle konfigurierten Peer-Gruppen).
        $peerGroups = array_values(array_filter(array_map('strval', $this->source->peerGroups())));
        if ($peerGroups !== []) {
            $rules[] = $this->rule('Kalendereintrag', 'Peer-Gruppe', 'Nur nicht übergeordnete Peers der konfigurierten Peer-Gruppen; BO/EB zusätzlich im gemeinsamen Bürobereich', CalendarCapability::ENTRY_MANAGE_PEER, 'Peer-Einträge verwalten', 'peer:configured', PermissionCondition::any(array_map(static fn(string $groupId): PermissionCondition => PermissionCondition::group($groupId), $peerGroups)));
        }

        return new PermissionProviderResult($rules);
    }

    /** @return list<PermissionRule> */
    private function gridRules(): array {
        if ($this->settings === null) {
            return [];
        }
        $rules = [];
        foreach ([CalendarPermissionSettings::TYPE_ENTRY => 'Kalendereintrag', CalendarPermissionSettings::TYPE_SERVICE => 'Kalenderdienst'] as $type => $typeLabel) {
            $objectWord = $type === CalendarPermissionSettings::TYPE_ENTRY ? 'Termine' : 'Dienste';
            foreach (CalendarPermissionSettings::SCOPES as $scope) {
                foreach (CalendarPermissionSettings::ACTIONS as $action) {
                    $capability = CalendarPermissionSettings::capabilityKey($type, $scope, $action);
                    $groups = $this->settings->groupsFor($capability);
                    $effect = $groups === [] ? 'deny' : 'allow';
                    $condition = $groups === []
                        ? PermissionCondition::authenticated()
                        : (count($groups) === 1
                            ? PermissionCondition::group($groups[0])
                            : PermissionCondition::any(array_map(static fn(string $g): PermissionCondition => PermissionCondition::group($g), $groups)));
                    $rules[] = new PermissionRule(
                        $typeLabel,
                        CalendarPermissionSettings::SCOPE_LABELS[$scope] . ' ' . $objectWord,
                        // Semantisch eindeutige Zeilenbeschreibung: ohne Scope+Art wären
                        // alle 24 Raster-Zeilen gleich benannt.
                        CalendarPermissionSettings::SCOPE_LABELS[$scope] . ' ' . $objectWord . ' ' . lcfirst(CalendarPermissionSettings::ACTION_LABELS[$action]) . ' — explizite Gruppen-Berechtigung (app-lokal, ergänzt die Organigramm-Logik)',
                        $capability,
                        CalendarPermissionSettings::ACTION_LABELS[$action],
                        $effect,
                        $scope,
                        $condition,
                        'flzcalendar:CalendarPermissionSettings',
                        'high'
                    );
                }
            }
        }
        return $rules;
    }

    private function rule(string $type, string $name, string $detail, string $permission, string $label, string $scope, PermissionCondition $condition): PermissionRule {
        return new PermissionRule($type, $name, $detail, $permission, $label, 'allow', $scope, $condition, 'flz_organization:OrganizationAuthorizationService', 'high');
    }
}
