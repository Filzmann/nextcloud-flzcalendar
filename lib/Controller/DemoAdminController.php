<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Controller;

use OCA\FlzCalendar\AppInfo\Application;
use OCA\FlzCalendar\Http\LocalizedErrorResponseFactory;
use OCA\FlzCalendar\Service\CalendarDemoPackService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * Zweck: Installiert das Kalender-Demo-Pack ausschließlich nach einer bestätigten Adminaktion.
 * Vertrag: Nextcloud-Admin- und CSRF-Schutz bleiben aktiv; die aktive Sitzung wird serverseitig geprüft.
 */
final class DemoAdminController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private CalendarDemoPackService $demoPack,
        private LoggerInterface $logger,
        private LocalizedErrorResponseFactory $errors,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    public function install(): JSONResponse {
        if (!$this->isAdmin()) return $this->errors->create('forbidden', 'Keine Berechtigung.', Http::STATUS_FORBIDDEN);
        try {
            return new JSONResponse(['result' => $this->demoPack->install()]);
        } catch (\Throwable $error) {
            $this->logger->error('Kalender-Demo-Pack konnte nicht installiert werden.', ['exception' => $error]);
            return $this->errors->create('demo_pack_install_failed', 'Das Kalender-Demo-Pack konnte nicht installiert werden.', Http::STATUS_BAD_REQUEST);
        }
    }

    /**
     * Räumt das Demo-Pack ausschließlich nach ausdrücklicher Bestätigung durch einen Nextcloud-Admin auf.
     * Vertrag: Nur das JSON-Boolean true bestätigt; serverseitiger Admin-Check und CSRF-Schutz bleiben aktiv.
     */
    public function cleanup(mixed $confirmed = false): JSONResponse {
        if (!$this->isAdmin()) return $this->errors->create('forbidden', 'Keine Berechtigung.', Http::STATUS_FORBIDDEN);
        if ($confirmed !== true) return $this->errors->create('demo_cleanup_unconfirmed', 'Die Bereinigung muss ausdrücklich bestätigt werden.', Http::STATUS_BAD_REQUEST);
        try {
            return new JSONResponse(['result' => $this->demoPack->cleanup()]);
        } catch (\Throwable $error) {
            $this->logger->error('Kalender-Demo-Pack konnte nicht bereinigt werden.', ['exception' => $error]);
            return $this->errors->create('demo_pack_cleanup_failed', 'Das Kalender-Demo-Pack konnte nicht entfernt werden.', Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    private function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && $this->groups->isAdmin($user->getUID());
    }
}
