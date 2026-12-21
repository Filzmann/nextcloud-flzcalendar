<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    interface IEventListener { public function handle(Event $event): void; }
}

namespace OCP {
    if (!interface_exists(IDBConnection::class)) { interface IDBConnection {} }
}

namespace OCA\FlzCalendar\Repository {
    use DateTimeImmutable;
    use OCA\FlzCalendar\Model\CalendarEntry;

    class CalendarEntryRepository {
        /** @var list<CalendarEntry> */ public array $range = [];
        public function __construct() {}
        public function findRange(DateTimeImmutable $start, DateTimeImmutable $end, array $employeeUids): array {
            return array_values(array_filter($this->range, static fn(CalendarEntry $e): bool => in_array($e->employeeUid(), $employeeUids, true) && $e->start() < $end && $e->end() > $start));
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzCalendar\Listener\PlannedLoadQueryListener;
    use OCA\FlzCalendar\Model\CalendarEntry;
    use OCA\FlzCalendar\Repository\CalendarEntryRepository;
    use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadQueryEvent;

    /*
     * Invariante: Der Listener beantwortet PlannedLoadQueryEvent (flz_kapazitaet V1)
     * read-only mit einer PlannedLoadInterval je Dienst/Termin im Zeitraum —
     * Quelle „flzcalendar", Dauer in Hundertstel Stunden. Ohne ladbare
     * Vertragsklassen bleibt der Event unbeantwortet.
     */
    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    $entry = static fn(string $uid, string $start, string $end): CalendarEntry =>
        CalendarEntry::get(['employeeUid' => $uid, 'start' => $start, 'end' => $end, 'type' => CalendarEntry::TYPE_SHIFT, 'title' => '']);

    $repo = new CalendarEntryRepository();
    $repo->range = [
        $entry('alice', '2026-11-10T08:00:00+00:00', '2026-11-10T14:00:00+00:00'), // 6 h = 600
        $entry('alice', '2026-11-20T20:00:00+00:00', '2026-11-21T08:00:00+00:00'), // über Nacht: 12 h = 1200
        $entry('bob', '2026-11-12T10:00:00+00:00', '2026-11-12T11:00:00+00:00'), // 1 h = 100
    ];

    $listener = new PlannedLoadQueryListener($repo);
    $event = new PlannedLoadQueryEvent(new DateTimeImmutable('2026-11-01T00:00:00+00:00'), new DateTimeImmutable('2026-12-01T00:00:00+00:00'), ['alice', 'bob']);
    $listener->handle($event);

    $loads = $event->loads();
    $assertSame(3, count($loads), 'Jeder Eintrag im Zeitraum muss gemeldet werden.');
    $byUid = [];
    foreach ($loads as $load) {
        $byUid[$load->employeeUid()][] = $load;
    }
    $assertSame([600, 1200], array_map(static fn(PlannedLoadInterval $l): int => $l->hoursHundredths(), $byUid['alice']), 'Dauern müssen in Hundertstel Stunden gemeldet werden (inkl. Über-Nacht).');
    $assertSame('flzcalendar', $byUid['alice'][0]->source(), 'Die Quelle muss flzcalendar sein.');
    $assertSame(100, $byUid['bob'][0]->hoursHundredths(), 'Bob meldet nur seine eigenen Einträge.');

    // Außerhalb des Abfragezeitraums: keine Meldung.
    $empty = new PlannedLoadQueryEvent(new DateTimeImmutable('2026-12-01T00:00:00+00:00'), new DateTimeImmutable('2027-01-01T00:00:00+00:00'), ['alice']);
    $listener->handle($empty);
    $assertSame([], $empty->loads(), 'Einträge außerhalb des Zeitraums dürfen nicht gemeldet werden.');

    // Provider fehlt (Vertragsklassen nicht ladbar): Event bleibt unbeantwortet, kein Fehler.
    $noProvider = new class($repo) extends PlannedLoadQueryListener {
        protected function providerAvailable(): bool { return false; }
    };
    $guard = new PlannedLoadQueryEvent(new DateTimeImmutable('2026-11-01T00:00:00+00:00'), new DateTimeImmutable('2026-12-01T00:00:00+00:00'), ['alice']);
    $noProvider->handle($guard);
    $assertSame([], $guard->loads(), 'Ohne ladbare Vertragsklassen darf nichts gemeldet werden.');

    echo "PlannedLoadQueryListenerTest: OK\n";
}
