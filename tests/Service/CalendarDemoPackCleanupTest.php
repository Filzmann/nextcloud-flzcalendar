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
    if (!interface_exists(IUser::class)) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
        }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {
            public function getGID(): string;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
        }
    }
}

namespace OCA\FlzCalendar\AppInfo {
        final class Application { public const APP_ID = 'flzcalendar'; }
}

namespace OCA\FlzCalendar\Vendor\Filzmann\Shared\Service {
    final class DemoAccountProvisioningService {
        /** @var list<array{0:string,1:array}> */
        public array $provisionCalls = [];
        /** @var list<string> */
        public array $cleanupCalls = [];
        /** @var array<string, true> */
        public array $registeredUsers = [];
        public function __construct() {}
        public function provision(string $ownerAppId, array $fixtures): array {
            $this->provisionCalls[] = [$ownerAppId, $fixtures];
            foreach ($fixtures as $fixture) $this->registeredUsers[$fixture['uid']] = true;
            return ['createdUsers' => count($fixtures), 'reusedUsers' => 0, 'createdGroups' => 0];
        }
        public function cleanup(string $ownerAppId): array {
            $this->cleanupCalls[] = $ownerAppId;
            $deleted = 0;
            foreach (array_keys($this->registeredUsers) as $uid) {
                unset($this->registeredUsers[$uid]);
                $deleted++;
            }
            return ['deletedUsers' => $deleted, 'deletedGroups' => 0, 'keptGroups' => []];
        }
    }
}

namespace OCA\FlzCalendar\Repository {
    use OCA\FlzCalendar\Model\CalendarEntry;
    final class CalendarEntryRepository {
        /** @var array<string, list<int>> actorUid => entry ids */
        public array $entriesByActor = ['demo-seed' => [1, 2, 3], 'real-user' => [9]];
        /** @var list<string> */
        public array $deletedActors = [];
        public function existsCreatedByForEmployee(string $actor, string $uid, \DateTimeImmutable $start, \DateTimeImmutable $end): bool {
            return false;
        }
        public function save(CalendarEntry $entry, string $actor): int {
            $this->entriesByActor[$actor][] = 100 + count($this->entriesByActor[$actor]);
            return end($this->entriesByActor[$actor]);
        }
        public function deleteCreatedBy(string $actorUid): int {
            $this->deletedActors[] = $actorUid;
            $count = count($this->entriesByActor[$actorUid] ?? []);
            unset($this->entriesByActor[$actorUid]);
            return $count;
        }
    }
}

namespace OCA\FlzCalendar\Service {
    final class DemoFixtureCatalog {
        public function all(): array {
            return [
                ['uid' => 'flz-demo-a', 'name' => 'Demo A (EB)', 'groups' => ['EB']],
                ['uid' => 'flz-demo-b', 'name' => 'Demo B (BL)', 'groups' => ['BL', 'Bereich-Nordost']],
            ];
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzCalendar\Repository\CalendarEntryRepository;
    use OCA\FlzCalendar\Service\CalendarDemoPackService;
    use OCA\FlzCalendar\Service\DemoFixtureCatalog;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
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

    $config = new FakeAppConfig();
    $accounts = new DemoAccountProvisioningService();
    $entries = new CalendarEntryRepository();
    $pack = new CalendarDemoPackService($accounts, $entries, new DemoFixtureCatalog(), $config);

    if (!$pack instanceof DemoContentPackInterface) {
        throw new RuntimeException('CalendarDemoPackService muss den gemeinsamen Demo-Content-Vertrag V1 implementieren.');
    }
    if ($pack->packId() !== 'flzcalendar-demo') {
        throw new RuntimeException('Die Pack-ID muss stabil "flzcalendar-demo" sein.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Ohne Installation darf der Demo-Content nicht aktiv gemeldet werden.');
    }

    $pack->setActive(true);
    if (!$pack->isActive() || $config->getValueBool('flzcalendar', 'demo_content_active', false) !== true) {
        throw new RuntimeException('setActive(true) muss den app-eigenen AppConfig-Status setzen.');
    }
    $pack->setActive(false);
    if ($pack->isActive()) {
        throw new RuntimeException('setActive(false) muss den app-eigenen AppConfig-Status zuruecksetzen.');
    }

    $installed = $pack->install();
    if (($installed['accounts']['createdUsers'] ?? 0) !== 2) {
        throw new RuntimeException('install() muss die Demokonten über die Suite-Registry provisionieren.');
    }
    if ($accounts->provisionCalls[0][0] !== 'flzcalendar-demo') {
        throw new RuntimeException('install() muss den Pack-Owner "flzcalendar-demo" verwenden.');
    }
    if (!$pack->isActive()) {
        throw new RuntimeException('Nach install() muss der Demo-Content aktiv gemeldet werden.');
    }

    $cleaned = $pack->cleanup();
    if ($entries->deletedActors !== ['demo-seed']) {
        throw new RuntimeException('cleanup() muss genau die app-eigenen Demo-Einträge (Actor "demo-seed") entfernen.');
    }
    if (($cleaned['deletedEntries'] ?? -1) !== 9) {
        throw new RuntimeException('cleanup() muss alle neun Demo-Einträge des Seeds (3 vorhandene + 6 neu angelegte) zählen.');
    }
    if ($accounts->cleanupCalls !== ['flzcalendar-demo']) {
        throw new RuntimeException('cleanup() muss DemoAccountProvisioningService::cleanup mit dem Owner-App-ID aufrufen.');
    }
    if (($cleaned['deletedUsers'] ?? 0) !== 2) {
        throw new RuntimeException('cleanup() muss die registrierten Demokonten entfernen.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Nach cleanup() darf der Demo-Content nicht mehr aktiv gemeldet werden.');
    }
    if (isset($entries->entriesByActor['real-user']) === false || $entries->entriesByActor['real-user'] !== [9]) {
        throw new RuntimeException('Fremde Kalendereinträge duerfen durch das Cleanup niemals entfernt werden.');
    }

    $again = $pack->cleanup();
    if (($again['deletedEntries'] ?? 1) !== 0 || ($again['deletedUsers'] ?? 1) !== 0) {
        throw new RuntimeException('Ein wiederholtes cleanup() muss idempotent sein und nichts weiter entfernen.');
    }
    if ($entries->entriesByActor['real-user'] !== [9] || $accounts->cleanupCalls !== ['flzcalendar-demo', 'flzcalendar-demo']) {
        throw new RuntimeException('Auch das idempotente Cleanup darf Fremddaten nicht beruehren.');
    }

    echo "CalendarDemoPackCleanupTest: OK\n";
}
