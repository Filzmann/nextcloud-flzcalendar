<?php

declare(strict_types=1);

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager {
            public function isEnabledForUser($appId, $user = null): bool;
        }
    }
}

namespace {
    if (!class_exists('OC')) {
        class OC {
            public static $server;
        }
        class FlzCalendarFakeServer {
            public function get(string $class): object {
                return new class implements \OCP\App\IAppManager {
                    public function isEnabledForUser($appId, $user = null): bool {
                        return in_array($appId, ['flz_organization', 'flz_kapazitaet'], true);
                    }
                };
            }
        }
        \OC::$server = new FlzCalendarFakeServer();
    }
}

namespace OCP\AppFramework {
    class App { public function __construct(string $appId, array $urlParams = []) {} }
}
namespace OCP\AppFramework\Bootstrap {
    interface IBootstrap {}
    interface IBootContext {}
    interface IRegistrationContext {
    public function registerCapability(string $capability): void;
        public function registerEventListener(string $event, string $listener): void;
        public function registerService(string $name, callable $factory): void;
        public function registerServiceAlias(string $alias, string $target): void;
    }
}
namespace OCP\Navigation\Events { class LoadAdditionalEntriesEvent {} }
namespace OCA\FlzOrganization\PublicApi\V1 {
    // Inline-Stubs: class_exists() in Application::register() muss im Testprozess
    // deterministisch true sein, ohne die echte Provider-Datei zu laden.
    class ScheduleConflictQueryEvent {}
    class IntegrationCapabilityQueryEvent {}
}

namespace {

    use OCA\FlzCalendar\AppInfo\Application;
    use OCA\FlzCalendar\CalendarSync\NextcloudDavShiftCalendarPublisher;
    use OCA\FlzCalendar\CalendarSync\PersonalCalendarPublisher;
    use OCA\FlzCalendar\CalendarSync\ShiftCalendarPublisher;
    use OCA\FlzCalendar\Listener\StandaloneNavigationListener;
    use OCA\FlzCalendar\Permission\CalendarPermissionProviderListener;
    use OCA\FlzCalendar\Permission\CalendarPermissionSourceInterface;
    use OCA\FlzCalendar\Permission\NextcloudCalendarPermissionSource;
    use OCA\FlzCalendar\Privacy\CalendarPrivacyProviderListener;
    use OCA\FlzCalendar\Privacy\CalendarProcessingMetadataProviderListener;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\AdminAccess\DbTemporaryAdminAccessRepository;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;
    use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
    use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
    use OCP\AppFramework\Bootstrap\IBootContext;
    use OCP\AppFramework\Bootstrap\IRegistrationContext;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

    // Recording-Fake: register() ruft nur Registrierungsmethoden auf, die
    // Factories werden nicht ausgeführt.
    $registration = new class implements IRegistrationContext {
     public array $capabilities = [];
     public function registerCapability(string $capability): void { $this->capabilities[] = $capability; }
        public array $listeners = [];
        public array $services = [];
        public array $aliases = [];
        public function registerEventListener(string $event, string $listener): void { $this->listeners[$event] = $listener; }
        public function registerService(string $name, callable $factory): void { $this->services[$name] = $factory; }
        public function registerServiceAlias(string $alias, string $target): void { $this->aliases[$alias] = $target; }
    };

    $application = new Application();
    $application->register($registration);
    $application->boot(new class implements IBootContext {});

    $expectedAliases = [
        ShiftCalendarPublisher::class => NextcloudDavShiftCalendarPublisher::class,
        PersonalCalendarPublisher::class => NextcloudDavShiftCalendarPublisher::class,
        CalendarPermissionSourceInterface::class => NextcloudCalendarPermissionSource::class,
        TemporaryAdminAccessRepositoryInterface::class => DbTemporaryAdminAccessRepository::class,
    ];
    foreach ($expectedAliases as $alias => $target) {
        if (($registration->aliases[$alias] ?? null) !== $target) {
            throw new RuntimeException('Service-Alias fehlt oder weicht ab: ' . $alias);
        }
    }
    if (!isset($registration->services[DbTemporaryAdminAccessRepository::class])
        || !is_callable($registration->services[DbTemporaryAdminAccessRepository::class])) {
        throw new RuntimeException('Der ADR-0004 AdminAccess-Repository ist nicht mit Factory registriert.');
    }

    $expectedListeners = [
        RegisterPersonalDataProvidersEvent::class => CalendarPrivacyProviderListener::class,
        RegisterProcessingMetadataProvidersEvent::class => CalendarProcessingMetadataProviderListener::class,
        RegisterPermissionProvidersEvent::class => CalendarPermissionProviderListener::class,
        LoadAdditionalEntriesEvent::class => StandaloneNavigationListener::class,
    ];
    foreach ($expectedListeners as $event => $listener) {
        if (($registration->listeners[$event] ?? null) !== $listener) {
            throw new RuntimeException('Event-Listener fehlt oder weicht ab: ' . $event);
        }
    }

    // Optionale Provider (flz_organization) sind per Inline-Stub vorhanden und
    // muessen registriert sein; ohne Provider-Klasse ist Standalone gueltig.
    $organizationListeners = [
        'OCA\\FlzOrganization\\PublicApi\\V1\\ScheduleConflictQueryEvent' => \OCA\FlzCalendar\Listener\ScheduleConflictQueryListener::class,
        'OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilityQueryEvent' => \OCA\FlzCalendar\Listener\IntegrationCapabilityQueryListener::class,
    ];
    foreach ($organizationListeners as $event => $listener) {
        if (($registration->listeners[$event] ?? null) !== $listener) {
            throw new RuntimeException('Vorhandener Provider wurde nicht registriert: ' . $event);
        }
    }

    echo "FlzCalendar application registration execution test passed\n";
}
