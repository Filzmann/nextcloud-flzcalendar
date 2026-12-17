<?php

declare(strict_types=1);

namespace OCP {
    interface IRequest { public function getParam(string $key, $default = null); }
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IUser {
        public function getUID(): string;
        public function getDisplayName(): string;
    }
    interface IGroup {
        public function getGID(): string;
        public function getDisplayName(): string;
        public function getUsers(): array;
    }
    interface IGroupManager {
        public function get(string $gid): ?IGroup;
        public function search(string $search): array;
        public function isAdmin(string $uid): bool;
        public function getUserGroupIds($user): array;
    }
    interface IUserManager {
        public function get(string $uid): ?IUser;
    }
    interface IUserSession {
        public function getUser(): ?IUser;
    }
    interface IL10N { public function t(string $text, array $parameters = []): string; }
}
namespace OCP\AppFramework {
    class Controller { protected \OCP\IRequest $request; public function __construct(string $appName, \OCP\IRequest $request) { $this->request = $request; } }
    class Http {
        public const STATUS_BAD_REQUEST = 400;
        public const STATUS_FORBIDDEN = 403;
    }
}
namespace OCP\AppFramework\Http {
    class JSONResponse {
        public function __construct(private array $data = [], private int $status = 200) {}
        public function getData(): array { return $this->data; }
        public function getStatus(): int { return $this->status; }
    }
}
namespace Psr\Log { interface LoggerInterface { public function error(string|\Stringable $message, array $context = []): void; public function warning(string|\Stringable $message, array $context = []): void; } }
namespace OCA\FlzCalendar\AppInfo { final class Application { public const APP_ID = 'flzcalendar'; } }

namespace OCA\FlzCalendar\Service {
    /** Stub: Organisation absent (Standalone) oder vorhanden. */
    class OrganizationRuntime {
        public ?object $definition = null;
        public function organization(): ?object { return $this->definition; }
        public function canManage(string $a, array $ag, string $t, array $tg): bool { return false; }
    }
}

namespace {
    use OCA\FlzCalendar\Controller\OnboardingAdminController;
    use OCA\FlzCalendar\Http\LocalizedErrorResponseFactory;
    use OCA\FlzCalendar\Service\CalendarAccessService;
    use OCA\FlzCalendar\Service\CalendarGroupProfile;
    use OCA\FlzCalendar\Service\CalendarOnboardingService;
    use OCA\FlzCalendar\Service\CalendarSettingsService;
    use OCA\FlzCalendar\Service\OrganizationRuntime;

    require_once dirname(__DIR__) . '/bootstrap.php';

    function onboardingUser(string $uid): \OCP\IUser {
        return new class($uid) implements \OCP\IUser {
            public function __construct(private string $uid) {}
            public function getUID(): string { return $this->uid; }
            public function getDisplayName(): string { return strtoupper($this->uid); }
        };
    }

    function onboardingGroup(string $gid, array $users): \OCP\IGroup {
        return new class($gid, $users) implements \OCP\IGroup {
            public function __construct(private string $gid, private array $users) {}
            public function getGID(): string { return $this->gid; }
            public function getDisplayName(): string { return $this->gid; }
            public function getUsers(): array { return $this->users; }
        };
    }

    final class FakeAppConfig implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default): string {
            return $this->values[$appId . '/' . $key] ?? $default;
        }
        public function setValueString(string $appId, string $key, string $value): void {
            $this->values[$appId . '/' . $key] = $value;
        }
    }

    final class FakeGroupManager implements \OCP\IGroupManager {
        /** @param array<string,\OCP\IGroup> $groups @param array<string,list<string>> $membership */
        public function __construct(private array $groups, private array $admins = ['admin'], private array $membership = []) {}
        public function get(string $gid): ?\OCP\IGroup { return $this->groups[$gid] ?? null; }
        public function search(string $search): array { return array_values($this->groups); }
        public function isAdmin(string $uid): bool { return in_array($uid, $this->admins, true); }
        public function getUserGroupIds($user): array { return $user === null ? [] : ($this->membership[$user->getUID()] ?? ['other']); }
    }

    final class FakeUserManager implements \OCP\IUserManager {
        public function __construct(private array $users) {}
        public function get(string $uid): ?\OCP\IUser { return $this->users[$uid] ?? null; }
        public function search(string $pattern, ?int $limit = null, ?int $offset = null): array { return array_values($this->users); }
    }

    final class FakeUserSession implements \OCP\IUserSession {
        public ?\OCP\IUser $user = null;
        public function getUser(): ?\OCP\IUser { return $this->user; }
    }

    $adminUser = onboardingUser('admin');
    $pfkUser = onboardingUser('pfk-1');
    $strangerUser = onboardingUser('stranger');
    $groups = [
        'admin' => onboardingGroup('admin', [$adminUser]),
        'flz-PFK' => onboardingGroup('flz-PFK', [$pfkUser]),
    ];
    $groupManager = new FakeGroupManager($groups, ['admin'], ['admin' => ['admin'], 'pfk-1' => ['flz-PFK'], 'stranger' => ['other']]);
    $userManager = new FakeUserManager(['admin' => $adminUser, 'pfk-1' => $pfkUser, 'stranger' => $strangerUser]);
    $session = new FakeUserSession();
    $session->user = $adminUser;
    $appConfig = new FakeAppConfig();
    $runtime = new OrganizationRuntime(); // definition = null => Standalone

    $onboarding = new CalendarOnboardingService($appConfig, $groupManager, $runtime);
    $profiles = new CalendarGroupProfile($runtime);
    $access = new CalendarAccessService($groupManager, $session, $userManager, $profiles, $runtime, $onboarding);

    // 1) Default: ohne Zuordnung ist die admin-Gruppe sichtbar
    if ($onboarding->assignedGroups() !== ['admin']) {
        throw new RuntimeException('Default-Zuordnung muss ["admin"] sein.');
    }
    // Standalone ohne Organisationsdefinition (beauftragt Simon, 04.12.2026): alle Konten
    // sind sichtbar; die Onboarding-Zuordnung begrenzt die Sichtbarkeit nicht mehr.
    $visible = $access->visibleEmployees();
    $visibleUids = array_column($visible, 'uid');
    sort($visibleUids);
    if ($visibleUids !== ['admin', 'pfk-1', 'stranger']) {
        throw new RuntimeException('Ohne Organisationsdefinition müssen alle Konten sichtbar sein: ' . json_encode($visibleUids));
    }

    // 2) Speichern einer vorhandenen Gruppe; ungültige Gruppe wird abgelehnt ohne Zustandsänderung
    $onboarding->saveAssignedGroups(['flz-PFK']);
    if ($onboarding->assignedGroups() !== ['flz-PFK']) {
        throw new RuntimeException('Gespeicherte Gruppenzuordnung muss übernommen werden.');
    }
    $visible = $access->visibleEmployees();
    $visibleUids = array_column($visible, 'uid');
    sort($visibleUids);
    if ($visibleUids !== ['admin', 'pfk-1', 'stranger']) {
        throw new RuntimeException('Standalone ohne Org: Onboarding-Zuordnung darf die Sichtbarkeit nicht einschränken.');
    }

    // 2b) Standalone-Zugriff: ohne Org sehen alle eingeloggten Konten alles
    if (!$access->canView()) {
        throw new RuntimeException('Admin muss im Standalone-Modus sehen duerfen.');
    }
    $session->user = $pfkUser;
    if (!$access->canView()) {
        throw new RuntimeException('Konto muss im Standalone-Modus sehen duerfen.');
    }
    $session->user = $strangerUser;
    if (!$access->canView() || count($access->visibleEmployees()) !== 3) {
        throw new RuntimeException('Standalone ohne Org: jedes Konto muss alle Konten sehen.');
    }
    $session->user = $adminUser;
    try {
        $onboarding->saveAssignedGroups(['does-not-exist']);
        throw new RuntimeException('Unbekannte Gruppe muss abgelehnt werden.');
    } catch (\InvalidArgumentException $e) {
        // erwartet
    }
    if ($onboarding->assignedGroups() !== ['flz-PFK']) {
        throw new RuntimeException('Abgelehnte Zuordnung darf den Zustand nicht verändern.');
    }

    // 3) Settings liefern configured=false ohne Organisation, true mit Organisation
    $settings = new CalendarSettingsService($runtime);
    if ($settings->organizationConfigured() !== false) {
        throw new RuntimeException('organizationConfigured() muss false liefern, solange keine Organisation konfiguriert ist.');
    }
    $runtime->definition = new class {
        public function toArray(): array { return ['version' => 5, 'roles' => []]; }
    };
    if ($settings->organizationConfigured() !== true) {
        throw new RuntimeException('organizationConfigured() muss true liefern, sobald eine Definition vorhanden ist.');
    }
    $runtime->definition = null;

    // 4) Admin-Controller: 403 für Nicht-Admin, 400 für ungültige Gruppe, Persistenz bei gültiger Zuordnung
    $l10n = new class implements \OCP\IL10N { public function t(string $text, array $parameters = []): string { return strtr($text, $parameters); } };
    $errors = new LocalizedErrorResponseFactory($l10n);
    $logger = new class implements \Psr\Log\LoggerInterface {
        public function error(string|\Stringable $message, array $context = []): void {}
        public function warning(string|\Stringable $message, array $context = []): void {}
    };
    $request = new class implements \OCP\IRequest {
        public array $params = [];
        public function getParam(string $key, $default = null) { return $this->params[$key] ?? $default; }
    };

    $session->user = $pfkUser; // Nicht-Admin
    $controller = new OnboardingAdminController($request, $session, $groupManager, $onboarding, $errors, $logger);
    if ($controller->show()->getStatus() !== 403) {
        throw new RuntimeException('GET onboarding darf für Nicht-Admin nicht 200 liefern.');
    }
    $request->params['groups'] = ['flz-PFK'];
    if ($controller->save()->getStatus() !== 403) {
        throw new RuntimeException('PUT onboarding darf für Nicht-Admin nicht 200 liefern.');
    }
    if ($onboarding->assignedGroups() !== ['flz-PFK']) {
        throw new RuntimeException('403 darf keine Zustandsänderung verursachen.');
    }

    $session->user = $adminUser;
    $controller = new OnboardingAdminController($request, $session, $groupManager, $onboarding, $errors, $logger);
    $show = $controller->show();
    if ($show->getStatus() !== 200) {
        throw new RuntimeException('GET onboarding für Admin muss 200 liefern.');
    }
    $data = $show->getData();
    if (($data['configured'] ?? true) !== false || ($data['assigned'] ?? null) !== ['flz-PFK']) {
        throw new RuntimeException('GET onboarding muss configured=false und die aktuelle Zuordnung liefern.');
    }
    $gids = array_column($data['groups'], 'gid');
    if (!in_array('admin', $gids, true) || !in_array('flz-PFK', $gids, true)) {
        throw new RuntimeException('GET onboarding muss alle vorhandenen NC-Gruppen listen.');
    }

    $request->params['groups'] = ['nope'];
    $bad = $controller->save();
    if ($bad->getStatus() !== 400 || $onboarding->assignedGroups() !== ['flz-PFK']) {
        throw new RuntimeException('PUT mit ungültiger Gruppe muss 400 liefern und den Zustand unverändert lassen.');
    }
    $request->params['groups'] = ['admin', 'flz-PFK'];
    $ok = $controller->save();
    if ($ok->getStatus() !== 200 || $onboarding->assignedGroups() !== ['admin', 'flz-PFK']) {
        throw new RuntimeException('PUT mit gültigen Gruppen muss persistieren.');
    }
    $visible = $access->visibleEmployees();
    $visibleUids = array_column($visible, 'uid');
    sort($visibleUids);
    if ($visibleUids !== ['admin', 'pfk-1', 'stranger']) {
        throw new RuntimeException('Standalone ohne Org: alle Konten bleiben sichtbar.');
    }

    echo "CalendarOnboardingTest: OK\n";
}
