<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Controller;

use OCA\FlzCalendar\AppInfo\Application;
use OCA\FlzCalendar\Http\LocalizedErrorResponseFactory;
use OCA\FlzCalendar\Service\CalendarOnboardingService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * Zweck: Admin-Onboarding für die Store-Standalone-Installation — listet vorhandene
 * Nextcloud-Gruppen und lässt Admins die dem Kalender zugeordneten Gruppen wählen.
 * Vertrag: nur bestätigte Nextcloud-Admins; Zuordnung wird serverseitig gegen den
 * GroupManager validiert; Default ist die admin-Gruppe.
 */
final class OnboardingAdminController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private CalendarOnboardingService $onboarding,
        private LocalizedErrorResponseFactory $errors,
        private LoggerInterface $logger,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoCSRFRequired]
    public function show(): JSONResponse {
        if (!$this->isAdmin()) return $this->errors->create('forbidden', 'Keine Berechtigung.', Http::STATUS_FORBIDDEN);
        $assigned = $this->onboarding->assignedGroups();
        $groups = [];
        foreach ($this->groups->search('') as $group) {
            $groups[] = [
                'gid' => $group->getGID(),
                'displayName' => $group->getDisplayName(),
                'members' => count($group->getUsers()),
                'assigned' => in_array($group->getGID(), $assigned, true),
            ];
        }
        usort($groups, static fn(array $a, array $b): int => strnatcasecmp($a['gid'], $b['gid']));
        return new JSONResponse([
            'configured' => $this->onboarding->organizationConfigured(),
            'assigned' => $assigned,
            'groups' => $groups,
        ]);
    }

    #[NoCSRFRequired]
    public function save(): JSONResponse {
        if (!$this->isAdmin()) return $this->errors->create('forbidden', 'Keine Berechtigung.', Http::STATUS_FORBIDDEN);
        $groups = $this->request->getParam('groups', []);
        if (!is_array($groups)) return $this->errors->create('invalid_groups', 'Ungültige Gruppenliste.', Http::STATUS_BAD_REQUEST);
        try {
            $assigned = $this->onboarding->saveAssignedGroups($groups);
        } catch (\InvalidArgumentException $error) {
            return $this->errors->create('invalid_groups', $error->getMessage(), Http::STATUS_BAD_REQUEST);
        } catch (\Throwable $error) {
            $this->logger->error('Kalender-Gruppenzuordnung konnte nicht gespeichert werden.', ['exception' => $error]);
            return $this->errors->create('onboarding_save_failed', 'Die Gruppenzuordnung konnte nicht gespeichert werden.', Http::STATUS_BAD_REQUEST);
        }
        return new JSONResponse(['assigned' => $assigned, 'configured' => $this->onboarding->organizationConfigured()]);
    }

    private function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && $this->groups->isAdmin($user->getUID());
    }
}
