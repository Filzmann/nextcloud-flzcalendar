<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$routes = file_get_contents($root . '/appinfo/routes.php');
$info = file_get_contents($root . '/appinfo/info.xml');
$controller = file_get_contents($root . '/lib/Controller/DemoAdminController.php');
$service = file_get_contents($root . '/lib/Service/CalendarDemoPackService.php');
$cleanupCommand = file_get_contents($root . '/lib/Command/CleanupDemoCommand.php');
$application = file_get_contents($root . '/lib/AppInfo/Application.php');
$listener = file_get_contents($root . '/lib/Listener/DemoContentStateChangedListener.php');
$googleController = file_get_contents($root . '/lib/Controller/GoogleOAuthAdminController.php');
$externalCalendarController = file_get_contents($root . '/lib/Controller/ExternalCalendarAdminController.php');
$calendarDefaultsController = file_get_contents($root . '/lib/Controller/CalendarDefaultsAdminController.php');
$calendarTargets = file_get_contents($root . '/lib/Service/CalendarTargetConfig.php');
$template = file_get_contents($root . '/templates/admin.php');
$script = file_get_contents($root . '/js/admin.js');
if ($routes === false || $info === false || $controller === false || $service === false || $cleanupCommand === false || $application === false || $listener === false || $googleController === false || $externalCalendarController === false || $calendarDefaultsController === false || $calendarTargets === false || $template === false || $script === false) {
    throw new RuntimeException('Kalender-Demo-Adminbestandteile fehlen.');
}
foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', "'verb' => 'POST'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Demo-Route fehlt: {$contract}");
foreach (['DemoContentPackInterface', 'function packId(', 'function cleanup(', 'function isActive(', 'function setActive(', 'DemoAccountProvisioningService', '->cleanup(', "PACK_ID = 'flzcalendar-demo'", 'demo_content_active'] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("DemoContentPackInterface-Vertrag fehlt: {$contract}");
foreach (['CalendarDemoPackService', '->cleanup()', 'flzcalendar:demo:cleanup'] as $contract) if (!str_contains($cleanupCommand, $contract)) throw new RuntimeException("Demo-Cleanup-Command delegiert nicht: {$contract}");
foreach (['DemoContentStateChangedEvent', 'DemoContentStateChangedListener'] as $contract) if (!str_contains($application, $contract)) throw new RuntimeException("DemoContentStateChangedEvent-Listener-Registrierung fehlt: {$contract}");
foreach (['DemoContentStateChangedEvent', 'setActive('] as $contract) if (!str_contains($listener, $contract)) throw new RuntimeException("Demo-Event-Listener fehlt: {$contract}");
foreach (["'google_oauth_admin#save'", "'google_oauth_admin#remove'", '/api/admin/google-oauth', "'verb' => 'PUT'", "'verb' => 'DELETE'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Google-Adminroute fehlt: {$contract}");
foreach (["'external_calendar_admin#testCalDav'", '/api/admin/external-calendars/caldav/test', "'verb' => 'POST'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("CalDAV-Adminroute fehlt: {$contract}");
foreach (["'calendar_defaults_admin#save'", '/api/admin/calendar-defaults', "'verb' => 'PUT'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Kalenderdefault-Adminroute fehlt: {$contract}");
foreach (['<admin>OCA\\FlzCalendar\\Settings\\Admin</admin>', '<admin-section>OCA\\FlzCalendar\\Settings\\AdminSection</admin-section>', '<command>OCA\\FlzCalendar\\Command\\SeedDemoCommand</command>', '<command>OCA\\FlzCalendar\\Command\\CleanupDemoCommand</command>'] as $contract) if (!str_contains($info, $contract)) throw new RuntimeException("Admin-/Command-Registrierung fehlt: {$contract}");
foreach (['CalendarDemoPackService', 'private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN'] as $contract) if (!str_contains($controller, $contract)) throw new RuntimeException("Serverseitiger Demo-Adminschutz fehlt: {$contract}");
foreach (['TemporaryAdminAccessChecker', 'hasActiveGrant('] as $obsolete) if (str_contains($controller, $obsolete)) throw new RuntimeException("Demo-Installation hängt noch von der entfallenen Adminfreigabe ab: {$obsolete}");
if (str_contains($controller, 'NoCSRFRequired')) throw new RuntimeException('Demo-Installation darf den CSRF-Schutz nicht umgehen.');
foreach (['private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN', 'saveConfiguration', 'removeConfiguration'] as $contract) if (!str_contains($googleController, $contract)) throw new RuntimeException("Serverseitiger Google-Adminschutz fehlt: {$contract}");
if (str_contains($googleController, 'NoCSRFRequired')) throw new RuntimeException('Google-Administration darf den CSRF-Schutz nicht umgehen.');
foreach (['private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN', 'testCalDavConnection'] as $contract) if (!str_contains($externalCalendarController, $contract)) throw new RuntimeException("Serverseitiger CalDAV-Testschutz fehlt: {$contract}");
if (str_contains($externalCalendarController, 'NoCSRFRequired')) throw new RuntimeException('CalDAV-Verbindungstest darf den CSRF-Schutz nicht umgehen.');
foreach (['private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN', 'targets->save('] as $contract) if (!str_contains($calendarDefaultsController, $contract)) throw new RuntimeException("Serverseitiger Kalenderdefault-Adminschutz fehlt: {$contract}");
if (str_contains($calendarDefaultsController, 'NoCSRFRequired')) throw new RuntimeException('Kalenderdefault-Administration darf den CSRF-Schutz nicht umgehen.');
foreach (['IAppConfig', 'ExternalCalendarUrlValidator', 'calendar_default_name_history', 'acceptedCalendarNames'] as $contract) {
    if (!str_contains($calendarTargets, $contract)) throw new RuntimeException("Validierter AppConfig-Kalendervertrag fehlt: {$contract}");
}
foreach (['id="flz-calendar-demo-confirm"', 'id="flz-calendar-demo-install"', 'id="flz-calendar-demo-cleanup-confirm"', 'id="flz-calendar-demo-cleanup"', 'id="flz-calendar-demo-status"', 'role="status"', 'aria-live="polite"', 'nicht automatisch installiert', 'Dienstkalender-Abgleich', 'calendarSyncStatus', 'demoActive', 'Keine Konten- oder Kalenderkennungen'] as $contract) if (!str_contains($template, $contract)) throw new RuntimeException("Demo- oder DAV-Adminoberfläche fehlt: {$contract}");
$localizationScript = "\\OCP\\Util::addScript('flzcalendar', 'shared/l10n');";
$adminScript = "\\OCP\\Util::addScript('flzcalendar', 'admin');";
$localizationPosition = strpos($template, $localizationScript);
$adminPosition = strpos($template, $adminScript);
if ($localizationPosition === false || $adminPosition === false || $localizationPosition > $adminPosition) {
    throw new RuntimeException('Die Adminoberfläche lädt ihre Lokalisierung nicht vor der Demo-Interaktion.');
}
foreach (['id="flz-calendar-kopano-caldav-heading"', 'Kopano und CalDAV', 'Der Kopano-Betreiber muss CalDAV per HTTPS bereitstellen', 'HTTP 405', 'HTTP 207'] as $contract) if (!str_contains($template, $contract)) throw new RuntimeException("Kopano-CalDAV-Adminhinweis fehlt: {$contract}");
foreach (['id="flz-calendar-kopano-test-form"', 'id="flz-calendar-kopano-test-url"', 'id="flz-calendar-kopano-test-username"', 'id="flz-calendar-kopano-test-password"', 'id="flz-calendar-kopano-test-status"', 'Verbindung testen', 'Zugangsdaten werden nicht gespeichert'] as $contract) if (!str_contains($template, $contract)) throw new RuntimeException("Administratives Kopano-Testformular fehlt: {$contract}");
foreach (['id="flz-calendar-calendar-defaults-form"', 'id="flz-calendar-calendar-default-kopano-url"', 'id="flz-calendar-calendar-default-name"', 'id="flz-calendar-calendar-defaults-status"', 'Vorhandene app-eigene Kalender'] as $contract) if (!str_contains($template, $contract)) throw new RuntimeException("Kalenderdefault-Adminformular fehlt: {$contract}");
foreach (['flz-calendar-demo-confirm', 'flz-calendar-demo-install', 'flz-calendar-demo-cleanup-confirm', 'flz-calendar-demo-cleanup', 'flz-calendar-demo-status', "'/api/admin/demo-pack/install'", "'/api/admin/demo-pack/cleanup'", '{"confirmed":true}', 'client.request(path'] as $contract) if (!str_contains($script, $contract)) throw new RuntimeException("Demo-Admininteraktion fehlt: {$contract}");
foreach (['id="flz-calendar-google-oauth-form"', 'id="flz-calendar-google-client-id"', 'id="flz-calendar-google-client-secret"', 'id="flz-calendar-google-redirect-uri"', 'id="flz-calendar-google-oauth-remove"', 'autocomplete="new-password"', 'googleOAuth'] as $contract) if (!str_contains($template, $contract)) throw new RuntimeException("Google-Adminoberfläche fehlt: {$contract}");
foreach (['<details class="flz-calendar-google-registration-guide flz-details">', 'Google-App registrieren – Schritt für Schritt', 'Google Calendar API', 'Google Auth Platform', 'Intern', 'Extern', 'https://www.googleapis.com/auth/calendar.app.created', 'Webanwendung', 'Autorisierte Weiterleitungs-URI', 'Keine autorisierten JavaScript-Quellen', 'Testnutzer', 'sieben Tage', 'https://console.cloud.google.com/', 'https://developers.google.com/workspace/calendar/api/auth', 'https://developers.google.com/identity/protocols/oauth2/web-server', 'rel="noopener noreferrer"'] as $contract) if (!str_contains($template, $contract)) throw new RuntimeException("Google-Registrierungsanleitung fehlt: {$contract}");
foreach (['initGoogleOAuth', "client.request('/api/admin/google-oauth'", "method: 'PUT'", "method: 'DELETE'", "secret.value = ''", 'navigator.clipboard.writeText'] as $contract) if (!str_contains($script, $contract)) throw new RuntimeException("Google-Admininteraktion fehlt: {$contract}");
foreach (['initCalDavTest', "client.request('/api/admin/external-calendars/caldav/test'", "method: 'POST'", "password.value = ''"] as $contract) if (!str_contains($script, $contract)) throw new RuntimeException("CalDAV-Admininteraktion fehlt: {$contract}");
foreach (['initCalendarDefaults', "client.request('/api/admin/calendar-defaults'", "method: 'PUT'", 'calendarDefaults.calendarName'] as $contract) if (!str_contains($script, $contract)) throw new RuntimeException("Kalenderdefault-Admininteraktion fehlt: {$contract}");

$style = file_get_contents($root . '/css/admin.css');
foreach (['.flz-calendar-google-registration-guide', '.flz-calendar-google-registration-guide summary:focus-visible', '.flz-calendar-google-registration-guide code'] as $contract) if ($style === false || !str_contains($style, $contract)) throw new RuntimeException("Google-Anleitungsdarstellung fehlt: {$contract}");
foreach (['.flz-calendar-kopano-test-form', '.flz-calendar-kopano-test-status.is-success', '.flz-calendar-kopano-test-status.is-error'] as $contract) if ($style === false || !str_contains($style, $contract)) throw new RuntimeException("Kopano-Testdarstellung fehlt: {$contract}");

$settings = file_get_contents($root . '/lib/Settings/Admin.php');
foreach (['ShiftCalendarReconciliationStatusService', 'GoogleOAuthService', 'CalendarTargetConfig', 'IDateTimeFormatter', 'IL10N', "l10n->t('Noch kein Hintergrundlauf erfasst')", "'calendarSyncStatus'", "'lastRunLabel'", "'googleOAuth'", "'calendarDefaults'"] as $contract) if ($settings === false || !str_contains($settings, $contract)) throw new RuntimeException("Aggregierter lokalisierter DAV-, Google- oder Kalenderdefault-Adminstatus fehlt: {$contract}");

echo "DemoAdminContractTest: OK\n";
