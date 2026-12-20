<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCA\FlzCalendar\AppInfo\Application;
use OCA\FlzCalendar\Model\CalendarEntry;
use OCA\FlzCalendar\Repository\CalendarEntryRepository;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzCalendar\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert das neutrale Kalender-Demo-Pack idempotent und räumt es vollständig wieder auf.
 * Zusammenspiel: Admin-Endpunkt oder OCC-Command -> CalendarDemoPackService -> gebündeltes flz_shared-Provisioning und CalendarEntryRepository.
 * Vertrag: Konten und Gruppen werden vollständig geprüft, bevor das Provisioning die erste Änderung ausführt.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf app-eigene Daten und die über die
 * gemeinsame Suite-Demokonto-Registry registrierten Demokonten; setActive() setzt nur den app-eigenen AppConfig-Status.
 */
final class CalendarDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'flzcalendar-demo';
    private const SEED_ACTOR = 'demo-seed';
    private const ACTIVE_KEY = 'demo_content_active';

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private CalendarEntryRepository $entries,
        private DemoFixtureCatalog $fixtures,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /** @return array{accounts:array{createdUsers:int,reusedUsers:int,createdGroups:int},createdCalendars:int,skippedCalendars:int} */
    public function install(): array {
        $fixtures = $this->fixtures->all();
        $accounts = $this->accounts->provision(self::PACK_ID, array_map(static fn(array $fixture): array => [
            'uid' => $fixture['uid'],
            'displayName' => $fixture['name'],
            'groups' => $fixture['groups'],
        ], $fixtures));

        $monday = new DateTimeImmutable('monday this week 08:00', new DateTimeZone('Europe/Berlin'));
        $utc = new DateTimeZone('UTC');
        $createdCalendars = 0;
        $skippedCalendars = 0;
        foreach ($fixtures as $index => $fixture) {
            if ($this->entries->existsCreatedByForEmployee(self::SEED_ACTOR, $fixture['uid'], $monday, $monday->modify('+7 days'))) {
                $skippedCalendars++;
                continue;
            }
            $day = $monday->modify('+' . ($index % 5) . ' days');
            $shiftId = $this->entries->save(CalendarEntry::get([
                'employeeUid' => $fixture['uid'],
                'start' => $day->setTimezone($utc),
                'end' => $day->modify('+8 hours')->setTimezone($utc),
                'type' => 'shift',
            ]), self::SEED_ACTOR);
            $this->entries->save(CalendarEntry::get([
                'employeeUid' => $fixture['uid'],
                'start' => $day->modify('+2 hours')->setTimezone($utc),
                'end' => $day->modify('+3 hours')->setTimezone($utc),
                'type' => 'appointment',
                'title' => 'Neutraler Teamtermin',
                'parentEntryId' => $shiftId,
            ]), self::SEED_ACTOR);
            $this->entries->save(CalendarEntry::get([
                'employeeUid' => $fixture['uid'],
                'start' => $day->modify('+10 hours')->setTimezone($utc),
                'end' => $day->modify('+11 hours')->setTimezone($utc),
                'type' => 'appointment',
                'title' => 'Neutraler Sperrtermin',
            ]), self::SEED_ACTOR);
            $createdCalendars++;
        }

        $this->setActive(true);
        return compact('accounts', 'createdCalendars', 'skippedCalendars');
    }

    /**
     * Entfernt ausschließlich die app-eigenen Demo-Kalendereinträge (Actor 'demo-seed') und ruft das Cleanup
     * der registrierten Demokonten/Demo-Gruppen des Packs über die gemeinsame Suite-Registry auf.
     * Idempotent; Fremdeinträge und Fremdkonten werden weder hier noch im Provisioning-Service angefasst.
     *
     * @return array{deletedEntries:int,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $deletedEntries = $this->entries->deleteCreatedBy(self::SEED_ACTOR);
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['deletedEntries' => $deletedEntries] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }
}
