<?php

declare(strict_types=1);

namespace OCP {
    interface IRequest {}
    interface IL10N { public function t(string $text, array $parameters = []): string; }
    interface IUser { public function getUID(): string; }
}
namespace OCP\EventDispatcher {
    class Event { public function __construct() {} }
    interface IEventDispatcher { public function dispatchTyped(object $event): object; }
}
namespace OCP\AppFramework {
    class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} }
    class Http {
        public const STATUS_BAD_REQUEST = 400;
        public const STATUS_CREATED = 201;
        public const STATUS_FORBIDDEN = 403;
        public const STATUS_CONFLICT = 409;
    }
}
namespace OCP\AppFramework\Http {
    class JSONResponse {
        public function __construct(private array $data = [], private int $status = 200) {}
        public function getData(): array { return $this->data; }
        public function getStatus(): int { return $this->status; }
    }
}
namespace Psr\Log { interface LoggerInterface { public function error(string|\Stringable $message, array $context = []): void; } }
namespace OCA\FlzCalendar\AppInfo { final class Application { public const APP_ID = 'flzcalendar'; } }

// Test-Stub des Provider-Vertrags (flzrooms PublicApi V1). Der Drift-Check unten
// stellt sicher, dass die verwendete Vertragsfläche in der echten Datei existiert.
namespace OCA\FlzRooms\PublicApi\V1 {
    use OCP\EventDispatcher\Event;
    final class RoomBookingRequestEvent extends Event {
        public const CONTRACT_VERSION = '1.0';
        private string $status = 'unanswered';
        private ?array $booking = null;
        public function __construct(
            private string $consumerAppId,
            private string $requestedContractVersion,
            private int $roomId,
            private string $start,
            private string $end,
            private string $purpose,
            private string $title,
            private string $subjectUid,
            private string $actorUid,
        ) { parent::__construct(); }
        public function consumerAppId(): string { return $this->consumerAppId; }
        public function roomId(): int { return $this->roomId; }
        public function start(): string { return $this->start; }
        public function end(): string { return $this->end; }
        public function title(): string { return $this->title; }
        public function subjectUid(): string { return $this->subjectUid; }
        public function actorUid(): string { return $this->actorUid; }
        public function respond(string $status, ?array $booking = null): void { if ($this->status === 'unanswered') { $this->status = $status; $this->booking = $booking; } }
        public function status(): string { return $this->status; }
        public function booking(): ?array { return $this->booking; }
    }
    final class RoomCatalogQueryEvent extends Event {
        public const CONTRACT_VERSION = '1.0';
        private ?array $rooms = null;
        public function __construct(
            private string $consumerAppId,
            private string $requestedContractVersion,
            private string $actorUid,
        ) { parent::__construct(); }
        public function consumerAppId(): string { return $this->consumerAppId; }
        public function requestedContractVersion(): string { return $this->requestedContractVersion; }
        public function actorUid(): string { return $this->actorUid; }
        public function respond(array $rooms): void { if ($this->rooms === null) { $this->rooms = $rooms; } }
        public function rooms(): ?array { return $this->rooms; }
    }
}
namespace OCA\FlzCalendar\Service {
    use OCP\IUser;
    final class CalendarAccessService {
        public bool $view = true;
        public array $manageable = ['alice', 'bob'];
        public array $visible = [['uid' => 'alice'], ['uid' => 'bob']];
        public ?IUser $user = null;
        public function canView(): bool { return $this->view; }
        public function canManage(string $uid): bool { return in_array($uid, $this->manageable, true); }
        public function scopeForTarget(string $targetUid): string { return 'foreign'; }
        public function gridAllows(string $targetUid, string $entryType, string $action): bool { return false; }
        public function visibleEmployees(): array { return $this->visible; }
        public function currentUser(): ?IUser { return $this->user; }
    }
    final class MeetingService {
        public array $calls = [];
        public ?\Throwable $failure = null;
        public bool $available = true;
        public function isAvailable(\DateTimeImmutable $start, \DateTimeImmutable $end, array $uids): bool { return $this->available; }
        public function block(\DateTimeImmutable $start, \DateTimeImmutable $end, array $uids, string $title, string $actor): array {
            if ($this->failure !== null) throw $this->failure;
            $this->calls[] = ['block', $uids, $title, $actor];
            return [11, 12];
        }
    }
}
namespace {

    use OCA\FlzCalendar\Controller\MeetingController;
    use OCA\FlzCalendar\Http\LocalizedErrorResponseFactory;
    use OCA\FlzCalendar\Service\CalendarAccessService;
    use OCA\FlzCalendar\Service\MeetingService;
    use OCA\FlzCalendar\Service\RoomBookingGateway;
    use OCA\FlzRooms\PublicApi\V1\RoomBookingRequestEvent;
    use OCA\FlzRooms\PublicApi\V1\RoomCatalogQueryEvent;
    use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilities;
    use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilityQueryEvent;
    use OCP\EventDispatcher\IEventDispatcher;
    use OCP\IL10N;
    use OCP\IRequest;
    use OCP\IUser;
    use Psr\Log\LoggerInterface;

    // Drift-Check: Der Stub muss zur echten Provider-Datei passen.
    $providerFile = null;
    foreach ([dirname(__DIR__, 2) . '/../flzroom', dirname(__DIR__, 2) . '/../flzrooms'] as $base) {
        $candidate = $base . '/lib/PublicApi/V1/RoomBookingRequestEvent.php';
        if (is_file($candidate)) { $providerFile = $candidate; break; }
    }
    if (!is_file($providerFile)) throw new RuntimeException('Provider-Vertrag fehlt: ' . $providerFile);
    $providerSource = (string)file_get_contents($providerFile);
    foreach (['CONTRACT_VERSION', 'function respond(', 'function status(', 'function booking('] as $needle)
    {
        if (!str_contains($providerSource, $needle))
        {
            throw new RuntimeException('Provider-Vertrag hat ' . $needle . ' nicht.');
        }
    }
    $catalogFile = null;
    foreach ([dirname(__DIR__, 2) . '/../flzroom', dirname(__DIR__, 2) . '/../flzrooms'] as $base) {
        $candidate = $base . '/lib/PublicApi/V1/RoomCatalogQueryEvent.php';
        if (is_file($candidate)) { $catalogFile = $candidate; break; }
    }
    if (!is_file($catalogFile)) throw new RuntimeException('Katalog-Provider-Vertrag fehlt: ' . $catalogFile);
    $catalogSource = (string)file_get_contents($catalogFile);
    foreach (['CONTRACT_VERSION', 'function respond(', 'function rooms(', 'function actorUid('] as $needle)
    {
        if (!str_contains($catalogSource, $needle))
        {
            throw new RuntimeException('Katalog-Provider-Vertrag hat ' . $needle . ' nicht.');
        }
    }

    final class RecordingDispatcher implements IEventDispatcher {
        public bool $provideRooms = true;
        public bool $provideCatalog = true;
        public string $bookingStatus = 'booked';
        public ?array $booking = ['id' => 77];
        public array $catalogRooms = [['id' => 2, 'name' => 'Konferenzraum', 'sortOrder' => 10], ['id' => 1, 'name' => 'Kleiner Raum', 'sortOrder' => 20]];
        public array $dispatched = [];
        public function dispatchTyped(object $event): object {
            $this->dispatched[] = $event;
            if ($event instanceof IntegrationCapabilityQueryEvent && $this->provideRooms)
            {
                $event->provide('flzrooms', [IntegrationCapabilities::ROOM_BOOKING_WRITE]);
                if ($this->provideCatalog)
                {
                    $event->provide('flzrooms', [IntegrationCapabilities::ROOM_AVAILABILITY_READ]);
                }
            }
            if ($event instanceof RoomBookingRequestEvent)
            {
                $event->respond($this->bookingStatus, $this->booking);
            }
            if ($event instanceof RoomCatalogQueryEvent)
            {
                $event->respond($this->catalogRooms);
            }
            return $event;
        }
    }

    $access = new CalendarAccessService();
    $access->user = new class implements IUser { public function getUID(): string { return 'alice'; } };
    $meetings = new MeetingService();
    $dispatcher = new RecordingDispatcher();
    $gateway = new RoomBookingGateway($dispatcher, $access);
    $logger = new class implements LoggerInterface { public function error(string|\Stringable $message, array $context = []): void {} };
    $l10n = new class implements IL10N { public function t(string $text, array $parameters = []): string { return strtr($text, $parameters); } };
    $controller = new MeetingController(new class implements IRequest {}, $access, $meetings, $gateway, $logger, new LocalizedErrorResponseFactory($l10n));

    // 1) Capability-Discovery: flzrooms liefert ROOM_BOOKING_WRITE -> verfügbar.
    if (!$gateway->isRoomBookingAvailable()) throw new RuntimeException('gateway: available expected when flzrooms provides ROOM_BOOKING_WRITE.');

    // 2) Kein Provider -> nicht verfügbar.
    $dispatcher->provideRooms = false;
    if ($gateway->isRoomBookingAvailable()) throw new RuntimeException('gateway: unavailable expected without provider.');
    $dispatcher->provideRooms = true;

    // 3) bookRoom baut das Event korrekt und liefert die Provider-Antwort.
    $result = $gateway->bookRoom(3, new DateTimeImmutable('2026-12-08T10:00:00+01:00'), new DateTimeImmutable('2026-12-08T11:00:00+01:00'), 'Planning', 'alice');
    $event = null;
    foreach ($dispatcher->dispatched as $e) if ($e instanceof RoomBookingRequestEvent) $event = $e;
    if ($event === null) throw new RuntimeException('gateway: RoomBookingRequestEvent wurde nicht dispatched.');
    if ($event->consumerAppId() !== 'flzcalendar' || $event->roomId() !== 3
        || $event->start() !== '2026-12-08T10:00' || $event->end() !== '2026-12-08T11:00'
        || $event->title() !== 'Planning' || $event->subjectUid() !== 'alice' || $event->actorUid() !== 'alice')
    {
        throw new RuntimeException('gateway: Event-Felder falsch.');
    }
    if ($result !== ['status' => 'booked', 'booking' => ['id' => 77]]) throw new RuntimeException('gateway: Antwort falsch.');

    // 4) Controller block mit roomId: Raum wird zuerst gebucht, Meeting danach; Antwort enthält room.
    $response = $controller->block('2026-12-08T10:00:00+01:00', '2026-12-08T11:00:00+01:00', ['alice', 'bob'], 'Planning', 3);
    if ($response->getStatus() !== 201) throw new RuntimeException('block+room: 201 erwartet, got ' . $response->getStatus());
    $data = $response->getData();
    if (($data['room']['status'] ?? '') !== 'booked' || ($data['room']['booking']['id'] ?? 0) !== 77 || !isset($data['ids']))
    {
        throw new RuntimeException('block+room: Antwort muss ids + room.booking enthalten.');
    }
    if ($meetings->calls === []) throw new RuntimeException('block+room: Meeting wurde nicht blockiert.');

    // 5) Raum-Konflikt: 409, kein Meeting.
    $meetings->calls = [];
    $dispatcher->bookingStatus = 'conflict';
    $dispatcher->booking = null;
    $response = $controller->block('2026-12-08T10:00:00+01:00', '2026-12-08T11:00:00+01:00', ['alice', 'bob'], 'Planning', 3);
    if ($response->getStatus() !== 409 || $meetings->calls !== []) throw new RuntimeException('block+room conflict: 409 ohne Meeting erwartet.');

    // 6) Provider nicht verfügbar: 400, kein Meeting.
    $dispatcher->provideRooms = false;
    $response = $controller->block('2026-12-08T10:00:00+01:00', '2026-12-08T11:00:00+01:00', ['alice', 'bob'], 'Planning', 3);
    if ($response->getStatus() !== 400 || $meetings->calls !== []) throw new RuntimeException('block+room ohne Provider: 400 ohne Meeting erwartet.');
    $dispatcher->provideRooms = true;

    // 6b) Slot nicht verfügbar: 409 vor jeglicher Raumbuchung (kein verwaistes RoomBookingRequestEvent).
    $meetings->available = false;
    $before = count($dispatcher->dispatched);
    $response = $controller->block('2026-12-08T10:00:00+01:00', '2026-12-08T11:00:00+01:00', ['alice', 'bob'], 'Planning', 3);
    if ($response->getStatus() !== 409) throw new RuntimeException('block+room mit belegtem Slot: 409 erwartet.');
    foreach (array_slice($dispatcher->dispatched, $before) as $e) if ($e instanceof RoomBookingRequestEvent) throw new RuntimeException('belegter Slot: kein RoomBookingRequestEvent erwartet.');
    $meetings->available = true;

    // 7) Ohne roomId bleibt das Verhalten unverändert (kein Raum-Event).
    $dispatcher->bookingStatus = 'booked';
    $before = count($dispatcher->dispatched);
    $response = $controller->block('2026-12-08T10:00:00+01:00', '2026-12-08T11:00:00+01:00', ['alice', 'bob'], 'Planning');
    if ($response->getStatus() !== 201 || isset($response->getData()['room'])) throw new RuntimeException('block ohne roomId: unverändertes Verhalten erwartet.');
    foreach (array_slice($dispatcher->dispatched, $before) as $e) if ($e instanceof RoomBookingRequestEvent) throw new RuntimeException('block ohne roomId: kein RoomBookingRequestEvent erwartet.');

    // 8) Raumkatalog: Capability ROOM_AVAILABILITY_READ -> listRooms liefert Provider-Liste.
    if (!$gateway->isRoomCatalogAvailable()) throw new RuntimeException('gateway: catalog available expected.');
    $rooms = $gateway->listRooms('alice');
    if ($rooms !== $dispatcher->catalogRooms) throw new RuntimeException('gateway: listRooms muss die Provider-Antwort liefern.');
    $catalogEvent = null;
    foreach ($dispatcher->dispatched as $e) if ($e instanceof RoomCatalogQueryEvent) $catalogEvent = $e;
    if ($catalogEvent === null) throw new RuntimeException('gateway: RoomCatalogQueryEvent wurde nicht dispatched.');
    if ($catalogEvent->consumerAppId() !== 'flzcalendar' || $catalogEvent->actorUid() !== 'alice'
        || $catalogEvent->requestedContractVersion() !== RoomCatalogQueryEvent::CONTRACT_VERSION)
    {
        throw new RuntimeException('gateway: Katalog-Event-Felder falsch.');
    }

    // 9) Katalog ohne Provider-Capability: fail-closed, leere Liste.
    $dispatcher->provideCatalog = false;
    if ($gateway->isRoomCatalogAvailable()) throw new RuntimeException('gateway: catalog unavailable expected without capability.');
    if ($gateway->listRooms('alice') !== []) throw new RuntimeException('gateway: listRooms ohne Provider muss [] liefern.');
    $dispatcher->provideCatalog = true;

    // 10) Endpoint meeting#rooms: 200 mit available+rooms; ohne View-Recht 403.
    $response = $controller->rooms();
    if ($response->getStatus() !== 200) throw new RuntimeException('rooms: 200 erwartet.');
    $data = $response->getData();
    if (($data['available'] ?? null) !== true || ($data['rooms'] ?? null) !== $dispatcher->catalogRooms)
    {
        throw new RuntimeException('rooms: Antwort muss available + rooms enthalten.');
    }
    $access->view = false;
    $response = $controller->rooms();
    if ($response->getStatus() !== 403) throw new RuntimeException('rooms: ohne canView 403 erwartet.');
    $access->view = true;

    echo "RoomBooking consumer contract passed\n";
}
