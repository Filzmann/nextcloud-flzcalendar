<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Listener;

use OCA\FlzCalendar\Repository\CalendarEntryRepository;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Meldet die eigenen Dienste und Termine (Kalendereinträge) als
 * PlannedLoadInterval an flz_kapazitaet (öffentlicher planned-load-V1-Vertrag),
 * damit die DPA-Absicherung um bereits geplante Stunden gekürzt werden kann.
 * Read-only: es werden keine Kalendereinträge verändert; ohne ladbare
 * Vertragsklassen (flz_kapazitaet nicht installiert) bleibt der Event unbeantwortet.
 */
class PlannedLoadQueryListener implements IEventListener {
    private const SOURCE = 'flzcalendar';

    public function __construct(private CalendarEntryRepository $entries) {}

    /**
     * Seam: Überschreibbar für Tests, um den „Provider fehlt"-Zweig zu testen.
     */
    protected function providerAvailable(): bool
    {
        return class_exists('OCA\\FlzKapazitaet\\PublicApi\\V1\\PlannedLoadQueryEvent')
            && class_exists('OCA\\FlzKapazitaet\\PublicApi\\V1\\PlannedLoadInterval');
    }

    public function handle(Event $event): void {
        if (!$this->providerAvailable()) return;
        if (!$event instanceof \OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadQueryEvent) return;

        foreach ($event->employeeUids() as $uid) {
            foreach ($this->entries->findRange($event->start(), $event->end(), [$uid]) as $entry) {
                $start = $entry->start();
                $end = $entry->end();
                if ($end <= $start) continue;
                $hundredths = (int)round(($end->getTimestamp() - $start->getTimestamp()) / 36);
                if ($hundredths <= 0) continue;
                $event->add(new \OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadInterval($uid, self::SOURCE, $start, $end, $hundredths));
            }
        }
    }
}
