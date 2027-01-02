<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Service;

use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;

/**
 * Zweck: Erzwingt den gemeinsamen Rollen-/Bereichsvertrag serverseitig.
 * Zusammenspiel: Controller -> CalendarAccessService -> zentrale Organisationspolicy und dynamische Gruppenprofile.
 * Vertrag: Organigrammmitglieder lesen und bearbeiten eigene Einträge; direkte Vorgesetzte,
 * freigeschaltete Peers und native Nextcloud-Admins bearbeiten fremde Einträge.
 */
final class CalendarAccessService {
    public function __construct(
        private IGroupManager $groups,
        private IUserSession $session,
        private IUserManager $users,
        private CalendarGroupProfile $profiles,
        private OrganizationRuntime $organization,
        private CalendarOnboardingService $onboarding,
        private ?\OCA\FlzCalendar\Permission\CalendarPermissionSettings $permissions = null,
    )
    {
    }

    public function currentUser(): ?IUser {
        return $this->session->getUser();
    }

    public function isAdminUser(): bool {
        $user = $this->currentUser();
        return $user !== null && $this->groups->isAdmin($user->getUID());
    }

    public function canView(): bool
    {
        $user = $this->currentUser();
        return $user !== null && $this->canViewFor($user);
    }

    public function canViewFor(IUser $user): bool
    {
        // Standalone ohne Organisationsdefinition (beauftragt Simon, 04.12.2026): alle
        // eingeloggten Konten sehen alle Kalender; Einschränkung über Nextcloud-App-Gruppen.
        if ($this->definition() === null) return true;
        return $this->groups->isAdmin($user->getUID()) || $this->isOrganizationMember($this->groupIds($user));
    }

    public function canManage(string $employeeUid): bool {
        $user = $this->currentUser();
        if ($user === null) return false;
        $target = $this->users->get($employeeUid);
        if ($target === null) return false;

        $actorGroups = $this->groupIds($user);
        $isAdmin = $this->groups->isAdmin($user->getUID());
        // Standalone ohne Organisationsdefinition: eigene Kalender verwaltbar, fremde nicht.
        if ($this->definition() === null) return $isAdmin || $employeeUid === $user->getUID();
        if (!$isAdmin && !$this->isOrganizationMember($actorGroups)) return false;
        $targetGroups = $this->groupIds($target);

        return $isAdmin || $this->organization->canManage(
            $user->getUID(),
            $actorGroups,
            $employeeUid,
            $targetGroups,
        );
    }

    /** Liefert nur die für Filter und Darstellung freigegebenen Fachgruppen des aktuellen Kontos. */
    public function currentProfile(): array {
        $user = $this->currentUser();
        if ($user === null) return ['roles' => [], 'areas' => [], 'clusters' => []];

        return $this->profiles->get($this->groupIds($user));
    }

    /** @return list<array{uid:string,displayName:string,roles:list<string>,areas:list<string>,clusters:list<string>,canManage:bool}> */
    public function visibleEmployees(): array {
        if (!$this->canView()) return [];

        $byUid = [];
        $definition = $this->definition();
        if ($definition === null)
        {
            // Standalone ohne Organisationsdefinition (beauftragt Simon, 04.12.2026): alle
            // Konten sind sichtbar; die Einschränkung erfolgt über Nextcloud-App-Gruppen.
            foreach ($this->users->search('') as $user) {
                $byUid[$user->getUID()] = $user;
            }
        }
        else
        {
            foreach ($definition->roleGroupIds(static fn(array $role): bool => ($role['calendarVisible'] ?? false) === true) as $role) {
                $group = $this->groups->get($role);
                if ($group === null) continue;

                foreach ($group->getUsers() as $user) {
                    $byUid[$user->getUID()] = $user;
                }
            }
        }

        $result = [];
        foreach ($byUid as $user) {
            $ids = array_map('strval', $this->groups->getUserGroupIds($user));
            $profile = $this->profiles->get($ids);
            $result[] = [
                'uid' => $user->getUID(),
                'displayName' => $user->getDisplayName(),
                'roles' => $profile['roles'],
                'areas' => $profile['areas'],
                'clusters' => $profile['clusters'],
                'canManage' => $this->canManage($user->getUID()),
            ];
        }
        usort($result, static fn(array $a, array $b): int => strnatcasecmp($a['displayName'], $b['displayName']));

        return $result;
    }

    /**
     * Umfang eines Eintrags für den aktuellen Akteur: own (eigener Eintrag),
     * group (Eintrag gehört einer Gruppe des Akteurs, z. B. Gruppenkalender),
     * foreign (alles andere).
     */
    public function scopeForTarget(string $targetUid): string {
        $user = $this->currentUser();
        if ($user === null) return 'foreign';
        if ($targetUid === $user->getUID()) return 'own';
        if (in_array($targetUid, $this->groupIds($user), true)) return 'group';
        return 'foreign';
    }

    /**
     * Explizites app-lokales Berechtigungsraster (CalendarPermissionSettings) als
     * Ergänzung zur Organigramm-Logik: true, wenn eine Gruppe des Akteurs die
     * Capability für Typ/Umfang/Aktion des Ziels hat.
     */
    public function gridAllows(string $targetUid, string $entryType, string $action): bool {
        $user = $this->currentUser();
        if ($user === null || $this->permissions === null) return false;
        $type = $entryType === 'shift' ? 'service' : 'entry';
        $capability = \OCA\FlzCalendar\Permission\CalendarPermissionSettings::capabilityKey($type, $this->scopeForTarget($targetUid), $action);

        return $this->permissions->allows($this->groupIds($user), $capability);
    }

    /** @return list<string> */
    private function groupIds(IUser $user): array {
        return array_map('strval', $this->groups->getUserGroupIds($user));
    }

    private function isOrganizationMember(array $groupIds): bool {
        $definition = $this->definition();
        if ($definition !== null) {
            return array_intersect($groupIds, $definition->roleGroupIds()) !== [];
        }
        // Standalone-Fallback: ohne Organisationsdefinition gelten die per
        // Onboarding zugeordneten Gruppen (Default: admin).
        return array_intersect($groupIds, $this->onboarding->assignedGroups()) !== [];
    }

    private function definition(): ?CalendarOrganization
    {
        return $this->organization->organization();
    }
}
