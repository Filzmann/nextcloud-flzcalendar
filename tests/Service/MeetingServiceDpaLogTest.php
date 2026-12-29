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
    use DateTimeImmutable;
    use OCA\FlzCalendar\Model\CalendarEntry;

    class CalendarEntryRepository {
        /** @var list<CalendarEntry> */ public array $range = [];
        /** @var list<CalendarEntry> */ public array $saved = [];
        public array $dpaLog = [];
        public function findRange(DateTimeImmutable $start, DateTimeImmutable $end, array $employeeUids): array { return $this->range; }
        public function containingShifts(string $uid, DateTimeImmutable $start, DateTimeImmutable $end, ?int $excludeId = null): array {
            return array_values(array_filter($this->range, static fn(CalendarEntry $entry): bool => $entry->employeeUid() === $uid && $entry->type() === CalendarEntry::TYPE_SHIFT && $start >= $entry->start() && $end <= $entry->end()));
        }
        public function saveMany(array $entries, string $actorUid): array { $this->saved = $entries; return array_map(static fn(int $index): int => $index + 10, array_keys($entries)); }
        public function addDpaLog(array $row): void { $this->dpaLog[] = $row; }
        public function listDpaLogForMeeting(string $meetingUid): array {
            return array_values(array_filter($this->dpaLog, static fn($r) => $r['meeting_uid'] === $meetingUid));
        }
    }
}

namespace OCA\FlzCalendar\Service {
    use DateTimeImmutable;
    class DefaultShiftMaterializer { public function syncWeek(DateTimeImmutable $start, array $uids, array $absences): void {} }
    class AbsenceService {
        public function query(DateTimeImmutable $start, DateTimeImmutable $end, array $uids): array { return []; }
        public function assertShiftWritable(string $uid, DateTimeImmutable $start, DateTimeImmutable $end): void {}
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzCalendar\Model\CalendarEntry;
    use OCA\FlzCalendar\Repository\CalendarEntryRepository;
    use OCA\FlzCalendar\Service\AbsenceService;
    use OCA\FlzCalendar\Service\DefaultShiftMaterializer;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient;
    use OCA\FlzCalendar\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient;
    use OCA\FlzCalendar\Service\DpaOfferLogger;
    use OCA\FlzCalendar\Service\MeetingAvailabilityService;
    use OCA\FlzCalendar\Service\MeetingService;
    use OCA\FlzDpa\PublicApi\V1\DpaDMarkProvider;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
    use OCP\App\IAppManager;
    use OCP\IServerContainer;

    /*
     * Invariante: Jede Terminblockierung (MeetingService::block) an eine
     * D-markierte DPA-AS wird in flz_calendar_dpa_log mitgeloggt; nicht
     * markierte Teilnehmende und deaktiviertes flz_dpa erzeugen keine Einträge.
     */
    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    $appManager = static function (bool $enabled): IAppManager {
        return new class($enabled) implements IAppManager {
            public function __construct(private bool $enabled) {}
            public function isEnabledForUser($appId, $user = null) { return $this->enabled && $appId === 'flz_dpa'; }
        };
    };
    $container = static function (array $uids, array $capacities = []): IServerContainer {
        return new class($uids, $capacities) implements IServerContainer {
            public function __construct(private array $uids, private array $capacities) {}
            public function get(string $class) {
                if ($class !== DpaDMarkProvider::class) throw new RuntimeException('Unbekannte Klasse: ' . $class);
                return new DpaDMarkProvider(['contract' => 'dpa-d-marked', 'version' => '1.0', 'uids' => $this->uids, 'capacities' => $this->capacities]);
            }
        };
    };
    $config = new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'timezone' ? 'UTC' : $default; }
    };
    $dispatcher = static function (array $intervals): \OCP\EventDispatcher\IEventDispatcher {
        return new class($intervals) implements \OCP\EventDispatcher\IEventDispatcher {
            public function __construct(private array $intervals) {}
            public function dispatchTyped(object $event): void {
                if ($event instanceof CapacityQueryEvent) {
                    foreach ($this->intervals as $interval) $event->add($interval);
                }
            }
        };
    };
    $logger = static fn (bool $enabled, array $uids, CalendarEntryRepository $repo, array $intervals = [], array $capacities = []): DpaOfferLogger =>
        new DpaOfferLogger(new DpaDMarkClient($appManager($enabled), $container($uids, $capacities)), $repo, new CapacityQueryClient($dispatcher($intervals), $config));

    $shift = static fn(int $id, string $uid): CalendarEntry => CalendarEntry::get(['id' => $id, 'employeeUid' => $uid, 'start' => '2026-07-13T08:00:00+02:00', 'end' => '2026-07-13T16:00:00+02:00', 'type' => CalendarEntry::TYPE_SHIFT, 'title' => '']);
    $build = static function (CalendarEntryRepository $repo, ?DpaOfferLogger $logger): MeetingService {
        return new MeetingService($repo, new MeetingAvailabilityService(), new DefaultShiftMaterializer(), new AbsenceService(), $logger);
    };
    $start = new DateTimeImmutable('2026-07-13T10:00:00+02:00');
    $end = new DateTimeImmutable('2026-07-13T11:00:00+02:00');

    // Allow: Blockierung mit D-markierter AS wird pro Teilnehmer geloggt, inkl. Kapazitäts-Korrelation.
    // 2026-07-13T10:00+02:00 = 08:00 UTC; Kapazität deckt den Kalendertag 2026-07-13 => within.
    $repo = new CalendarEntryRepository();
    $repo->range = [$shift(1, 'as-d'), $shift(2, 'as-other')];
    $service = $build($repo, $logger(true, ['as-d'], $repo, [new CapacityInterval('as-d', '2026-07-13')], ['as-d' => 4000]));
    $service->block($start, $end, ['as-d', 'as-other'], 'Teamsitzung', 'planer-eb');
    $assertSame(2, count($repo->saved), 'Beide Termine müssen gespeichert werden.');
    $meetingUid = $repo->saved[0]->meetingUid();
    $log = $repo->listDpaLogForMeeting($meetingUid);
    $assertSame(1, count($log), 'Nur die D-markierte AS darf geloggt werden.');
    $assertSame('as-d', $log[0]['employee_uid'], 'Die AS muss im Log stehen.');
    $assertSame('offer', $log[0]['kind'], 'Blockierung muss als offer geloggt werden.');
    $assertSame('calendar', $log[0]['channel'], 'Der Kanal calendar muss im Log stehen.');
    $assertSame('planer-eb', $log[0]['actor_uid'], 'Die handelnde Person muss im Log stehen.');
    $assertSame($start->format(DATE_ATOM), $log[0]['blocked_start'], 'Der Blockierungsbeginn muss im Log stehen.');
    $assertSame('within', $log[0]['capacity_check'], 'Die Schicht innerhalb der deklarierten Kapazität muss als within geloggt werden.');
    $assertSame(4000, $log[0]['capacity_hundredths'], 'Die deklarierte Absicherung muss als capacity_hundredths geloggt werden.');

    // Außerhalb der Kapazitäten: keine Meldung überlappt => outside, Absicherung null.
    $repoOut = new CalendarEntryRepository();
    $repoOut->range = [$shift(1, 'as-d')];
    $serviceOut = $build($repoOut, $logger(true, ['as-d'], $repoOut, []));
    $serviceOut->block($start, $end, ['as-d'], 'Teamsitzung', 'planer-eb');
    $logOut = $repoOut->listDpaLogForMeeting($repoOut->saved[0]->meetingUid());
    $assertSame(1, count($logOut), 'Die D-markierte AS muss geloggt werden.');
    $assertSame('outside', $logOut[0]['capacity_check'], 'Ohne überlappende Kapazitätsmeldung muss outside geloggt werden.');
    $assertSame(null, $logOut[0]['capacity_hundredths'], 'Ohne deklarierte Absicherung muss capacity_hundredths null sein.');

    // Fail-closed: flz_dpa deaktiviert => kein Logging, Blockierung funktioniert normal.
    $repoOff = new CalendarEntryRepository();
    $repoOff->range = [$shift(1, 'as-d')];
    $serviceOff = $build($repoOff, $logger(false, ['as-d'], $repoOff));
    $serviceOff->block($start, $end, ['as-d'], 'Teamsitzung', 'planer-eb');
    $assertSame([], $repoOff->dpaLog, 'Ohne flz_dpa darf nichts geloggt werden.');
    $assertSame(1, count($repoOff->saved), 'Die Blockierung muss ohne flz_dpa normal funktionieren.');

    // Ohne Logger (null) bleibt der Service unverändert funktionsfähig.
    $repoNull = new CalendarEntryRepository();
    $repoNull->range = [$shift(1, 'as-d')];
    $serviceNull = $build($repoNull, null);
    $serviceNull->block($start, $end, ['as-d'], 'Teamsitzung', 'planer-eb');
    $assertSame(1, count($repoNull->saved), 'Ohne Logger muss die Blockierung normal gespeichert werden.');
    $assertSame([], $repoNull->dpaLog, 'Ohne Logger darf nichts geloggt werden.');

    echo "MeetingServiceDpaLogTest: OK\n";
}
