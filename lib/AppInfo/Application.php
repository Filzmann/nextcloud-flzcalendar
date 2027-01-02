<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\AppInfo;

use OCA\FlzCalendar\Listener\SuiteViewProviderListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;

use OCA\FlzCalendar\CalendarSync\NextcloudDavShiftCalendarPublisher;
use OCA\FlzCalendar\CalendarSync\PersonalCalendarPublisher;
use OCA\FlzCalendar\CalendarSync\ShiftCalendarPublisher;
use OCA\FlzCalendar\Listener\DemoContentStateChangedListener;
use OCA\FlzCalendar\Listener\IntegrationCapabilityQueryListener;
use OCA\FlzCalendar\Listener\PlannedLoadQueryListener;
use OCA\FlzCalendar\Listener\ScheduleConflictQueryListener;
use OCA\FlzCalendar\Listener\StandaloneNavigationListener;
use OCA\FlzCalendar\Permission\CalendarPermissionProviderListener;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient;
use OCA\FlzCalendar\Service\DpaOfferLogger;
use OCA\FlzCalendar\Permission\CalendarPermissionSourceInterface;
use OCA\FlzCalendar\Permission\NextcloudCalendarPermissionSource;
use OCA\FlzCalendar\Privacy\CalendarPrivacyProviderListener;
use OCA\FlzCalendar\Privacy\CalendarProcessingMetadataProviderListener;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\AdminAccess\DbTemporaryAdminAccessRepository;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzCalendar\Permission\CalendarPermissionChangeHandlerListener;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
// Class constants sind nicht verwendbar, wenn die Klasse nicht existiert
// Verwende String-Literale für class_exists-Prüfungen
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\IDBConnection;
use OCP\Lock\ILockingProvider;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/** Zweck: Registriert Kalender-, Capability- und Standalone-Navigationsverträge im Nextcloud-Bootstrap. */
class Application extends App implements IBootstrap {
    public const APP_ID = AppId::VALUE;

    public function __construct(array $urlParams = []) {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }
    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewProviderListener::class);
        $context->registerCapability(\OCA\FlzCalendar\Capability\ProductFamilyCapability::class);
        $context->registerServiceAlias(ShiftCalendarPublisher::class, NextcloudDavShiftCalendarPublisher::class);
        $context->registerServiceAlias(PersonalCalendarPublisher::class, NextcloudDavShiftCalendarPublisher::class);

        // Registriere Event-Listener nur, wenn die Event-Klassen existieren
        // (Standalone-Verhalten: fehlender Provider ist ein gueltiger Zustand)
        if (class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\ScheduleConflictQueryEvent')) {
            $context->registerEventListener(
                'OCA\\FlzOrganization\\PublicApi\\V1\\ScheduleConflictQueryEvent',
                ScheduleConflictQueryListener::class
            );
        }
        if (class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilityQueryEvent')) {
            $context->registerEventListener(
                'OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilityQueryEvent',
                IntegrationCapabilityQueryListener::class
            );
        }
        if (class_exists('OCA\\FlzKapazitaet\\PublicApi\\V1\\PlannedLoadQueryEvent')) {
            $context->registerEventListener(
                'OCA\\FlzKapazitaet\\PublicApi\\V1\\PlannedLoadQueryEvent',
                PlannedLoadQueryListener::class
            );
        }

        $context->registerEventListener(RegisterPersonalDataProvidersEvent::class, CalendarPrivacyProviderListener::class);
        $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, CalendarProcessingMetadataProviderListener::class);
        $context->registerEventListener(RegisterPermissionProvidersEvent::class, CalendarPermissionProviderListener::class);
        $context->registerEventListener(RegisterPermissionChangeHandlersEvent::class, CalendarPermissionChangeHandlerListener::class);
        // Gemeinsamer Demo-Content-Vertrag V1 (DC-01): zentraler Aktiv-/Deaktivierungs-Status wird app-eigen abgebildet.
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);
        $context->registerServiceAlias(CalendarPermissionSourceInterface::class, NextcloudCalendarPermissionSource::class);
        // Historische Adminfreigaben (ADR 0004) werden read-only ueber das Kategorie-A-Bundle gelesen;
        // die Tabelle bleibt app-lokal konfiguriert.
        $context->registerService(DbTemporaryAdminAccessRepository::class, static fn($c): DbTemporaryAdminAccessRepository => new DbTemporaryAdminAccessRepository($c->get(IDBConnection::class), 'flz_calendar_admin_access', $c->get(ILockingProvider::class)));
        $context->registerServiceAlias(TemporaryAdminAccessRepositoryInterface::class, DbTemporaryAdminAccessRepository::class);
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);
        // DPA-Angebots-Logging (Merkmal „D“): fail-closed Consumer des flz_dpa-V1-Vertrags dpa-d-marked.
        $context->registerService(DpaDMarkClient::class, static fn($c): DpaDMarkClient => new DpaDMarkClient($c->get(\OCP\App\IAppManager::class), $c->get(\OCP\IServerContainer::class)));
        $context->registerService(CapacityQueryClient::class, static fn($c): CapacityQueryClient => new CapacityQueryClient($c->get(\OCP\EventDispatcher\IEventDispatcher::class), $c->get(\OCP\IConfig::class)));
        $context->registerService(DpaOfferLogger::class, static fn($c): DpaOfferLogger => new DpaOfferLogger($c->get(DpaDMarkClient::class), $c->get(\OCA\FlzCalendar\Repository\CalendarEntryRepository::class), $c->get(CapacityQueryClient::class)));
    }
    public function boot(IBootContext $context): void {}
}
