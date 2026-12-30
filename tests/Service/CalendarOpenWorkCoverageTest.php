<?php

declare(strict_types=1);

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) { interface IAppManager { public function isEnabledForUser($appId, $user = null); } }
}

namespace OCP {
    if (!interface_exists(IServerContainer::class)) { interface IServerContainer { public function get(string $class); } }
    if (!interface_exists(IConfig::class)) { interface IConfig { public function getSystemValueString(string $key, string $default = ''); } }
    if (!interface_exists(IUser::class)) { interface IUser {} }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IUserManager::class)) { interface IUserManager { public function get(string $uid): ?IUser; } }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager {} }
    if (!interface_exists(IL10N::class)) { interface IL10N { public function t(string $text, array $parameters = []): string; } }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(object $event): void; } }
}

namespace OCA\FlzCalendar\Repository {
    if (!class_exists(CalendarEntryRepository::class)) {
        class CalendarEntryRepository {
            public array $dpaLog = [];
            public function addDpaLog(array $row): void { $this->dpaLog[] = $row; }
        }
    }
}

namespace {
    require_once __DIR__ . '/../bootstrap.php';

    use OCA\FlzCalendar\Permission\CalendarCapabilityService;
    use OCA\FlzCalendar\Repository\CalendarEntryRepository;
    use OCA\FlzCalendar\Service\CalendarAccessService;
    use OCA\FlzCalendar\Service\DpaOfferLogger;
    use OCA\FlzCalendar\Service\OrganizationRuntime;
    use OCA\FlzCalendar\Service\SuiteViewProvider;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient;
    use OCA\FlzDpa\PublicApi\V1\DpaDMarkProvider;

    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    // --- DpaOfferLogger: nicht markierte AS wird nicht geloggt, markierte mit Kapazitätsdaten.
    $appManager = static function (bool $enabled): \OCP\App\IAppManager {
        return new class($enabled) implements \OCP\App\IAppManager {
            public function __construct(private bool $enabled) {}
            public function isEnabledForUser($appId, $user = null) { return $this->enabled && $appId === 'flz_dpa'; }
        };
    };
    $container = static function (array $uids): \OCP\IServerContainer {
        return new class($uids) implements \OCP\IServerContainer {
            public function __construct(private array $uids) {}
            public function get(string $class) {
                if ($class !== DpaDMarkProvider::class) throw new RuntimeException('Unbekannte Klasse: ' . $class);
                return new DpaDMarkProvider(['contract' => 'dpa-d-marked', 'version' => '1.0', 'uids' => $this->uids, 'capacities' => ['as-d' => 4000]]);
            }
        };
    };
    $dmark = static fn (bool $enabled, array $uids): DpaDMarkClient => new DpaDMarkClient($appManager($enabled), $container($uids));
    $config = new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'timezone' ? 'UTC' : $default; }
    };
    $dispatcher = new class implements \OCP\EventDispatcher\IEventDispatcher {
        public function dispatchTyped(object $event): void {}
    };
    $capacity = new CapacityQueryClient($dispatcher, $config);

    $entries = new CalendarEntryRepository();
    $logger = new DpaOfferLogger($dmark(true, ['as-d']), $entries, $capacity);
    $start = new DateTimeImmutable('2030-06-03T08:00:00+02:00');
    $end = new DateTimeImmutable('2030-06-03T20:00:00+02:00');
    $logger->logBlock('meeting-1', 'as-other', $start, $end, 'actor-1');
    $assertSame(0, count($entries->dpaLog), 'Nicht D-markierte AS darf nicht geloggt werden.');
    $logger->logBlock('meeting-1', 'as-d', $start, $end, 'actor-1');
    $assertSame(1, count($entries->dpaLog), 'D-markierte AS muss geloggt werden.');
    $assertSame('offer', $entries->dpaLog[0]['kind'], 'Blockierung wird als offer geloggt.');
    $assertSame('calendar', $entries->dpaLog[0]['channel'], 'Kanal calendar muss im Log stehen.');
    $assertSame(4000, $entries->dpaLog[0]['capacity_hundredths'], 'Deklarierte Absicherung muss im Log stehen.');
    $assertSame('outside', $entries->dpaLog[0]['capacity_check'], 'Ohne Kapazitätsmeldung muss outside geloggt werden.');

    // --- CalendarAccessService + CalendarCapabilityService: Standalone-Pfade.
    $user = new class implements \OCP\IUser {
        public function getUID(): string { return 'user-1'; }
    };
    $session = new class($user) implements \OCP\IUserSession {
        public function __construct(private \OCP\IUser $u) {}
        public function getUser(): ?\OCP\IUser { return $this->u; }
    };
    $users = new class($user) implements \OCP\IUserManager {
        public function __construct(private \OCP\IUser $u) {}
        public function get(string $uid): ?\OCP\IUser { return $uid === $this->u->getUID() ? $this->u : null; }
    };
    $groups = new class implements \OCP\IGroupManager {
        public function isAdmin(string $uid): bool { return false; }
        public function getUserGroupIds($user): array { return ['admin']; }
        public function get(string $gid) { return null; }
    };
    $orgRuntime = new class extends OrganizationRuntime {
        public function __construct() {}
        public function organization(): ?\OCA\FlzCalendar\Service\CalendarOrganization { return null; }
    };
    $mk = static fn (string $class) => (new ReflectionClass($class))->newInstanceWithoutConstructor();
    $access = new CalendarAccessService($groups, $session, $users, $mk(\OCA\FlzCalendar\Service\CalendarGroupProfile::class), $orgRuntime, $mk(\OCA\FlzCalendar\Service\CalendarOnboardingService::class));
    $cap = new CalendarCapabilityService($access);
    $assertSame(true, $cap->canRead(), 'Eingeloggter Standalone-Nutzer darf lesen.');
    $assertSame(true, $cap->canSearchMeetings(), 'Eingeloggter Standalone-Nutzer darf Meetinglücken suchen.');
    $assertSame(true, $cap->canManageEntry('user-1'), 'Eigene Einträge sind verwaltbar.');
    $assertSame(false, $cap->canManageEntry('someone-else'), 'Fremde Einträge sind im Standalone nicht verwaltbar.');
    $assertSame(false, $cap->canManageAllEntries(), 'Nicht-Admin darf nicht alle Einträge verwalten.');
    $assertSame(true, $cap->canManageOwnConnectors(), 'Eingeloggter Nutzer darf eigene Verbindungen verwalten.');
    $assertSame(false, $cap->canManageSystemIntegration(), 'Nicht-Admin darf Integration nicht administrieren.');
    $assertSame(false, $cap->canInstallDemo(), 'Nicht-Admin darf Demo nicht installieren.');

    // --- SuiteViewProvider: sichtbar mit/ohne Controls, nicht sichtbar.
    $l10n = new class implements \OCP\IL10N {
        public function t(string $text, array $parameters = []): string { return $text; }
    };
    $provider = new SuiteViewProvider($access, $l10n);
    $view = $provider($user, true);
    $assertSame(true, $view['visible'], 'Sichtbarkeit muss durchgereicht werden.');
    $assertSame(false, $view['complete'], 'Sichtbarer Nutzer ist complete=false.');
    $assertSame(2, count($view['sections']), 'Mit Controls müssen zwei Sektionen erscheinen.');
    $viewNoControls = $provider($user, false);
    $assertSame([], $viewNoControls['sections'], 'Ohne Controls keine Sektionen.');

    echo "CalendarOpenWorkCoverageTest: OK\n";
}
