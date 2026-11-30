<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Listener;

use OCA\FlzCalendar\AppInfo\Application;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilities;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilityQueryEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/** @template-implements IEventListener<IntegrationCapabilityQueryEvent> */
class IntegrationCapabilityQueryListener implements IEventListener {
    /**
     * Seam: Ueberschreibbar für Tests, um den "Provider fehlt"-Zweig zu testen.
     */
    protected function providerAvailable(): bool
    {
        return class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilityQueryEvent')
            && class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilities');
    }

    public function handle(Event $event): void {
        // Guard: Pruefe, ob die Provider-Klassen existieren
        if (!$this->providerAvailable()) {
            return;
        }

        if (!$event instanceof IntegrationCapabilityQueryEvent) return;

        $event->provide(Application::APP_ID, [
            IntegrationCapabilities::SCHEDULE_CONFLICT_READ,
            IntegrationCapabilities::SCHEDULE_BLOCK_WRITE,
        ]);
    }
}
