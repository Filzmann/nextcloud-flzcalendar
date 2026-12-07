<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Service;

use DateTimeImmutable;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilities;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilityQueryEvent;
use OCA\FlzRooms\PublicApi\V1\RoomBookingRequestEvent;
use OCP\EventDispatcher\IEventDispatcher;

/**
 * Zweck: Optionaler Consumer des flzrooms-Vertrags für Direktbuchung
 * (Capabilities ROOM_AVAILABILITY_READ / ROOM_BOOKING_WRITE, öffentlicher
 * V1-Eventvertrag RoomBookingRequestEvent).
 *
 * Vertrag: Fail-closed — ohne flz_organization-Capability-Discovery oder ohne
 * installiertes flzrooms ist keine Raumbuchung verfügbar und es wird kein
 * Event dispatched, das ein fremder Provider beantworten könnte. Die
 * serverseitige Rechteprüfung liegt beim Provider (flzrooms).
 */
final class RoomBookingGateway
{
    private const PROVIDER_APP_ID = 'flzrooms';

    public function __construct(
        private IEventDispatcher $events,
        private CalendarAccessService $access,
    ) {
    }

    public function isRoomBookingAvailable(): bool
    {
        if (!class_exists(IntegrationCapabilityQueryEvent::class) || !class_exists(RoomBookingRequestEvent::class))
        {
            return false;
        }
        $query = new IntegrationCapabilityQueryEvent([IntegrationCapabilities::ROOM_BOOKING_WRITE]);
        $this->events->dispatchTyped($query);
        return in_array(self::PROVIDER_APP_ID, $query->providersFor(IntegrationCapabilities::ROOM_BOOKING_WRITE), true);
    }

    /**
     * Bucht einen Raum über den öffentlichen flzrooms-V1-Vertrag im Namen von
     * subjectUid. Zeiten werden im lokalen flzrooms-Format Y-m-d\TH:i übergeben.
     *
     * @return array{status: string, booking: array<string, mixed>|null}
     */
    public function bookRoom(int $roomId, DateTimeImmutable $start, DateTimeImmutable $end, string $title, string $subjectUid): array
    {
        if (!class_exists(RoomBookingRequestEvent::class))
        {
            return ['status' => 'unavailable', 'booking' => null];
        }
        $actorUid = $this->access->currentUser()?->getUID() ?? '';
        $event = new RoomBookingRequestEvent(
            'flzcalendar',
            RoomBookingRequestEvent::CONTRACT_VERSION,
            $roomId,
            $start->format('Y-m-d\TH:i'),
            $end->format('Y-m-d\TH:i'),
            'Meeting',
            $title,
            $subjectUid,
            $actorUid,
        );
        $this->events->dispatchTyped($event);
        return ['status' => $event->status(), 'booking' => $event->booking()];
    }
}
