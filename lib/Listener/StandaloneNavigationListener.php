<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Listener;

use OCA\FlzCalendar\AppInfo\AppId;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\SuiteNavigation\StandaloneNavigationListener as SuiteNavigationListener;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\SuiteNavigation\SuiteMenuReader;
use OCP\App\IAppManager;
use OCP\Capabilities\ICapabilitiesManager;
use OCP\EventDispatcher\IEventListener;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/**
 * Dünne app-spezifische Hülle um das zentrale Modul SuiteNavigation aus
 * flz_shared 0.5.0: Die orgsuite-SuiteMenuCapability-Consumer-Regel
 * (verbindlich Simon 2026-12-01) liegt im Vendor-Bundle; app-lokal bleiben
 * nur App-ID, Suite und der eigene Navigationseintrag (Order 80).
 *
 * @template-implements IEventListener<LoadAdditionalEntriesEvent>
 */
final class StandaloneNavigationListener extends SuiteNavigationListener {
    private const SUITE = 'flz';
    private const ORDER = 80;

    public function __construct(
        IUserSession $userSession,
        IAppManager $appManager,
        INavigationManager $navigation,
        ?ICapabilitiesManager $capabilities,
        private IURLGenerator $url,
        private IL10N $l10n,
    ) {
        parent::__construct(
            $userSession,
            $appManager,
            $navigation,
            $capabilities !== null
                ? new SuiteMenuReader($capabilities)
                : new SuiteMenuReader(self::emptyCapabilitiesManager()),
            AppId::VALUE,
            self::SUITE,
            fn (): array => [
                'id' => AppId::VALUE,
                'type' => INavigationManager::TYPE_APPS,
                'app' => AppId::VALUE,
                'href' => $this->url->linkToRoute('flzcalendar.page.index'),
                'icon' => $this->url->imagePath('flzcalendar', 'app.svg'),
                'name' => $this->l10n->t('Kalender'),
                'order' => self::ORDER,
            ],
        );
    }

    /**
     * Fallback ohne auflösbarem CapabilitiesManager: leere Capabilities, damit
     * SuiteMenuReader null liefert (bisheriges defensives Verhalten bei
     * fehlerhafter Capability: kein eigener Eintrag bei aktiver OrgSuite).
     */
    private static function emptyCapabilitiesManager(): ICapabilitiesManager {
        return new class implements ICapabilitiesManager {
            public function registerCapability(callable $callable): void {}
            public function getCapabilities(): array {
                return [];
            }
        };
    }
}
