<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $app, string $key, string $default = ''): string;
            public function setValueString(string $app, string $key, string $value): void;
            public function deleteKey(string $app, string $key): void;
            public function getValueBool(string $app, string $key, bool $default = false): bool;
            public function setValueBool(string $app, string $key, bool $value): void;
        }
    }
}

namespace OCA\FlzCalendar\AppInfo {
    final class Application { public const APP_ID = 'flzcalendar'; }
}

namespace OCA\FlzCalendar\Vendor\Filzmann\Shared\Service {
    final class DemoAccountProvisioningService {
        public array $calls = [];
        public function provision(string $pack, array $fixtures): array {
            $this->calls[] = [$pack, $fixtures];
            return ['createdUsers' => 1, 'reusedUsers' => 1, 'createdGroups' => 2];
        }
        public function cleanup(string $ownerAppId): array {
            return ['deletedUsers' => 0, 'deletedGroups' => 0, 'keptGroups' => []];
        }
    }
}

namespace OCA\FlzCalendar\Repository {
    use OCA\FlzCalendar\Model\CalendarEntry;
    final class CalendarEntryRepository {
        public array $saved = [];
        public array $existing = ['demo-a' => true];
        public function existsCreatedByForEmployee(string $actor, string $uid, \DateTimeImmutable $start, \DateTimeImmutable $end): bool {
            if ($actor !== 'demo-seed' || $end <= $start) throw new \RuntimeException('Ungültiger Demo-Zeitraum.');
            return $this->existing[$uid] ?? false;
        }
        public function save(CalendarEntry $entry, string $actor): int {
            $this->saved[] = [$entry, $actor];
            return 100 + count($this->saved);
        }
        public function deleteCreatedBy(string $actorUid): int {
            if ($actorUid !== 'demo-seed') throw new \RuntimeException('Nur der Demo-Seed-Actor darf bereinigt werden.');
            return 3;
        }
    }
}

namespace OCA\FlzCalendar\Service {
    final class DemoFixtureCatalog {
        public function all(): array {
            return [
                ['uid' => 'demo-a', 'name' => 'Demo A', 'groups' => ['role-a']],
                ['uid' => 'demo-b', 'name' => 'Demo B', 'groups' => ['role-b', 'area-b']],
            ];
        }
    }
}

namespace {

    use OCA\FlzCalendar\Repository\CalendarEntryRepository;
    use OCA\FlzCalendar\Service\CalendarDemoPackService;
    use OCA\FlzCalendar\Service\DemoFixtureCatalog;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\IAppConfig;

    final class FakeAppConfig implements IAppConfig {
        /** @var array<string, array<string, mixed>> */
        public array $values = [];
        public function getValueString(string $app, string $key, string $default = ''): string {
            return (string)($this->values[$app][$key] ?? $default);
        }
        public function setValueString(string $app, string $key, string $value): void {
            $this->values[$app][$key] = $value;
        }
        public function deleteKey(string $app, string $key): void {
            unset($this->values[$app][$key]);
        }
        public function getValueBool(string $app, string $key, bool $default = false): bool {
            return (bool)($this->values[$app][$key] ?? $default);
        }
        public function setValueBool(string $app, string $key, bool $value): void {
            $this->values[$app][$key] = $value;
        }
    }

    $accounts = new DemoAccountProvisioningService();
    $entries = new CalendarEntryRepository();
    $config = new FakeAppConfig();
    $pack = new CalendarDemoPackService($accounts, $entries, new DemoFixtureCatalog(), $config);
    if ($pack->isActive()) throw new RuntimeException('Ohne Installation darf der Demo-Content nicht aktiv gemeldet werden.');
    $result = $pack->install();

    if ($accounts->calls !== [[
        'flzcalendar-demo',
        [
            ['uid' => 'demo-a', 'displayName' => 'Demo A', 'groups' => ['role-a']],
            ['uid' => 'demo-b', 'displayName' => 'Demo B', 'groups' => ['role-b', 'area-b']],
        ],
    ]]) {
        throw new RuntimeException('Demo-Preflight erhält nicht ausschließlich neutrale Konten und Gruppen.');
    }
    if ($result !== [
        'accounts' => ['createdUsers' => 1, 'reusedUsers' => 1, 'createdGroups' => 2],
        'createdCalendars' => 1,
        'skippedCalendars' => 1,
    ]) {
        throw new RuntimeException('Demo-Pack zählt neue und vorhandene Kalender nicht idempotent.');
    }
    if (count($entries->saved) !== 3 || array_unique(array_column($entries->saved, 1)) !== ['demo-seed']) {
        throw new RuntimeException('Demo-Pack erzeugt nicht genau Dienst, internen Termin und Sperrtermin.');
    }
    [$shift, $inside, $blocked] = array_column($entries->saved, 0);
    if ($shift->type() !== 'shift' || $inside->type() !== 'appointment' || $blocked->type() !== 'appointment'
        || $inside->parentEntryId() !== 101 || $blocked->parentEntryId() !== null
        || $shift->end()->getTimestamp() - $shift->start()->getTimestamp() !== 8 * 3600
        || $inside->title() !== 'Neutraler Teamtermin' || $blocked->title() !== 'Neutraler Sperrtermin') {
        throw new RuntimeException('Synthetische Demo-Kalendereinträge verletzen Typ-, Zuordnungs- oder Zeitvertrag.');
    }
    if (!$pack->isActive()) {
        throw new RuntimeException('Nach install() muss der Demo-Content aktiv gemeldet werden.');
    }
    $cleaned = $pack->cleanup();
    if (($cleaned['deletedEntries'] ?? -1) !== 3 || $pack->isActive()) {
        throw new RuntimeException('cleanup() muss die Demo-Einträge entfernen und den Status deaktivieren.');
    }

    echo "CalendarDemoPackServiceExecutionTest: OK\n";
}
