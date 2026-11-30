<?php

declare(strict_types=1);

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager { public function getEnabledApps(): array; }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface { public function warning(string|\Stringable $message, array $context = []): void; }
    }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(Event $event): Event; } }
}

namespace {
    use OCA\FlzCalendar\Service\OrganizationRuntime;
    use OCA\FlzCalendar\Service\AbsenceService;
    use OCA\FlzCalendar\Service\PlanningConflictService;

    // Mocks
    $appManager = new class implements \OCP\App\IAppManager {
        public function getEnabledApps(): array { return []; }
    };
    $logger = new class implements \Psr\Log\LoggerInterface {
        public function warning(string|\Stringable $message, array $context = []): void {}
    };
    $dispatcher = new class implements \OCP\EventDispatcher\IEventDispatcher {
        public function dispatchTyped(\OCP\EventDispatcher\Event $event): \OCP\EventDispatcher\Event { return $event; }
    };

    // Test OrganizationRuntime - sollte funktionieren, auch wenn flz_organization nicht aktiviert ist
    $runtime = new OrganizationRuntime($appManager, $logger);
    if ($runtime->organization() !== null
        || $runtime->canManage('a', [], 'b', []) !== false
        || $runtime->peerGroups() !== []
        || $runtime->calendarContext() !== null
        || $runtime->holidayCalendar(2026) !== null) {
        throw new \RuntimeException('OrganizationRuntime must return empty values when provider is missing');
    }

    // Test AbsenceService - sollte leere Arrays zurueckgeben
    $absenceService = new AbsenceService($dispatcher);
    $start = new \DateTimeImmutable('2026-08-10T08:00:00Z');
    $end = new \DateTimeImmutable('2026-08-10T16:00:00Z');
    
    if ($absenceService->discover($start, $end) !== []
        || $absenceService->query($start, $end, ['person-a']) !== []) {
        throw new \RuntimeException('AbsenceService must return empty arrays when provider classes are missing');
    }
    $absenceService->assertShiftWritable('person-a', $start, $end); // Sollte ohne Fehler durchlaufen

    // Test PlanningConflictService - sollte leere Arrays zurueckgeben
    $conflictService = new PlanningConflictService($dispatcher, $logger);
    if ($conflictService->queryRange($start, $end, ['person-a']) !== ['status' => 'available', 'conflicts' => []]
        || $conflictService->checkShift('person-a', $start, $end) !== ['status' => 'available', 'blocked' => false]) {
        throw new \RuntimeException('PlanningConflictService must return empty/minimal values when provider classes are missing');
    }
    $conflictService->assertShiftWritable('person-a', $start, $end); // Sollte ohne Fehler durchlaufen

    echo "ProviderAvailabilityGuardTest: OK\n";
}
