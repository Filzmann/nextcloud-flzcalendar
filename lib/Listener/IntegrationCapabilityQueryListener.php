<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Listener;

use OCA\FlzCalendar\AppInfo\Application;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilities;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilityQueryEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/** @template-implements IEventListener<IntegrationCapabilityQueryEvent> */
final class IntegrationCapabilityQueryListener implements IEventListener {
    public function handle(Event $event): void {
        // Guard: Pruefe, ob die Event-Klasse existiert
        if (!class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilityQueryEvent')) {
            return;
        }

        if (!$event instanceof IntegrationCapabilityQueryEvent) return;

        // Guard: Pruefe, ob die IntegrationCapabilities-Klasse existiert
        if (!class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilities')) {
            return;
        }

        $event->provide(Application::APP_ID, [
            IntegrationCapabilities::SCHEDULE_CONFLICT_READ,
            IntegrationCapabilities::SCHEDULE_BLOCK_WRITE,
        ]);
    }
}
