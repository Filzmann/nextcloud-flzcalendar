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
    if (!class_exists(Event::class)) { class Event {} }
    if (!interface_exists(IEventListener::class)) { interface IEventListener { public function handle(Event $event): void; } }
}
namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    if (!interface_exists(PermissionChangeHandler::class)) {
        interface PermissionChangeHandler {
            public function descriptor(): PermissionChangeHandlerDescriptor;
            public function supports(string $objectType, string $object, string $appId): bool;
            public function grant(string $object, string $appId, string $group): array;
            public function revoke(string $object, string $appId, string $group): array;
        }
    }
    if (!interface_exists(DetailedPermissionChangeHandler::class)) {
        interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
            public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
            public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
            public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        }
    }
    if (!class_exists(PermissionChangeHandlerDescriptor::class)) {
        final class PermissionChangeHandlerDescriptor {
            public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
            public function appId(): string { return $this->appId; }
        }
    }
    if (!class_exists(RegisterPermissionChangeHandlersEvent::class)) {
        final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
            public array $registered = [];
            public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
        }
    }
}

namespace OCA\FlzCalendar\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'flzcalendar'; }
    }
}

namespace OCA\FlzCalendar\Tests\Service {
    use OCA\FlzCalendar\Permission\CalendarPermissionChangeHandler;
    use OCA\FlzCalendar\Permission\CalendarPermissionChangeHandlerListener;
    use OCA\FlzCalendar\Permission\CalendarPermissionSettings;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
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

    $config = new FakeAppConfig();
    $settings = new CalendarPermissionSettings($config, null);
    $handler = new CalendarPermissionChangeHandler($settings);

    // Deskriptor/Registrierung
    if ($handler->descriptor()->appId() !== 'flzcalendar') throw new \RuntimeException('Deskriptor-App-ID falsch.');
    $event = new RegisterPermissionChangeHandlersEvent();
    (new CalendarPermissionChangeHandlerListener($handler))->handle($event);
    if (!isset($event->registered['flzcalendar'])) throw new \RuntimeException('Handler muss sich am Event registrieren.');

    // supportsDetailed: nur eigene App + bekannte Capability-Keys
    if (!$handler->supportsDetailed('Kalendereintrag', 'Eigene Termine', 'calendar.entry.own.write', 'flzcalendar')) throw new \RuntimeException('Bekannter Key muss supported sein.');
    if ($handler->supportsDetailed('Kalendereintrag', 'Eigene Termine', 'calendar.entry.own.write', 'brstunden')) throw new \RuntimeException('Fremde App darf nicht unterstützt werden.');
    if ($handler->supportsDetailed('Kalendereintrag', 'Eigene Termine', 'calendar.entry.own.hack', 'flzcalendar')) throw new \RuntimeException('Unbekannter Key darf nicht unterstützt werden.');

    // Basis-Methoden ohne Permission-Key sind nicht eindeutig und müssen ablehnen.
    $thrown = false;
    try { $handler->grant('Eigene Termine', 'flzcalendar', 'BR'); } catch (\DomainException) { $thrown = true; }
    if (!$thrown) throw new \RuntimeException('grant() ohne Key muss DomainException werfen.');

    // grantDetailed: Gruppe landet in der nativen Liste, before/after sauber.
    $cap = 'calendar.entry.foreign.delete';
    $before = $settings->groupsFor($cap);
    if ($before !== []) throw new \RuntimeException('Ohne Org-Definition ist der Default leer.');
    $r1 = $handler->grantDetailed('Kalendereintrag', 'Fremde Termine', $cap, 'flzcalendar', 'Sekretariat');
    if (json_decode($r1['before'], true) !== [] || json_decode($r1['after'], true) !== ['Sekretariat']) throw new \RuntimeException('grantDetailed before/after falsch.');
    if ($settings->groupsFor($cap) !== ['Sekretariat']) throw new \RuntimeException('grantDetailed muss persistieren.');
    $r2 = $handler->grantDetailed('Kalendereintrag', 'Fremde Termine', $cap, 'flzcalendar', 'Sekretariat');
    if (json_decode($r2['after'], true) !== ['Sekretariat']) throw new \RuntimeException('Doppeltes grant darf nicht duplizieren.');

    // revokeDetailed: entfernt die Gruppe wieder.
    $r3 = $handler->revokeDetailed('Kalendereintrag', 'Fremde Termine', $cap, 'flzcalendar', 'Sekretariat');
    if (json_decode($r3['after'], true) !== []) throw new \RuntimeException('revokeDetailed muss die Gruppe entfernen.');
    if ($settings->groupsFor($cap) !== []) throw new \RuntimeException('revokeDetailed muss persistieren.');

    // Unbekannter Key / fremde App wird abgelehnt, ohne etwas zu ändern.
    $thrown = false;
    try { $handler->grantDetailed('X', 'Y', 'calendar.entry.own.hack', 'flzcalendar', 'BR'); } catch (\InvalidArgumentException) { $thrown = true; }
    if (!$thrown) throw new \RuntimeException('Unbekannter Key muss abgelehnt werden.');
    $thrown = false;
    try { $handler->revokeDetailed('X', 'Y', $cap, 'brstunden', 'BR'); } catch (\InvalidArgumentException) { $thrown = true; }
    if (!$thrown) throw new \RuntimeException('Fremde App muss abgelehnt werden.');

    echo "CalendarPermissionChangeHandlerTest passed\n";
}
