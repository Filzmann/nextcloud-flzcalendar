<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $appId, string $key, string $default = '', bool $lazy = false): string;
            public function setValueString(string $appId, string $key, string $value, bool $lazy = false, bool $sensitive = false): bool;
        }
    }
}

namespace OCA\FlzCalendar\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'flzcalendar'; }
    }
}

namespace OCA\FlzCalendar\Tests\Service {
    use OCA\FlzCalendar\Permission\CalendarPermissionSettings;
    use OCA\FlzCalendar\Service\CalendarOrganization;
    use OCA\FlzCalendar\Service\OrganizationRuntime;
    use OCA\FlzOrganization\Organization\OrganizationDefinition;
    use OCP\IAppConfig;

    final class FakeAppConfig implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = '', bool $lazy = false): string {
            return $this->values[$appId . ':' . $key] ?? $default;
        }
        public function setValueString(string $appId, string $key, string $value, bool $lazy = false, bool $sensitive = false): bool {
            $this->values[$appId . ':' . $key] = $value;
            return true;
        }
    }

    final class FakeOrganizationRuntime extends OrganizationRuntime {
        public function __construct(private ?CalendarOrganization $org) {}
        public function organization(): ?CalendarOrganization { return $this->org; }
    }

    function makeSettings(?CalendarOrganization $org = null, ?FakeAppConfig &$config = null): CalendarPermissionSettings {
        $config = new FakeAppConfig();
        return new CalendarPermissionSettings($config, new FakeOrganizationRuntime($org));
    }

    $brOrg = new CalendarOrganization(OrganizationDefinition::defaults()->toArray());
    // Die BR-Gruppe aus der Definition lesen (CI pinnt einen älteren flz_organization-Ref).
    $brGroup = $brOrg->definition()['identityGroups']['works_council_member']['groupId'];

    // 1) Raster umfasst 24 Capability-Keys (2 Typen x 3 Umfänge x 4 Aktionen).
    $all = CalendarPermissionSettings::capabilities();
    if (count($all) !== 24) throw new \RuntimeException('Es müssen genau 24 Capability-Keys definiert sein, got ' . count($all));
    foreach ([CalendarPermissionSettings::TYPE_ENTRY, CalendarPermissionSettings::TYPE_SERVICE] as $type) {
        foreach (CalendarPermissionSettings::SCOPES as $scope) {
            foreach (CalendarPermissionSettings::ACTIONS as $action) {
                $key = CalendarPermissionSettings::capabilityKey($type, $scope, $action);
                if (!CalendarPermissionSettings::isCapability($key)) throw new \RuntimeException('Key fehlt: ' . $key);
            }
        }
    }
    if (CalendarPermissionSettings::isCapability('calendar.entry.own.hack')) throw new \RuntimeException('Unbekannter Key darf nicht als Capability gelten.');

    // 2) Default mit Organigramm: BR-Gruppe (works_council_member -> Betriebsrat) hat
    //    eigene Termine/Dienste voll, Gruppen-/fremde nur lesen.
    $settings = makeSettings($brOrg);
    foreach ([CalendarPermissionSettings::TYPE_ENTRY, CalendarPermissionSettings::TYPE_SERVICE] as $type) {
        foreach (CalendarPermissionSettings::ACTIONS as $action) {
            if ($settings->groupsFor(CalendarPermissionSettings::capabilityKey($type, 'own', $action)) !== [$brGroup]) {
                throw new \RuntimeException('Default own.' . $action . ' für ' . $type . ' muss [Betriebsrat] sein.');
            }
        }
        foreach (['group', 'foreign'] as $scope) {
            if ($settings->groupsFor(CalendarPermissionSettings::capabilityKey($type, $scope, 'read')) !== [$brGroup]) {
                throw new \RuntimeException('Default ' . $scope . '.read für ' . $type . ' muss [Betriebsrat] sein.');
            }
            foreach (['write', 'edit', 'delete'] as $action) {
                if ($settings->groupsFor(CalendarPermissionSettings::capabilityKey($type, $scope, $action)) !== []) {
                    throw new \RuntimeException('Default ' . $scope . '.' . $action . ' für ' . $type . ' muss leer sein.');
                }
            }
        }
    }

    // 3) Ohne Organisationsdefinition sind die Defaults leer (Standalone).
    $standalone = makeSettings(null);
    if ($standalone->groupsFor('calendar.entry.own.write') !== []) throw new \RuntimeException('Ohne Org-Definition müssen Defaults leer sein.');

    // 4) allows(): Schnittmenge Actor-Gruppen mit Capability-Liste.
    if (!$settings->allows([$brGroup], 'calendar.entry.own.write')) throw new \RuntimeException('BR-Gruppe darf eigene Termine anlegen.');
    if (!$settings->allows(['x', $brGroup], 'calendar.service.own.delete')) throw new \RuntimeException('BR-Gruppe darf eigene Dienste löschen.');
    if ($settings->allows(['Sekretariat'], 'calendar.entry.own.write')) throw new \RuntimeException('Sekretariat darf eigene Termine nicht anlegen (Default).');
    if ($settings->allows([$brGroup], 'calendar.entry.foreign.delete')) throw new \RuntimeException('BR-Gruppe darf fremde Termine nicht löschen (Default nur lesen).');
    if (!$settings->allows([$brGroup], 'calendar.entry.foreign.read')) throw new \RuntimeException('BR-Gruppe darf fremde Termine lesen.');

    // 5) update() persistiert und groupsFor liest zurück; ungültige Keys werden abgelehnt.
    $settings->update(['calendar.entry.foreign.delete' => ['Sekretariat', 'Betriebsrat', 'Sekretariat']]);
    if ($settings->groupsFor('calendar.entry.foreign.delete') !== ['Sekretariat', 'Betriebsrat']) throw new \RuntimeException('update() muss deduplizieren und persistieren.');
    if (!$settings->allows(['Sekretariat'], 'calendar.entry.foreign.delete')) throw new \RuntimeException('Sekretariat darf nach update() fremde Termine löschen.');
    $thrown = false;
    try { $settings->update(['calendar.entry.foreign.hack' => ['x']]); } catch (\DomainException) { $thrown = true; }
    if (!$thrown) throw new \RuntimeException('Unbekannte Capability muss DomainException werfen.');

    echo "CalendarPermissionSettingsTest passed\n";
}
