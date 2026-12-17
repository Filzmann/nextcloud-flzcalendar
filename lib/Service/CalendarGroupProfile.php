<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Service;

/** Zweck: Leitet sichtbare Fachrollen und nur für BO/EB gültige Bürobereiche aus Nextcloud-Gruppen ab. */
final class CalendarGroupProfile
{
    public function __construct(private OrganizationRuntime $organization)
    {
    }

    public function get(array $groupIds): array {
        $definition = $this->organization->organization();
        if ($definition === null)
        {
            // Standalone-Fallback:Gruppennamen sind zugleich die Rollenfilter.
            $roles = array_values($groupIds);
            return ['roles' => $roles, 'areas' => [], 'clusters' => $roles];
        }
        $calendarRoles = array_filter($definition->roles(), static fn(array $role): bool => $role['calendarVisible']);
        uasort($calendarRoles, static function (array $left, array $right): int {
            $order = $left['sortOrder'] <=> $right['sortOrder'];
            return $order !== 0 ? $order : strcmp($left['groupId'], $right['groupId']);
        });
        $roles = array_values(array_intersect(array_column($calendarRoles, 'groupId'), $groupIds));
        $hasAreaRole = array_filter($roles, $definition->roleIsAreaScopedByGroup(...)) !== [];
        $areas = $hasAreaRole
            ? array_values(array_intersect($definition->areaGroupIds(), $groupIds))
            : [];
        $clusters = [];
        foreach ($roles as $role) {
            foreach ($areas ?: [''] as $area) $clusters[] = $area === '' ? $role : $role . '#' . $area;
        }
        return ['roles' => $roles, 'areas' => $areas, 'clusters' => $clusters];
    }
}
