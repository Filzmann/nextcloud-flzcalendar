<?php

declare(strict_types=1);

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) { interface IAppManager { public function isEnabledForUser($appId, $user = null); } }
}

namespace OCP {
    if (!interface_exists(IServerContainer::class)) { interface IServerContainer { public function get(string $class); } }
    if (!interface_exists(IConfig::class)) { interface IConfig { public function getSystemValueString(string $key, string $default = ''); } }
}

namespace OCP\EventDispatcher {
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(object $event): void; } }
}

namespace OCA\FlzCalendar\Repository {
    class CalendarEntryRepository {
        public array $dpaLog = [];
        public function addDpaLog(array $row): void { $this->dpaLog[] = $row; }
    }
}

namespace {
    require_once __DIR__ . '/../bootstrap.php';

    use OCA\FlzCalendar\Repository\CalendarEntryRepository;
    use OCA\FlzCalendar\Service\DpaOfferLogger;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient;
    use OCA\FlzDpa\PublicApi\V1\DpaDMarkProvider;

    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    $appManager = new class implements \OCP\App\IAppManager {
        public function isEnabledForUser($appId, $user = null) { return $appId === 'flz_dpa'; }
    };
    $container = new class implements \OCP\IServerContainer {
        public function get(string $class) {
            if ($class !== DpaDMarkProvider::class) throw new RuntimeException('Unbekannte Klasse: ' . $class);
            return new DpaDMarkProvider(['contract' => 'dpa-d-marked', 'version' => '1.0', 'uids' => ['as-d'], 'capacities' => ['as-d' => 4000]]);
        }
    };
    $config = new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'timezone' ? 'UTC' : $default; }
    };
    $dispatcher = new class implements \OCP\EventDispatcher\IEventDispatcher {
        public function dispatchTyped(object $event): void {}
    };

    $entries = new CalendarEntryRepository();
    $logger = new DpaOfferLogger(new DpaDMarkClient($appManager, $container), $entries, new CapacityQueryClient($dispatcher, $config));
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

    echo "DpaOfferLoggerVendorCoverageTest: OK\n";
}
