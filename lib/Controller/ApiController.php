<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Controller;

use DateTimeImmutable;
use InvalidArgumentException;
use OCA\FlzCalendar\AppInfo\Application;
use OCA\FlzCalendar\Http\LocalizedErrorResponseFactory;
use OCA\FlzCalendar\Permission\CalendarCapabilityService;
use OCA\FlzCalendar\Service\CalendarAccessService;
use OCA\FlzCalendar\Service\CalendarService;
use OCA\FlzCalendar\Service\CalendarSettingsService;
use OCA\FlzCalendar\Service\CalendarPreferenceService;
use OCA\FlzCalendar\Service\RecurringAppointmentService;
use OCA\FlzCalendar\Service\OrganizationHolidayCalendarService;
use OCA\FlzCalendar\Service\ShiftCalendarSyncService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

final class ApiController extends Controller {
    private CalendarCapabilityService $capabilities;

    public function __construct(
        IRequest $request,
        private CalendarAccessService $access,
        private CalendarService $calendar,
        private CalendarSettingsService $settingsService,
        private CalendarPreferenceService $preferences,
        private RecurringAppointmentService $recurrences,
        private ShiftCalendarSyncService $shiftSync,
        private OrganizationHolidayCalendarService $holidays,
        private LoggerInterface $logger,
        private LocalizedErrorResponseFactory $errors,
        ?CalendarCapabilityService $capabilities = null,
    ) {
        parent::__construct(Application::APP_ID, $request);
        $this->capabilities = $capabilities ?? new CalendarCapabilityService($access);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function week(string $start): JSONResponse {
        if (!$this->capabilities->canRead()) return $this->denied();
        try {
            $date = new DateTimeImmutable($start);
            $employees = $this->access->visibleEmployees();
            $response = $this->withViewContext($this->calendar->week($date, $employees), $employees);
            return new JSONResponse($response);
        } catch (\Throwable $error) {
            $this->logger->error('Wochenansicht konnte nicht aufgebaut werden.', ['exception' => $error]);
            return $this->errors->create('week_load_failed', 'Der Wochenplan konnte nicht geladen werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function range(string $start, string $end): JSONResponse {
        if (!$this->capabilities->canRead()) return $this->denied();
        try {
            $rangeStart = $this->date($start);
            $rangeEnd = $this->date($end);
            $employees = $this->access->visibleEmployees();
            $response = $this->withViewContext($this->calendar->range($rangeStart, $rangeEnd, $employees), $employees);
            return new JSONResponse($response);
        } catch (\Throwable $error) {
            $this->logger->error('Kalenderbereich konnte nicht aufgebaut werden.', ['exception' => $error]);
            return $this->errors->create('range_load_failed', 'Der Monatsplan konnte nicht geladen werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    #[NoAdminRequired]
    public function create(
        string $employeeUid,
        string $start,
        string $end,
        string $type,
        string $title = '',
        string $recurrenceFrequency = '',
        int $recurrenceInterval = 1,
        string $recurrenceUntil = '',
        array $recurrenceWeekdays = [],
        string $recurrenceTimezone = '',
    ): JSONResponse {
        $payload = compact('employeeUid', 'start', 'end', 'type', 'title');
        if ($recurrenceFrequency === '') return $this->save(null, $payload);
        if (!$this->capabilities->canCreateEntry($employeeUid, $type)) return $this->denied();
        try {
            $ids = $this->recurrences->create($payload, [
                'frequency' => $recurrenceFrequency,
                'interval' => $recurrenceInterval,
                'until' => $recurrenceUntil,
                'weekdays' => $recurrenceWeekdays,
                'timezone' => $recurrenceTimezone,
            ], $this->access->currentUser()?->getUID() ?? '');
            return new JSONResponse(['id' => $ids[0], 'ids' => $ids, 'seriesCount' => count($ids)]);
        } catch (InvalidArgumentException) {
            return $this->errors->create('invalid_recurrence', 'Die Terminserie ist ungültig.', Http::STATUS_BAD_REQUEST);
        } catch (\Throwable $error) {
            $this->logger->error('Terminserie konnte nicht angelegt werden.', ['exception' => $error]);
            return $this->errors->create('recurrence_save_failed', 'Die Terminserie konnte nicht gespeichert werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    #[NoAdminRequired]
    public function update(int $id, string $employeeUid, string $start, string $end, string $type, string $title = '', string $seriesScope = 'occurrence'): JSONResponse {
        $existing = $this->calendar->existing($id);
        if (!$this->capabilities->canEditEntry($existing->employeeUid(), $existing->type())) return $this->denied();
        if ($employeeUid !== $existing->employeeUid()) {
            return $this->errors->create('entry_owner_immutable', 'Kalendereinträge können keiner anderen Person neu zugeordnet werden.', Http::STATUS_CONFLICT);
        }
        if ($existing->meetingUid() !== null) {
            return $this->errors->create('meeting_managed_together', 'Gemeinsame Meetings werden zusammen bearbeitet.', Http::STATUS_CONFLICT);
        }
        if ($seriesScope === 'series') {
            if ($existing->seriesUid() === null) return $this->errors->create('entry_not_recurring', 'Der Termin gehört zu keiner Serie.', Http::STATUS_BAD_REQUEST);
            $seriesEntries = $this->recurrences->seriesEntries($existing->seriesUid());
            foreach ($seriesEntries as $seriesEntry) if (!$this->capabilities->canEditEntry($seriesEntry->employeeUid(), $seriesEntry->type())) return $this->denied();
            try {
                $ids = $this->recurrences->updateSeries($existing, compact('employeeUid', 'start', 'end', 'type', 'title'), $this->access->currentUser()?->getUID() ?? '');
                return new JSONResponse(['id' => $id, 'ids' => $ids, 'seriesCount' => count($ids)]);
            } catch (InvalidArgumentException) {
                return $this->errors->create('invalid_recurrence', 'Die Terminserie ist ungültig.', Http::STATUS_BAD_REQUEST);
            } catch (\Throwable $error) {
                $this->logger->error('Terminserie konnte nicht geändert werden.', ['exception' => $error]);
                return $this->errors->create('recurrence_save_failed', 'Die Terminserie konnte nicht gespeichert werden.', Http::STATUS_BAD_REQUEST);
            }
        }
        if ($seriesScope !== 'occurrence') return $this->errors->create('invalid_series_scope', 'Der Serienumfang ist ungültig.', Http::STATUS_BAD_REQUEST);
        return $this->save($id, compact('employeeUid', 'start', 'end', 'type', 'title'));
    }

    #[NoAdminRequired]
    public function delete(int $id, string $childMode = '', string $seriesScope = 'occurrence'): JSONResponse {
        try {
            $entry = $this->calendar->existing($id);
        } catch (\Throwable) {
            return $this->errors->create('entry_not_found', 'Der Kalendereintrag wurde nicht gefunden.', Http::STATUS_NOT_FOUND);
        }
        if (!$this->capabilities->canDeleteEntry($entry->employeeUid(), $entry->type())) return $this->denied();
        if ($entry->meetingUid() !== null) {
            return $this->errors->create('meeting_deleted_together', 'Gemeinsame Meetings werden zusammen gelöscht.', Http::STATUS_CONFLICT);
        }
        if ($seriesScope === 'series') {
            if ($entry->seriesUid() === null) return $this->errors->create('entry_not_recurring', 'Der Termin gehört zu keiner Serie.', Http::STATUS_BAD_REQUEST);
            $seriesEntries = $this->recurrences->seriesEntries($entry->seriesUid());
            foreach ($seriesEntries as $seriesEntry) if (!$this->capabilities->canDeleteEntry($seriesEntry->employeeUid(), $seriesEntry->type())) return $this->denied();
            try {
                $this->recurrences->deleteSeries($entry->seriesUid());
                return new JSONResponse(['deleted' => true, 'seriesScope' => 'series']);
            } catch (\Throwable $error) {
                $this->logger->error('Terminserie konnte nicht gelöscht werden.', ['exception' => $error]);
                return $this->errors->create('recurrence_delete_failed', 'Die Terminserie konnte nicht gelöscht werden.', Http::STATUS_BAD_REQUEST);
            }
        }
        if ($seriesScope !== 'occurrence') return $this->errors->create('invalid_series_scope', 'Der Serienumfang ist ungültig.', Http::STATUS_BAD_REQUEST);
        try {
            $preview = $this->calendar->deletionPreview($id);
            if ($entry->type() === 'shift' && $preview['children'] !== [] && $childMode === '') {
                return new JSONResponse(['confirmationRequired' => true, 'children' => $preview['children']], Http::STATUS_CONFLICT);
            }
            $this->calendar->delete($id, $childMode);
            return new JSONResponse(['deleted' => true, 'childMode' => $childMode]);
        } catch (\Throwable) {
            return $this->errors->create('entry_delete_failed', 'Der Kalendereintrag konnte nicht gelöscht werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    #[NoAdminRequired]
    public function preferences(): JSONResponse {
        if (!$this->capabilities->canRead()) return $this->denied();
        $user = $this->access->currentUser();
        return new JSONResponse([
            'filters' => $this->preferencesFor($this->access->visibleEmployees()),
            'shiftDefaults' => $this->preferences->shiftDefaults($user?->getUID() ?? ''),
            'calendarSync' => $this->shiftSync->status($user?->getUID() ?? ''),
        ]);
    }

    #[NoAdminRequired]
    public function savePreferences(array $filters): JSONResponse {
        $user = $this->access->currentUser();
        if ($user === null) return $this->denied();
        $employees = $this->access->visibleEmployees();
        [$uids, $roles, $areas] = $this->filterOptions($employees);
        return new JSONResponse(['filters' => $this->preferences->saveFilterDefault($user->getUID(), $filters, $uids, $roles, $areas)]);
    }

    #[NoAdminRequired]
    public function saveShiftDefaults(array $shiftDefaults): JSONResponse {
        $user = $this->access->currentUser();
        if ($user === null) return $this->denied();
        return new JSONResponse(['shiftDefaults' => $this->preferences->saveShiftDefaults($user->getUID(), $shiftDefaults)]);
    }

    #[NoAdminRequired]
    public function saveCalendarSync(bool $enabled): JSONResponse {
        $user = $this->access->currentUser();
        if ($user === null) return $this->denied();
        try {
            return new JSONResponse(['calendarSync' => $this->shiftSync->configure($user->getUID(), $enabled)]);
        } catch (\Throwable $error) {
            $this->logger->error('Persönliche Kalendersynchronisation konnte nicht geändert werden.', ['exception' => $error]);
            return $this->errors->create('calendar_sync_failed', 'Die persönliche Kalendersynchronisation konnte nicht geändert werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    private function save(?int $id, array $payload): JSONResponse {
        $type = (string)($payload['type'] ?? 'appointment');
        $allowed = $id === null
            ? $this->capabilities->canCreateEntry($payload['employeeUid'], $type)
            : $this->capabilities->canEditEntry($payload['employeeUid'], $type);
        if (!$allowed) {
            return $this->denied();
        }
        try {
            $user = $this->access->currentUser();
            return new JSONResponse(['id' => $this->calendar->save($payload, $id, $user?->getUID() ?? '')]);
        } catch (InvalidArgumentException) {
            return $this->errors->create('invalid_calendar_entry', 'Der Kalendereintrag ist ungültig.', Http::STATUS_BAD_REQUEST);
        } catch (\Throwable) {
            return $this->errors->create('invalid_calendar_entry', 'Der Kalendereintrag ist ungültig.', Http::STATUS_BAD_REQUEST);
        }
    }

    private function denied(): JSONResponse {
        return $this->errors->create('forbidden', 'Keine Berechtigung.', Http::STATUS_FORBIDDEN);
    }

    private function date(string $value): DateTimeImmutable {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Ungültiges Kalenderdatum.');
        }
        return $date;
    }

    private function withViewContext(array $response, array $employees): array {
        $uid = $this->access->currentUser()?->getUID() ?? '';
        $response['currentUserProfile'] = $this->access->currentProfile();
        $response['defaultFilters'] = $this->preferencesFor($employees);
        $response['shiftDefaults'] = $this->preferences->shiftDefaults($uid);
        $response['calendarSync'] = $this->shiftSync->status($uid);
        $response['organization'] = $this->settingsService->organization();
        $response['organizationConfigured'] = $this->settingsService->organizationConfigured();
        $response['isAdmin'] = $this->access->isAdminUser();
        $response['holidayCalendars'] = $this->holidayCalendars($response);
        return $response;
    }

    private function holidayCalendars(array $response): array {
        $start = $this->date((string)($response['start'] ?? ''));
        $end = $this->date((string)($response['end'] ?? ''));
        if ($end <= $start) throw new InvalidArgumentException('Ungültiger Kalenderbereich.');
        $lastVisibleDay = $end->modify('-1 day');
        $calendars = [];
        for ($year = (int)$start->format('Y'); $year <= (int)$lastVisibleDay->format('Y'); $year++) {
            $snapshot = $this->holidays->tryForYear($year);
            if ($snapshot !== null) {
                $calendars[] = $snapshot->toArray();
            }
        }
        return $calendars;
    }

    private function preferencesFor(array $employees): ?array {
        $user = $this->access->currentUser();
        if ($user === null) return null;
        [$uids, $roles, $areas] = $this->filterOptions($employees);
        return $this->preferences->filterDefault($user->getUID(), $uids, $roles, $areas);
    }

    private function filterOptions(array $employees): array {
        return [
            array_values(array_unique(array_column($employees, 'uid'))),
            array_values(array_unique(array_merge(...array_map(static fn(array $employee): array => $employee['roles'], $employees)))),
            array_values(array_unique(array_merge(...array_map(static fn(array $employee): array => $employee['areas'], $employees)))),
        ];
    }

}
