<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}
namespace OCP\Navigation\Events {
    if (!class_exists(LoadAdditionalEntriesEvent::class)) {
        class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {}
    }
}
namespace OCP {
    if (!interface_exists(IUser::class)) {
        interface IUser { public function getUID(): string; }
    }
    if (!interface_exists(IUserSession::class)) {
        interface IUserSession { public function getUser(): ?IUser; }
    }
    if (!interface_exists(IURLGenerator::class)) {
        interface IURLGenerator { public function linkToRoute(string $routeName, array $arguments = []): string; public function imagePath(string $appName, string $file): string; }
    }
    if (!interface_exists(IL10N::class)) {
        interface IL10N { public function t(string $text, array $parameters = []): string; }
    }
    // Korrekte NC-Schnittstelle ist OCP\INavigationManager (im OCP-Hauptnamespace,
    // nicht die fälschlich unter OCP\Navigation angesiedelte Variante);
    // INavigationManager::TYPE_APPS === 'link' wie im NC-Kern (lib/public/INavigationManager.php).
    if (!interface_exists(INavigationManager::class)) {
        interface INavigationManager { public const TYPE_APPS = 'link'; public function add(callable $entry): void; }
    }
}
namespace OCP\App {
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager { public function isEnabledForUser($appId, $user = null); }
    }
}
namespace OC {
    if (!class_exists(CapabilitiesManager::class)) {
        class CapabilitiesManager { public function registerCapability(callable $callable): void {} public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; } }
    }
}

namespace {

    use OCA\FlzCalendar\Listener\StandaloneNavigationListener;
    use OCP\App\IAppManager;
    use OC\CapabilitiesManager;
    use OCP\EventDispatcher\Event;
    use OCP\IL10N;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
    use OCP\INavigationManager;

    // Test fixtures
    $user = new class implements IUser { public function getUID(): string { return 'navigation-user'; } };
    $session = new class($user) implements IUserSession { public function __construct(private ?IUser $user) {} public function getUser(): ?IUser { return $this->user; } };
    $noSession = new class implements IUserSession { public function getUser(): ?IUser { return null; } };
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return $routeName; }
        public function imagePath(string $appName, string $file): string { return "$appName/$file"; }
    };
    $l10n = new class implements IL10N { public array $calls = []; public function t(string $text, array $parameters = []): string { $this->calls[] = [$text, $parameters]; return "translated:{$text}"; } };

    $makeApps = static function (bool $suiteEnabled): IAppManager {
        return new class($suiteEnabled) implements IAppManager {
            public function __construct(private bool $suiteEnabled) {}
            public function isEnabledForUser($appId, $user = null): bool { return $appId === 'orgsuite' && $this->suiteEnabled; }
        };
    };
    $makeCapabilities = static function (array $capabilities, bool $throws = false): CapabilitiesManager {
        return new class($capabilities, $throws) extends CapabilitiesManager {
            public function __construct(private array $capabilities, private bool $throws) {}
            public function registerCapability(callable $callable): void {}
            public function getCapabilities(bool $public = false, bool $initialState = false): array {
                if ($this->throws) { throw new RuntimeException('capabilities broken'); }
                return $this->capabilities;
            }
        };
    };
    $makeNav = static function (): INavigationManager {
        return new class implements INavigationManager { public array $entries = []; public function add(callable $entry): void { $this->entries[] = $entry; } };
    };
    $makeListener = static function (IUserSession $session, bool $suiteEnabled, INavigationManager $nav, ?CapabilitiesManager $capabilities) use ($url, $l10n, $makeApps): StandaloneNavigationListener {
        return new StandaloneNavigationListener($session, $makeApps($suiteEnabled), $nav, $capabilities, $url, $l10n);
    };
    $entryAt = static function (INavigationManager $nav, int $index): array {
        return ($nav->entries[$index] ?? static fn(): array => [])();
    };

    /** Exakt bisheriger Navigationseintrag der App (byte-identisch zum frueheren app-lokalen Listener). */
    $expectedEntry = [
        'id' => 'flzcalendar',
        'type' => 'link',
        'app' => 'flzcalendar',
        'href' => 'flzcalendar.page.index',
        'icon' => 'flzcalendar/app.svg',
        'name' => 'translated:Kalender',
        'order' => 80,
    ];
    $assertEntry = static function (INavigationManager $nav, string $testName) use ($entryAt, $expectedEntry, $l10n): void {
        if (count($nav->entries) !== 1) {
            throw new RuntimeException("$testName: Expected exactly 1 entry, got " . count($nav->entries));
        }
        $entry = $entryAt($nav, 0);
        foreach ($expectedEntry as $key => $value) {
            if (($entry[$key] ?? null) !== $value) {
                throw new RuntimeException("$testName: Entry[$key] expected " . var_export($value, true) . ', got ' . var_export($entry[$key] ?? null, true));
            }
        }
        if ($l10n->calls !== [['Kalender', []]]) {
            throw new RuntimeException("$testName: Kalendernavigation ist nicht lokalisiert (l10n calls: " . json_encode($l10n->calls) . ')');
        }
    };
    $assertNoEntry = static function (INavigationManager $nav, string $testName): void {
        if (count($nav->entries) !== 0) {
            throw new RuntimeException("$testName: Expected 0 entries, got " . count($nav->entries));
        }
    };

    // Fremdes Event wird ignoriert.
    $nav = $makeNav();
    $makeListener($session, false, $nav, $makeCapabilities([]))->handle(new Event());
    $assertNoEntry($nav, 'Test (0) fremdes Event');

    // Kein eingeloggter Nutzer: keine Navigation.
    $nav = $makeNav();
    $makeListener($noSession, false, $nav, $makeCapabilities([]))->handle(new LoadAdditionalEntriesEvent());
    $assertNoEntry($nav, 'Test (0b) ohne Session');

    // Test case (a): orgsuite disabled -> eigener Eintrag (bisheriges Verhalten)
    $l10n->calls = [];
    $nav = $makeNav();
    $makeListener($session, false, $nav, $makeCapabilities([]))->handle(new LoadAdditionalEntriesEvent());
    $assertEntry($nav, 'Test (a) orgsuite deaktiviert');

    // Test case (b): orgsuite enabled + menu_enabled=true -> KEIN eigener Eintrag
    $l10n->calls = [];
    $nav = $makeNav();
    $makeListener($session, true, $nav, $makeCapabilities(['orgsuite' => ['menu_enabled' => true]]))->handle(new LoadAdditionalEntriesEvent());
    $assertNoEntry($nav, 'Test (b) menu_enabled=true');

    // Test case (c): orgsuite enabled + menu_enabled=false -> eigener Eintrag
    $l10n->calls = [];
    $nav = $makeNav();
    $makeListener($session, true, $nav, $makeCapabilities(['orgsuite' => ['menu_enabled' => false]]))->handle(new LoadAdditionalEntriesEvent());
    $assertEntry($nav, 'Test (c) menu_enabled=false');

    // Test case (d): orgsuite enabled + Capability-Zugriff wirft -> KEIN eigener Eintrag (defensiver Default)
    $nav = $makeNav();
    $makeListener($session, true, $nav, $makeCapabilities([], throws: true))->handle(new LoadAdditionalEntriesEvent());
    $assertNoEntry($nav, 'Test (d) Capability-Zugriff fehlerhaft');

    // Test case (d2): orgsuite enabled + Capability fehlt komplett -> KEIN eigener Eintrag
    $nav = $makeNav();
    $makeListener($session, true, $nav, $makeCapabilities([]))->handle(new LoadAdditionalEntriesEvent());
    $assertNoEntry($nav, 'Test (d2) Capability fehlt');

    // Test case (e): menu_enabled=true + menu_apps enthaelt flzcalendar -> KEIN eigener Eintrag
    $nav = $makeNav();
    $makeListener($session, true, $nav, $makeCapabilities(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzcalendar', 'flzrooms'], 'br' => ['brtop']]]]))->handle(new LoadAdditionalEntriesEvent());
    $assertNoEntry($nav, 'Test (e) menu_apps enthaelt flzcalendar');

    // Test case (f): menu_enabled=true + menu_apps ohne flzcalendar -> eigener Eintrag (Fallback gegen stilles Verschwinden, SuiteMenu-Vertrag 2026-12-01)
    $l10n->calls = [];
    $nav = $makeNav();
    $makeListener($session, true, $nav, $makeCapabilities(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzrooms', 'flzplaner'], 'br' => ['brtop']]]]))->handle(new LoadAdditionalEntriesEvent());
    $assertEntry($nav, 'Test (f) menu_apps-Fallback');

    // Test case (g): menu_enabled=true + menu_apps fehlt (alte OrgSuite) -> KEIN eigener Eintrag (Abwaertskompatibilitaet)
    $nav = $makeNav();
    $makeListener($session, true, $nav, $makeCapabilities(['orgsuite' => ['menu_enabled' => true]]))->handle(new LoadAdditionalEntriesEvent());
    $assertNoEntry($nav, 'Test (g) menu_apps fehlt');

    // Test case (h): menu_enabled ist kein bool -> ungueltige Capability, KEIN eigener Eintrag
    $nav = $makeNav();
    $makeListener($session, true, $nav, $makeCapabilities(['orgsuite' => ['menu_enabled' => 'yes', 'menu_apps' => ['flz' => []]]]))->handle(new LoadAdditionalEntriesEvent());
    $assertNoEntry($nav, 'Test (h) menu_enabled ungueltig');

    // Test case (i): null CapabilitiesManager (Fallback-Reader) + orgsuite disabled -> eigener Eintrag
    $l10n->calls = [];
    $nav = $makeNav();
    $makeListener($session, false, $nav, null)->handle(new LoadAdditionalEntriesEvent());
    $assertEntry($nav, 'Test (i) null CapabilitiesManager, orgsuite deaktiviert');

    // Test case (j): null CapabilitiesManager (Fallback-Reader) + orgsuite enabled -> KEIN eigener Eintrag
    $nav = $makeNav();
    $makeListener($session, true, $nav, null)->handle(new LoadAdditionalEntriesEvent());
    $assertNoEntry($nav, 'Test (j) null CapabilitiesManager, orgsuite aktiv');

    echo "Filzmann Kalender standalone navigation test passed\n";
}
