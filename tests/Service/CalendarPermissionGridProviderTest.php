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
namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}
namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    interface PermissionProvider { public function descriptor(): PermissionProviderDescriptor; public function collect(): PermissionProviderResult; }
    final class PermissionProviderDescriptor { public function __construct(public string $appId, public string $name, public string $version, public array $capabilities) {} }
    final class PermissionCondition {
        private function __construct(public string $operator, public ?string $groupId = null, public array $children = []) {}
        public static function group(string $id): self { return new self('group', $id); }
        public static function all(array $children): self { return new self('all', null, $children); }
        public static function any(array $children): self { return new self('any', null, $children); }
        public static function self(): self { return new self('self'); }
        public static function authenticated(): self { return new self('authenticated'); }
        public static function nextcloudAdmin(): self { return new self('nextcloud-admin'); }
        public static function temporaryAppAdminGrant(): self { return new self('app-admin-grant'); }
    }
    final class PermissionRule { public function __construct(public string $objectType, public string $objectName, public string $detail, public string $permission, public string $label, public string $effect, public string $scope, public PermissionCondition $condition, public string $source, public string $confidence) {} }
    final class PermissionProviderResult { public function __construct(public array $rules, public bool $complete = true, public array $warnings = []) {} }
}

namespace OCA\FlzCalendar\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'flzcalendar'; }
    }
}

namespace OCA\FlzCalendar\Tests\Service {
    use OCA\FlzCalendar\Permission\CalendarPermissionProvider;
    use OCA\FlzCalendar\Permission\CalendarPermissionSettings;
    use OCA\FlzCalendar\Permission\CalendarPermissionSourceInterface;
    use OCA\FlzCalendar\Service\CalendarOrganization;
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

    $source = new class implements CalendarPermissionSourceInterface {
        public function definition(): ?CalendarOrganization { return null; }
        public function peerGroups(): array { return []; }
    };
    $config = new FakeAppConfig();
    $settings = new CalendarPermissionSettings($config, null);
    // Eine Gruppe explizit freischalten, Rest bleibt Default (leer ohne Org).
    $settings->update([
        'calendar.entry.own.write' => ['Betriebsrat'],
        'calendar.service.foreign.delete' => ['Sekretariat', 'IT'],
    ]);

    $provider = new CalendarPermissionProvider($source, $settings);
    $rules = $provider->collect()->rules;
    $grid = [];
    foreach ($rules as $rule) {
        if (in_array($rule->permission, CalendarPermissionSettings::capabilities(), true)) {
            $grid[$rule->permission] = $rule;
        }
    }

    // 24 Raster-Zeilen müssen projiziert werden.
    if (count($grid) !== 24) throw new \RuntimeException('Es müssen 24 Raster-Regeln projiziert werden, got ' . count($grid));

    // allow mit einer Gruppe: Bedingung ist genau diese Gruppe, Effekt allow.
    $ownWrite = $grid['calendar.entry.own.write'] ?? null;
    if (!$ownWrite) throw new \RuntimeException('calendar.entry.own.write fehlt.');
    if ($ownWrite->effect !== 'allow' || $ownWrite->condition->operator !== 'group' || $ownWrite->condition->groupId !== 'Betriebsrat') {
        throw new \RuntimeException('own.write muss allow + group(Betriebsrat) sein.');
    }
    if ($ownWrite->objectType !== 'Kalendereintrag' || $ownWrite->objectName !== 'Eigene Termine' || $ownWrite->label !== 'Anlegen') {
        throw new \RuntimeException('Labels für own.write falsch: ' . $ownWrite->objectType . ' / ' . $ownWrite->objectName . ' / ' . $ownWrite->label);
    }

    // allow mit mehreren Gruppen: any-Bedingung.
    $svcDel = $grid['calendar.service.foreign.delete'] ?? null;
    if (!$svcDel || $svcDel->effect !== 'allow' || $svcDel->condition->operator !== 'any') throw new \RuntimeException('service.foreign.delete muss any sein.');
    if ($svcDel->objectType !== 'Kalenderdienst' || $svcDel->objectName !== 'Fremde Dienste' || $svcDel->label !== 'Löschen') {
        throw new \RuntimeException('Labels für service.foreign.delete falsch.');
    }

    // Leer: deny + authenticated.
    $foreignWrite = $grid['calendar.entry.foreign.write'] ?? null;
    if (!$foreignWrite || $foreignWrite->effect !== 'deny' || $foreignWrite->condition->operator !== 'authenticated') {
        throw new \RuntimeException('Leere Capability muss deny + authenticated sein.');
    }

    // Quelle der Raster-Regeln
    if ($ownWrite->source !== 'flzcalendar:CalendarPermissionSettings') throw new \RuntimeException('Falsche Regelquelle.');

    // Jede Raster-Zeile trägt einen semantisch eindeutigen Detailtext (Scope + Objekt + Aktion),
    // damit die 24 Zeilen in der Matrix nicht gleich benannt sind.
    $details = [];
    foreach ($grid as $cap => $rule) {
        $details[$cap] = $rule->detail;
    }
    if (count(array_unique($details)) !== 24) throw new \RuntimeException('Detailtexte der 24 Raster-Zeilen sind nicht eindeutig.');
    if ($ownWrite->detail !== 'Eigene Termine anlegen — explizite Gruppen-Berechtigung (app-lokal, ergänzt die Organigramm-Logik)') {
        throw new \RuntimeException('Detailtext von own.write ist nicht semantisch: ' . $ownWrite->detail);
    }
    if ($svcDel->detail !== 'Fremde Dienste löschen — explizite Gruppen-Berechtigung (app-lokal, ergänzt die Organigramm-Logik)') {
        throw new \RuntimeException('Detailtext von service.foreign.delete ist nicht semantisch: ' . $svcDel->detail);
    }

    echo "CalendarPermissionGridProviderTest passed\n";
}
