<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Controller;

use DateTimeImmutable;
use InvalidArgumentException;
use OCA\FlzCalendar\AppInfo\Application;
use OCA\FlzCalendar\Exception\MeetingSlotUnavailableException;
use OCA\FlzCalendar\Http\LocalizedErrorResponseFactory;
use OCA\FlzCalendar\Permission\CalendarCapabilityService;
use OCA\FlzCalendar\Service\CalendarAccessService;
use OCA\FlzCalendar\Service\MeetingService;
use OCA\FlzCalendar\Service\RoomBookingGateway;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

/**
 * Zweck: Stellt Suche sowie gemeinsame Anlage, Bearbeitung und Löschung von Meetings als abgesicherten API-Vertrag bereit.
 * Zusammenspiel: MeetingFinder -> MeetingController -> CalendarAccessService/MeetingService.
 * Vertrag: Sichtbare Kalender dürfen durchsucht werden; Schreiben erfordert Bearbeitungsrecht für jede Zielperson.
 */
final class MeetingController extends Controller {
    private CalendarCapabilityService $capabilities;

    public function __construct(IRequest $request, private CalendarAccessService $access, private MeetingService $meetings, private RoomBookingGateway $rooms, private LoggerInterface $logger, private LocalizedErrorResponseFactory $errors, ?CalendarCapabilityService $capabilities = null) {
        parent::__construct(Application::APP_ID, $request);
        $this->capabilities = $capabilities ?? new CalendarCapabilityService($access);
    }

    #[NoAdminRequired]
    public function gaps(string $start, array $employeeUids, int $durationMinutes = 60): JSONResponse {
        if (!$this->capabilities->canRead()) return $this->denied();
        try {
            $uids = $this->validUids($employeeUids, $durationMinutes);
            $canBlockAll = array_reduce($uids, fn(bool $allowed, string $uid): bool => $allowed && $this->capabilities->canManageEntry($uid), true);
            return new JSONResponse(['gaps' => $this->meetings->gaps(new DateTimeImmutable($start), $uids, $durationMinutes), 'canBlockAll' => $canBlockAll]);
        } catch (\Throwable) {
            return $this->errors->create('invalid_meeting_search', 'Teilnehmende, Kalenderwoche oder Dauer sind ungültig.', Http::STATUS_BAD_REQUEST);
        }
    }

    #[NoAdminRequired]
    public function rooms(): JSONResponse {
        if (!$this->capabilities->canRead()) return $this->denied();
        $actorUid = $this->access->currentUser()?->getUID() ?? '';
        return new JSONResponse([
            'available' => $this->rooms->isRoomCatalogAvailable(),
            'rooms' => $this->rooms->listRooms($actorUid),
        ]);
    }

    #[NoAdminRequired]
    public function block(string $start, string $end, array $employeeUids, string $title, int $roomId = 0): JSONResponse {
        if (!$this->capabilities->canRead()) return $this->denied();
        try {
            $startsAt = new DateTimeImmutable($start); $endsAt = new DateTimeImmutable($end);
            $durationMinutes = (int)(($endsAt->getTimestamp() - $startsAt->getTimestamp()) / 60);
            $uids = $this->validUids($employeeUids, $durationMinutes);
            foreach ($uids as $uid) if (!$this->capabilities->canManageEntry($uid)) return $this->denied();
            $actorUid = $this->access->currentUser()?->getUID() ?? '';
            // Optionale Direktbuchung (flzrooms V1, fail-closed): Verfügbarkeit zuerst
            // prüfen, dann Raum buchen — so entsteht bei belegtem Slot keine verwaiste
            // Raumbuchung. Restrisiko: zwischen Vorprüfung und Meeting-Schreibzugriff
            // kann ein Race ein verwaiste Raumbuchung erzeugen (durch Actor stornierbar).
            $room = null;
            if ($roomId > 0) {
                if (!$this->meetings->isAvailable($startsAt, $endsAt, $uids)) {
                    return $this->errors->create('meeting_slot_unavailable', 'Das gewählte Zeitfenster ist nicht mehr verfügbar.', Http::STATUS_CONFLICT);
                }
                if (!$this->rooms->isRoomBookingAvailable()) {
                    return $this->errors->create('room_booking_unavailable', 'Der Raumbuchungsdienst ist nicht verfügbar.', Http::STATUS_BAD_REQUEST);
                }
                $room = $this->rooms->bookRoom($roomId, $startsAt, $endsAt, $title, $actorUid);
                if ($room['status'] === 'conflict') {
                    return $this->errors->create('room_conflict', 'Der Raum ist zu diesem Zeitpunkt bereits belegt.', Http::STATUS_CONFLICT);
                }
                if ($room['status'] === 'denied') {
                    return $this->denied();
                }
                if ($room['status'] !== 'booked') {
                    return $this->errors->create('room_booking_failed', 'Der Raum konnte nicht gebucht werden.', Http::STATUS_BAD_REQUEST);
                }
            }
            $data = ['ids' => $this->meetings->block($startsAt, $endsAt, $uids, $title, $actorUid)];
            if ($room !== null) $data['room'] = $room;
            return new JSONResponse($data, Http::STATUS_CREATED);
        } catch (MeetingSlotUnavailableException) {
            return $this->errors->create('meeting_slot_unavailable', 'Das gewählte Zeitfenster ist nicht mehr verfügbar.', Http::STATUS_CONFLICT);
        } catch (InvalidArgumentException) {
            return $this->errors->create('invalid_meeting', 'Teilnehmende, Zeitraum oder Titel sind ungültig.', Http::STATUS_BAD_REQUEST);
        } catch (\Throwable $error) {
            $this->logger->error('Meeting konnte nicht für alle blockiert werden.', ['exception' => $error]);
            return $this->errors->create('meeting_block_failed', 'Das Meeting konnte nicht für alle blockiert werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    #[NoAdminRequired]
    public function update(string $meetingUid, string $start, string $end, string $title): JSONResponse {
        if (!$this->capabilities->canRead()) return $this->denied();
        try {
            $entries = $this->meetings->entries($meetingUid);
            if ($entries === []) return $this->errors->create('meeting_not_found', 'Das Meeting wurde nicht gefunden.', Http::STATUS_NOT_FOUND);
            foreach ($entries as $entry) if (!$this->capabilities->canManageEntry($entry->employeeUid())) return $this->denied();
            $actorUid = $this->access->currentUser()?->getUID() ?? '';
            return new JSONResponse(['ids' => $this->meetings->update($meetingUid, new DateTimeImmutable($start), new DateTimeImmutable($end), $title, $actorUid)]);
        } catch (MeetingSlotUnavailableException) {
            return $this->errors->create('meeting_slot_unavailable', 'Das gewählte Zeitfenster ist nicht mehr verfügbar.', Http::STATUS_CONFLICT);
        } catch (InvalidArgumentException) {
            return $this->errors->create('invalid_meeting', 'Meeting, Zeitraum oder Titel sind ungültig.', Http::STATUS_BAD_REQUEST);
        } catch (\Throwable $error) {
            $this->logger->error('Meeting konnte nicht gemeinsam bearbeitet werden.', ['exception' => $error]);
            return $this->errors->create('meeting_update_failed', 'Das Meeting konnte nicht gemeinsam bearbeitet werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    #[NoAdminRequired]
    public function delete(string $meetingUid): JSONResponse {
        if (!$this->capabilities->canRead()) return $this->denied();
        try {
            $entries = $this->meetings->entries($meetingUid);
            if ($entries === []) return $this->errors->create('meeting_not_found', 'Das Meeting wurde nicht gefunden.', Http::STATUS_NOT_FOUND);
            foreach ($entries as $entry) if (!$this->capabilities->canManageEntry($entry->employeeUid())) return $this->denied();
            $this->meetings->delete($meetingUid);
            return new JSONResponse(['deleted' => true]);
        } catch (InvalidArgumentException) {
            return $this->errors->create('invalid_meeting', 'Die Meeting-Kennung ist ungültig.', Http::STATUS_BAD_REQUEST);
        } catch (\Throwable $error) {
            $this->logger->error('Meeting konnte nicht gemeinsam gelöscht werden.', ['exception' => $error]);
            return $this->errors->create('meeting_delete_failed', 'Das Meeting konnte nicht gemeinsam gelöscht werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    /** @return list<string> */
    private function validUids(array $employeeUids, int $durationMinutes): array {
        $uids = array_values(array_unique(array_map('strval', $employeeUids)));
        if (count($uids) < 2 || count($uids) > 20 || $durationMinutes < 15 || $durationMinutes > 480) throw new InvalidArgumentException();
        $visible = array_fill_keys(array_column($this->access->visibleEmployees(), 'uid'), true);
        foreach ($uids as $uid) if (!isset($visible[$uid])) throw new InvalidArgumentException();
        return $uids;
    }

    private function denied(): JSONResponse { return $this->errors->create('forbidden', 'Keine Berechtigung.', Http::STATUS_FORBIDDEN); }
}
