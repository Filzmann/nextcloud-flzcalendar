<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace OCP {
    if (!interface_exists(IUser::class)) { interface IUser {} }
}

namespace Psr\Container {
    if (!interface_exists(ContainerInterface::class)) {
        interface ContainerInterface { public function get(string $id); public function has(string $id): bool; }
    }
}

namespace OCA\OrgSuite\PublicApi\V1 {
    if (!class_exists(RegisterSuiteViewProvidersEvent::class)) {
        class RegisterSuiteViewProvidersEvent extends \OCP\EventDispatcher\Event
        {
            /** @var array<string, callable> */
            public array $providers = [];
            public function __construct(private string $version = '1.0') {}
            public function contractVersion(): string { return $this->version; }
            public function register(string $appId, callable $provider): void { $this->providers[$appId] = $provider; }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzCalendar\Listener\SuiteViewProviderListener;
    use OCA\FlzCalendar\PublicApi\V1\Contract;
    use OCA\FlzCalendar\Service\SuiteViewProvider;
    use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;
    use OCP\EventDispatcher\Event;

    $fail = static function (string $message): void { throw new RuntimeException($message); };

    $container = new class implements \Psr\Container\ContainerInterface {
        public function get(string $id) {
            if ($id !== SuiteViewProvider::class) throw new RuntimeException('Unbekannt: ' . $id);
            return static fn(\OCP\IUser $target, bool $includeControls): array => ['ok' => $includeControls];
        }
        public function has(string $id): bool { return $id === SuiteViewProvider::class; }
    };
    $listener = new SuiteViewProviderListener($container);

    // Fremd-Event wird ignoriert
    $listener->handle(new Event());

    // Falsche Vertragsversion wird ignoriert
    $event = new RegisterSuiteViewProvidersEvent('2.0');
    $listener->handle($event);
    if ($event->providers !== []) $fail('Falsche Vertragsversion darf nicht registrieren.');

    // Gueltiges Event registriert den Provider unter der App-ID
    $event = new RegisterSuiteViewProvidersEvent('1.0');
    $listener->handle($event);
    if (!isset($event->providers[Contract::APP_ID])) $fail('Provider muss unter der App-ID registriert werden.');
    $user = new class implements \OCP\IUser {};
    $result = ($event->providers[Contract::APP_ID])($user, true);
    if ($result !== ['ok' => true]) $fail('Provider-Callback muss durchgereicht werden.');

    echo "SuiteViewProviderListenerTest: OK\n";
}
