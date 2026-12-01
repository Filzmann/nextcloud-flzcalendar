<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Service;

use InvalidArgumentException;
use OCA\FlzCalendar\AppInfo\Application;
use OCP\IAppConfig;
use OCP\IGroupManager;

/**
 * Zweck: Standalone-Fallback für die Kalender-Sichtbarkeit, solange keine
 * Organisationsdefinition aus flz_organization vorliegt (z. B. frische
 * Store-Installation). Default ist die admin-Gruppe, damit der Kalender nie
 * leer startet. Sobald eine Organisation konfiguriert ist, bleibt die
 * Organisationsdefinition die alleinige Quelle (kein zweiter Wahrheitsstand).
 */
final class CalendarOnboardingService
{
    public const CONFIG_KEY = 'calendar_visible_groups';
    private const DEFAULT_GROUPS = ['admin'];

    public function __construct(
        private IAppConfig $config,
        private IGroupManager $groups,
        private OrganizationRuntime $organization,
    )
    {
    }

    /** True, sobald eine gültige Organisationsdefinition bereitsteht. */
    public function organizationConfigured(): bool
    {
        return $this->organization->organization() !== null;
    }

    /** @return list<string> */
    public function assignedGroups(): array
    {
        $raw = $this->config->getValueString(Application::APP_ID, self::CONFIG_KEY, '');
        if ($raw === '')
        {
            return self::DEFAULT_GROUPS;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded))
        {
            return self::DEFAULT_GROUPS;
        }
        $gids = array_values(array_unique(array_filter(array_map('strval', $decoded))));
        return $gids === [] ? self::DEFAULT_GROUPS : $gids;
    }

    /**
     * @param list<string> $gids
     * @return list<string> die persistierte Zuordnung
     */
    public function saveAssignedGroups(array $gids): array
    {
        $clean = array_values(array_unique(array_filter(array_map('strval', $gids))));
        if ($clean === [])
        {
            throw new InvalidArgumentException('Mindestens eine Gruppe muss zugeordnet werden.');
        }
        foreach ($clean as $gid)
        {
            if ($this->groups->get($gid) === null)
            {
                throw new InvalidArgumentException('Unbekannte Gruppe: ' . $gid);
            }
        }
        $this->config->setValueString(Application::APP_ID, self::CONFIG_KEY, (string) json_encode($clean));
        return $clean;
    }
}
