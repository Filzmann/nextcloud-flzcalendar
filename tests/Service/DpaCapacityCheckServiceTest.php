<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IConfig::class)) { interface IConfig { public function getSystemValueString(string $key, string $default = ''); } }
}

namespace OCP\EventDispatcher {
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(object $event): void; } }
}

namespace {
    require_once __DIR__ . '/../bootstrap.php';

    use OCA\FlzCalendar\Service\DpaCapacityCheckService;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;

    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    $config = static function (string $timezone) {
        return new class($timezone) implements \OCP\IConfig {
            public function __construct(private string $timezone) {}
            public function getSystemValueString(string $key, string $default = ''): string
            {
                return $key === 'timezone' ? $this->timezone : $default;
            }
        };
    };
    $dispatcher = static function (array $intervals, bool $throw = false) {
        return new class($intervals, $throw) implements \OCP\EventDispatcher\IEventDispatcher {
            public function __construct(private array $intervals, private bool $throw) {}
            public function dispatchTyped(object $event): void
            {
                if ($this->throw) throw new RuntimeException('Provider-Fehler');
                if (!$event instanceof CapacityQueryEvent) return;
                foreach ($this->intervals as $interval) $event->add($interval);
            }
        };
    };

    $start = new DateTimeImmutable('2030-06-03T08:00:00+00:00');
    $end = new DateTimeImmutable('2030-06-03T20:00:00+00:00');

    // Ungueltige Eingaben -> unknown
    $service = new DpaCapacityCheckService($dispatcher([]), $config('UTC'));
    $assertSame('unknown', $service->check('', $start, $end), 'Leere UID muss unknown liefern.');
    $assertSame('unknown', $service->check('as-1', $end, $start), 'Ende vor Start muss unknown liefern.');

    // Provider-Fehler -> unknown
    $service = new DpaCapacityCheckService($dispatcher([], true), $config('UTC'));
    $assertSame('unknown', $service->check('as-1', $start, $end), 'Provider-Fehler muss unknown liefern.');

    // Keine Kapazitaetsmeldung -> outside
    $service = new DpaCapacityCheckService($dispatcher([new CapacityInterval('as-1', '2030-06-04')]), $config('UTC'));
    $assertSame('outside', $service->check('as-1', $start, $end), 'Nicht ueberlappende Meldung muss outside liefern.');

    // Ueberlappung ohne Deckung -> partial (Tagschicht, Einschraenkung nacht)
    $service = new DpaCapacityCheckService($dispatcher([new CapacityInterval('as-1', '2030-06-03', 'nacht')]), $config('UTC'));
    $assertSame('partial', $service->check('as-1', $start, $end), 'Ueberlappung ohne Deckung muss partial liefern.');

    // Deckung -> within
    $service = new DpaCapacityCheckService($dispatcher([new CapacityInterval('as-1', '2030-06-03')]), $config('UTC'));
    $assertSame('within', $service->check('as-1', $start, $end), 'Deckende Meldung muss within liefern.');

    // Ungueltige System-Zeitzone -> Fallback UTC (gleicher Kalendertag, daher within)
    $service = new DpaCapacityCheckService($dispatcher([new CapacityInterval('as-1', '2030-06-03')]), $config('Mars/Olympus'));
    $assertSame('within', $service->check('as-1', $start, $end), 'Ungueltige Zeitzone muss auf UTC zurueckfallen.');

    // Meldung einer anderen Person wird vom Event herausgefiltert -> outside
    $service = new DpaCapacityCheckService($dispatcher([new CapacityInterval('as-2', '2030-06-03')]), $config('Europe/Berlin'));
    $assertSame('outside', $service->check('as-1', $start, $end), 'Meldungen anderer Personen duerfen nicht zaehlen.');

    echo "DpaCapacityCheckServiceTest: OK\n";
}
