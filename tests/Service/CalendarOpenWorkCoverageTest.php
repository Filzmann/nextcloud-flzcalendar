<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IUser::class)) { interface IUser {} }
    if (!interface_exists(IUserSession::class)) { interface IUserSession { public function getUser(): ?IUser; } }
    if (!interface_exists(IUserManager::class)) { interface IUserManager { public function get(string $uid): ?IUser; } }
    if (!interface_exists(IGroupManager::class)) { interface IGroupManager {} }
    if (!interface_exists(IL10N::class)) { interface IL10N { public function t(string $text, array $parameters = []): string; } }
}

namespace {
    require_once __DIR__ . '/../bootstrap.php';

    use OCA\FlzCalendar\Permission\CalendarCapabilityService;
    use OCA\FlzCalendar\Service\CalendarAccessService;
    use OCA\FlzCalendar\Service\OrganizationRuntime;
    use OCA\FlzCalendar\Service\SuiteViewProvider;

    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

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

    // --- SuiteViewProvider: sichtbar mit/ohne Controls.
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
