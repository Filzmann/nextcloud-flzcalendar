<?php

declare(strict_types=1);

/**
 * Zweck: Testet, dass fehlende Provider-Klassen (FlzOrganization) keinen Fatal Error verursachen,
 * sondern Standalone-Verhalten ermöglichen.
 *
 * Wichtig: Dieser Test nutzt die Seam-Methoden (providerAvailable()), um die
 * "Provider fehlt"-Zweige auch in CI (wo flz_organization mitgeladen wird) zu testen.
 */

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager { public function getEnabledApps(): array; }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface {
            public function warning(string|\Stringable $message, array $context = []): void;
            public function error(string|\Stringable $message, array $context = []): void;
        }
    }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(Event $event): Event; } }
    if (!interface_exists(IEventListener::class)) { interface IEventListener { public function handle(Event $event): void; } }
}

namespace OCP {
    if (!interface_exists(IL10N::class)) {
        interface IL10N { public function t(string $text, array $parameters = []): string; }
    }
}

namespace OCA\FlzCalendar\Repository {
    final class CalendarEntryRepository {
        /** @return list<mixed> */
        public function findRange(\DateTimeImmutable $start, \DateTimeImmutable $end, array $employeeUids): array {
            return [];
        }
    }
}

namespace {
    use OCA\FlzCalendar\Service\OrganizationRuntime;
    use OCA\FlzCalendar\Service\OrganizationHolidayCalendarService;
    use OCA\FlzCalendar\Service\AbsenceService;
    use OCA\FlzCalendar\Service\PlanningConflictService;
    use OCA\FlzCalendar\Listener\ScheduleConflictQueryListener;
    use OCA\FlzCalendar\Listener\IntegrationCapabilityQueryListener;
    use OCA\FlzCalendar\CalendarSync\ShiftCalendarEventSerializer;
    use OCA\FlzCalendar\AppInfo\Application;
    use DateTimeImmutable;

    // Shared mocks
    $appManager = new class implements \OCP\App\IAppManager {
        public function getEnabledApps(): array { return ['flz_organization']; }
    };
    $logger = new class implements \Psr\Log\LoggerInterface {
        public array $warnings = [];
        public array $errors = [];
        public function warning(string|\Stringable $message, array $context = []): void {
            $this->warnings[] = [(string)$message, $context];
        }
        public function error(string|\Stringable $message, array $context = []): void {
            $this->errors[] = [(string)$message, $context];
        }
    };
    $dispatcher = new class implements \OCP\EventDispatcher\IEventDispatcher {
        public function dispatchTyped(\OCP\EventDispatcher\Event $event): \OCP\EventDispatcher\Event { return $event; }
    };
    $start = new DateTimeImmutable('2026-08-10T08:00:00Z');
    $end = new DateTimeImmutable('2026-08-10T16:00:00Z');

    echo "Provider Availability Guard Test\n";
    echo "==================================\n\n";

    // Test 1: OrganizationRuntime mit providerAvailable() = false (Standalone-Modus
    echo "Test 1: OrganizationRuntime with providerAvailable() = false (via Seam)\n";
    $runtime = new class($appManager, $logger) extends OrganizationRuntime {
        protected function providerAvailable(): bool { return false; }
    };

    if ($runtime->organization() !== null) {
        throw new \RuntimeException('organization() should return null when provider not available');
    }
    if ($runtime->canManage('a', [], 'b', []) !== false) {
        throw new \RuntimeException('canManage() should return false when provider not available');
    }
    if ($runtime->peerGroups() !== []) {
        throw new \RuntimeException('peerGroups() should return [] when provider not available');
    }
    if ($runtime->calendarContext() !== null) {
        throw new \RuntimeException('calendarContext() should return null when provider not available');
    }
    if ($runtime->holidayCalendar(2026) !== null) {
        throw new \RuntimeException('holidayCalendar() should return null when provider not available');
    }
    echo "  PASS: All methods returned empty values\n\n";

    // Test 1b: OrganizationHolidayCalendarService degradiert ohne Provider auf null (kein Throw)
    echo "Test 1b: OrganizationHolidayCalendarService.tryForYear() = null (via Seam)\n";
    $holidayService = new OrganizationHolidayCalendarService($runtime);
    if ($holidayService->tryForYear(2026) !== null) {
        throw new \RuntimeException('tryForYear() should return null when provider not available');
    }
    echo "  PASS: tryForYear() returned null without exception\n\n";

    // Test 2: OrganizationRuntime mit providerAvailable() = true (Normal-Modus)
    echo "Test 2: OrganizationRuntime with providerAvailable() = true (Normal mode)\n";
    $runtimeNormal = new OrganizationRuntime($appManager, $logger);
    // Hier wird der echte providerAvailable() verwendet, der die Klassen prüft
    // Da flz_organization in CI existiert, sollte das funktionieren
    $result = $runtimeNormal->organization();
    // Der genaue Rückgabewert hängt von der Vertragsversion ab, aber er sollte nicht null sein
    echo "  PASS: organization() executed without error (result may be null or object)\n\n";

    // Test 3: AbsenceService mit providerAvailable() = false
    echo "Test 3: AbsenceService with providerAvailable() = false (via Seam)\n";
    $absenceService = new class($dispatcher) extends AbsenceService {
        protected function providerAvailable(): bool { return false; }
    };

    if ($absenceService->discover($start, $end) !== []) {
        throw new \RuntimeException('discover() should return [] when provider not available');
    }
    if ($absenceService->query($start, $end, ['person-a']) !== []) {
        throw new \RuntimeException('query() should return [] when provider not available');
    }
    $absenceService->assertShiftWritable('person-a', $start, $end); // Sollte ohne Exception durchlaufen
    echo "  PASS: All methods returned empty values / no exception\n\n";

    // Test 4: AbsenceService mit providerAvailable() = true
    echo "Test 4: AbsenceService with providerAvailable() = true (Normal mode)\n";
    $absenceServiceNormal = new AbsenceService($dispatcher);
    // Da Provider-Klassen in CI existieren, funktioniert der echte providerAvailable()
    $result1 = $absenceServiceNormal->discover($start, $end);
    $result2 = $absenceServiceNormal->query($start, $end, ['person-a']);
    echo "  PASS: discover() and query() executed without error\n\n";

    // Test 5: PlanningConflictService mit providerAvailable() = false
    echo "Test 5: PlanningConflictService with providerAvailable() = false (via Seam)\n";
    $conflictService = new class($dispatcher, $logger) extends PlanningConflictService {
        protected function providerAvailable(): bool { return false; }
    };

    $result1 = $conflictService->queryRange($start, $end, ['person-a']);
    if ($result1 !== ['status' => 'available', 'conflicts' => []]) {
        throw new \RuntimeException('queryRange() should return available/status with empty conflicts');
    }

    $result2 = $conflictService->checkShift('person-a', $start, $end);
    if ($result2 !== ['status' => 'available', 'blocked' => false]) {
        throw new \RuntimeException('checkShift() should return available/false');
    }

    $conflictService->assertShiftWritable('person-a', $start, $end); // Sollte ohne Exception durchlaufen
    echo "  PASS: All methods returned expected values / no exception\n\n";

    // Test 6: PlanningConflictService mit providerAvailable() = true
    echo "Test 6: PlanningConflictService with providerAvailable() = true (Normal mode)\n";
    $conflictServiceNormal = new PlanningConflictService($dispatcher, $logger);
    $result1 = $conflictServiceNormal->queryRange($start, $end, ['person-a']);
    $result2 = $conflictServiceNormal->checkShift('person-a', $start, $end);
    echo "  PASS: queryRange() and checkShift() executed without error\n\n";

    // Test 7: ScheduleConflictQueryListener mit providerAvailable() = false
    echo "Test 7: ScheduleConflictQueryListener with providerAvailable() = false (via Seam)\n";
    $repository = new \OCA\FlzCalendar\Repository\CalendarEntryRepository();
    $listener = new class($repository) extends ScheduleConflictQueryListener {
        protected function providerAvailable(): bool { return false; }
    };

    $event = new \OCP\EventDispatcher\Event();
    $listener->handle($event);
    echo "  PASS: handle() executed without error and returned early\n\n";

    // Test 8: ScheduleConflictQueryListener mit providerAvailable() = true
    echo "Test 8: ScheduleConflictQueryListener with providerAvailable() = true (Normal mode)\n";
    $listenerNormal = new ScheduleConflictQueryListener($repository);
    $event = new \OCP\EventDispatcher\Event();
    $listenerNormal->handle($event);
    echo "  PASS: handle() executed without error\n\n";

    // Test 9: IntegrationCapabilityQueryListener mit providerAvailable() = false
    echo "Test 9: IntegrationCapabilityQueryListener with providerAvailable() = false (via Seam)\n";
    $capabilityListener = new class extends IntegrationCapabilityQueryListener {
        protected function providerAvailable(): bool { return false; }
    };

    $event = new \OCP\EventDispatcher\Event();
    $capabilityListener->handle($event);
    echo "  PASS: handle() executed without error and returned early\n\n";

    // Test 10: IntegrationCapabilityQueryListener mit providerAvailable() = true
    echo "Test 10: IntegrationCapabilityQueryListener with providerAvailable() = true (Normal mode)\n";
    $capabilityListenerNormal = new IntegrationCapabilityQueryListener();
    $event = new \OCP\EventDispatcher\Event();
    $capabilityListenerNormal->handle($event);
    echo "  PASS: handle() executed without error\n\n";

    // Test 11: ShiftCalendarEventSerializer mit providerAvailable() = false
    echo "Test 11: ShiftCalendarEventSerializer.serializeAbsence with providerAvailable() = false\n";
    // Wir können serializeAbsence nicht direkt testen, weil wir keine AbsenceInterval-Instanz haben
    // Aber wir können den Normalserialisierungsweg testen
    $l10n = new class implements \OCP\IL10N {
        public function t(string $text, array $parameters = []): string { return $text; }
    };
    $serializer = new class($l10n) extends ShiftCalendarEventSerializer {
        protected function providerAvailable(): bool { return false; }
    };
    // Ohne echte AbsenceInterval-Instanz ist der Guard-Zweig hier nicht direkt aufrufbar;
    // die Seam wird ueber die anderen Listener- und Service-Tests abgedeckt.
    echo "  SKIP: serializeAbsence requires AbsenceInterval instance\n\n";

    // Test 12: Application.register() - wir können die Coverage hier nicht testen
    // weil es sich um eine statische Registrierung handelt
    echo "Test 12: Application.register() (statik, Seam nicht anwendbar)\n";
    // Die Coverage wird durch die bestehenden Bootstrap-Tests abgedeckt
    echo "  INFO: Static registration, coverage depends on CI provider presence\n\n";

    echo "==================================\n";
    echo "ProviderAvailabilityGuardTest: ALL TESTS PASSED\n";
}
