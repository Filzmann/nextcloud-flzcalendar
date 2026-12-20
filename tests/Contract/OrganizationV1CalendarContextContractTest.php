<?php

declare(strict_types=1);

/**
 * FR-02 Consumer-Contract-Test gegen die ECHTEN flz_organization-V1-Klassen
 * (CalendarContext-Nutzung): Versionshandshake, Snapshot-Vertrag und
 * fail-closed-Verhalten von OrganizationRuntime, wenn die Provider-App nicht
 * aktiviert ist. Ergänzt tests/Service/OrganizationRuntimeTest.php (Stubs).
 */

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

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzCalendar\Service\OrganizationRuntime;
    use OCA\FlzOrganization\PublicApi\V1\CalendarContextSnapshot;
    use OCA\FlzOrganization\PublicApi\V1\Contract;
    use OCP\App\IAppManager;
    use Psr\Log\LoggerInterface;

    $fail = static function (string $message): void { throw new RuntimeException($message); };

    // --- Echter Provider-Handshake: flz_organization V1 ---
    if (Contract::APP_ID !== 'flz_organization') $fail('Contract::APP_ID muss flz_organization sein.');
    if (Contract::VERSION !== '1.0') $fail('Contract::VERSION muss 1.0 sein.');
    if (!Contract::supports('1.0')) $fail('Contract::supports muss 1.0 bestätigen.');
    foreach (['', '0.9', '1.1', '2.0'] as $version) {
        if (Contract::supports($version)) $fail('Contract::supports darf fremde Version nicht bestätigen: ' . $version);
    }

    // --- Echter CalendarContextSnapshot-Vertrag ---
    $snapshot = new CalendarContextSnapshot('DE', 'DE-BY', 'Europe/Berlin');
    if ($snapshot->contractVersion() !== Contract::VERSION) $fail('CalendarContextSnapshot::contractVersion muss Contract::VERSION liefern.');
    $array = $snapshot->toArray();
    if ($array !== ['contractVersion' => '1.0', 'countryCode' => 'DE', 'subdivisionCode' => 'DE-BY', 'timezone' => 'Europe/Berlin']) {
        $fail('CalendarContextSnapshot::toArray-Vertrag verletzt: ' . json_encode($array));
    }
    foreach ([['de', 'DE-BY', 'Europe/Berlin'], ['DE', 'XX-1', 'Europe/Berlin'], ['DE', 'DE-BY', 'Mars/Olympus']] as $args) {
        try {
            new CalendarContextSnapshot(...$args);
            $fail('CalendarContextSnapshot akzeptiert ungültigen Kontext: ' . json_encode($args));
        } catch (InvalidArgumentException) {
        }
    }

    // --- Fail-closed: Provider-App deaktiviert -> keine Daten, keine Rechte ---
    $appsDisabled = new class implements IAppManager {
        public function getEnabledApps(): array { return ['flzcalendar']; }
    };
    $logger = new class implements LoggerInterface {
        public function warning(string|\Stringable $message, array $context = []): void {}
    };
    $runtime = new OrganizationRuntime($appsDisabled, $logger);
    if ($runtime->calendarContext() !== null) $fail('calendarContext() muss ohne aktivierte Provider-App null liefern (fail-closed).');
    if ($runtime->organization() !== null) $fail('organization() muss ohne aktivierte Provider-App null liefern (fail-closed).');
    if ($runtime->canManage('a', [], 'b', []) !== false) $fail('canManage() muss ohne aktivierte Provider-App false liefern (deny-by-default).');
    if ($runtime->peerGroups() !== []) $fail('peerGroups() muss ohne aktivierte Provider-App leer liefern (fail-closed).');
    if ($runtime->holidayCalendar(2026) !== null) $fail('holidayCalendar() muss ohne aktivierte Provider-App null liefern (fail-closed).');

    echo "OrganizationV1CalendarContextContractTest: OK\n";
}
