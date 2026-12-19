<?php

declare(strict_types=1);

$indexTemplate = flzcalendar_template_source(dirname(__DIR__, 2));
$partials = array_map(static fn(string $name): string|false => file_get_contents(__DIR__ . '/../../templates/partials/frontend/' . $name . '.php'), ['settings', 'entry-dialog', 'meeting-dialog']);
$template = $indexTemplate === false || in_array(false, $partials, true) ? false : $indexTemplate . implode('', $partials);
$css = file_get_contents(__DIR__ . '/../../css/style.css');
$info = file_get_contents(__DIR__ . '/../../appinfo/info.xml');
if ($template === false || $css === false || $info === false) throw new RuntimeException('UI-Dateien konnten nicht gelesen werden.');
$l = (object)['t' => '$l->t'];
foreach (['partials/frontend/settings', 'partials/frontend/entry-dialog', 'partials/frontend/meeting-dialog'] as $partial) if (!str_contains($indexTemplate, "echo \$this->inc('{$partial}')")) throw new RuntimeException("Template-Partial fehlt: {$partial}");
if (str_contains($info, '<app>') || str_contains($info, '<navigations>')) throw new RuntimeException('Standalone-Appvertrag fehlt.');
foreach (['role="tablist"', 'id="flz-calendar-tab-calendar"', 'id="flz-calendar-tab-settings"', 'id="flz-calendar-settings-view"', 'id="flz-calendar-shift-defaults-form"', 'id="flz-calendar-calendar-sync-form"', 'id="flz-calendar-calendar-sync-enabled"', 'Der Abgleich ist standardmäßig aktiv', 'Termine und Urlaube werden nicht synchronisiert', 'Änderungen im Zielkalender werden überschrieben', 'id="flz-calendar-external-calendars-heading"', 'data-external-connect="kopano"', 'data-external-connect="google"', 'data-external-connect="apple"', 'data-external-connect="manual"', 'Der Kopano-Betreiber muss CalDAV per HTTPS erlauben', 'id="flz-calendar-external-calendar-dialog"', 'Zugangsdaten werden verschlüsselt', '<details id="flz-calendar-filters" class="flz-calendar-filters flz-details">', 'aria-controls="flz-calendar-filter-panel"', 'id="flz-calendar-filter-panel" class="flz-calendar-filter-grid" role="group"', 'id="flz-calendar-close-filters"', 'id="flz-calendar-filter-status"', 'id="flz-calendar-save-default"', 'id="flz-calendar-reset-selection"', "$l->t('Auswahl zurücksetzen')", 'id="flz-calendar-entry-dialog"', 'id="flz-calendar-recurrence-fields"', 'id="flz-calendar-recurrence-frequency"', 'id="flz-calendar-recurrence-interval"', 'id="flz-calendar-recurrence-until"', 'name="flz-calendar-recurrence-weekday"', 'id="flz-calendar-meeting-dialog"', 'id="flz-calendar-meeting-duration"', 'id="flz-calendar-meeting-title"', 'class="flz-calendar-overview"', 'class="flz-calendar-overview-header"', 'class="flz-calendar-button-icon icon-calendar-dark" aria-hidden="true"', "\\OCP\\Util::addScript('flzcalendar', 'models/organization')", "\\OCP\\Util::addScript('flzcalendar', 'modules/calendar-date')", "\\OCP\\Util::addScript('flzcalendar', 'modules/calendar-state')", "\\OCP\\Util::addScript('flzcalendar', 'modules/entry-workflow')", "\\OCP\\Util::addScript('flzcalendar', 'modules/meeting-capabilities')", "\\OCP\\Util::addScript('flzcalendar', 'components/calendar-filters')", "\\OCP\\Util::addScript('flzcalendar', 'components/calendar-cell')", "\\OCP\\Util::addScript('flzcalendar', 'components/entry-dialog')", "\\OCP\\Util::addScript('flzcalendar', 'components/meeting-finder')", "\\OCP\\Util::addScript('flzcalendar', 'components/shift-defaults')", "\\OCP\\Util::addScript('flzcalendar', 'components/shift-calendar-sync')", "\\OCP\\Util::addScript('flzcalendar', 'components/external-calendars')", "\\OCP\\Util::addScript('flzcalendar', 'components/tab-navigation')", "\\OCP\\Util::addScript('flzcalendar', 'components/week-navigation')", "\\OCP\\Util::addScript('flzcalendar', 'components/week-table')"] as $contract) {
    if (!str_contains($template, $contract)) throw new RuntimeException("Kompakter Filtervertrag fehlt: {$contract}");
}
foreach (["\\OCP\\Util::addScript('flzcalendar', 'shared/app-shell')", "\\OCP\\Util::addScript('flzcalendar', 'shared/components')", "\\OCP\\Util::addScript('flzcalendar', 'shared/api-client')", "\\OCP\\Util::addScript('flzcalendar', 'shared/model')", "\\OCP\\Util::addScript('flzcalendar', 'shared/repository')", "\\OCP\\Util::addScript('flzcalendar', 'shared/ui')"] as $contract) {
    if (!str_contains($template, $contract)) throw new RuntimeException("App-lokaler Shared-UI-Vertrag fehlt: {$contract}");
}
if (strpos($template, "\\OCP\\Util::addScript('flzcalendar', 'shared/app-shell');") === false
    || strpos($template, "\\OCP\\Util::addScript('flzcalendar', 'shared/components');") !== strpos($template, "\\OCP\\Util::addScript('flzcalendar', 'shared/app-shell');") + strlen("\\OCP\\Util::addScript('flzcalendar', 'shared/app-shell');") + 1) {
    throw new RuntimeException('shared/components muss direkt nach shared/app-shell registriert werden.');
}
if (!str_contains($template, 'class="flz-calendar-app flz-app-shell"')) throw new RuntimeException('Der App-Root traegt nicht die Shell-Basis-Klasse flz-app-shell.');
if (!str_contains($template, 'class="flz-calendar-tabs flz-tabs" role="tablist"')) throw new RuntimeException('Die Tablist traegt nicht die Basis-Klasse flz-tabs.');
$appShell = (string)file_get_contents(__DIR__ . '/../../js/shared/app-shell.js');
foreach (['.flz-app-shell{', '.flz-app-shell [hidden]', '.flz-app-shell :focus-visible', '.flz-tabs{', '.flz-tabs [role="tab"]', '.flz-tabs [role="tab"][aria-selected="true"]'] as $contract) {
    if (!str_contains($appShell, $contract)) throw new RuntimeException("App-Shell-Vertrag fehlt in shared/app-shell.js: {$contract}");
}
foreach (['id="flz-calendar-period-week"', 'id="flz-calendar-period-month"', 'id="flz-calendar-month-number"', 'id="flz-calendar-calendar-tables"', "$l->t('Ansichtszeitraum')"] as $contract) {
    if (!str_contains($template, $contract)) throw new RuntimeException("Monatsansicht-Vertrag fehlt: {$contract}");
}
foreach (['id="flz-calendar-back-to-top"', 'class="flz-calendar-back-to-top"', "$l->t('Nach oben')"] as $contract) {
    if (!str_contains($template, $contract)) throw new RuntimeException("Mobiler Rücksprung fehlt: {$contract}");
}
if (!str_contains($template, "\\OCP\\Util::addScript('flzcalendar', 'modules/calendar-timeline')")) throw new RuntimeException('Zeitachsenmodul fehlt im Template.');
if (!str_contains($template, "\\OCP\\Util::addScript('flzcalendar', 'modules/holiday-calendar')")) throw new RuntimeException('Datengetriebenes Feiertagsmodul wird nicht vor der Kalendermatrix geladen.');
if (str_contains($template, 'berlin-public-holidays')) throw new RuntimeException('Manuelle Berliner Feiertagsberechnung wird weiterhin geladen.');
foreach (['data-orgsuite data-suite="flz" data-current-app="flzcalendar"'] as $contract) {
    if (!str_contains($template, $contract)) throw new RuntimeException("Suite-Navigationsvertrag fehlt: {$contract}");
}
if (str_contains($template, "addScript('orgsuite'") || str_contains($template, "addStyle('orgsuite'")) throw new RuntimeException('Direkte OrgSuite-Assetkopplung vorhanden.');
if (preg_match('/^\\s*(?:script|style)\\s*\\(/m', $template) === 1) throw new RuntimeException('Veralteter globaler Templatehelfer gefunden.');
if (!str_contains($template, 'erscheinen als feste Dienste im Kalender')) throw new RuntimeException('Standarddienst-Erklaerung fehlt in den Einstellungen.');
// Shell-Basis (Vollbreite, Hoehe, Hintergrund, Scrolling, [hidden], Fokus) kommt aus
// .flz-app-shell (js/shared/app-shell.js): Die App-Root-Regel dupliziert keine Basis-Deklarationen mehr.
if (preg_match('/\.flz-calendar-app\s*\{[^}]*(?<![a-zA-Z-])(box-sizing|width|max-width|height|min-height|overflow-y|overflow-x|background|color)\s*:/s', $css) === 1) throw new RuntimeException('App-Root dupliziert die Shell-Basis aus .flz-app-shell.');
foreach (['overflow: auto; scrollbar-gutter: stable both-edges;', 'width: max-content', 'min-width: 0', 'table-layout: auto', '.flz-calendar-filter-grid', '.flz-calendar-selection-actions', 'height: auto !important', '.flz-calendar-dialog:not([open])', 'max-height: calc(100vh - 24px)', '.flz-calendar-dialog button:focus-visible', '.flz-calendar-recurrence__options', '.flz-calendar-quick-add', '.flz-calendar-quick-add[data-tooltip]::after', '.flz-calendar-meeting-people', '.flz-calendar-tabs', '.flz-calendar-shift-default-row', '.flz-calendar-provider-grid', '.flz-calendar-provider-card', '.flz-calendar-external-fields', '.flz-calendar-overview-header', 'white-space: nowrap', '.flz-calendar-settings-view { display: grid; gap: 12px; width: 100%; max-width: none', '.flz-calendar-entry--blocked { border: 2px solid var(--color-error)', 'background: var(--color-error)', 'color: var(--color-error-text)'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Scroll-/Layoutvertrag fehlt: {$contract}");
}
foreach (['.flz-calendar-cell-entries { display: grid', 'repeating-linear-gradient'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Zeitachsen-Layoutvertrag fehlt: {$contract}");
}
foreach (['.flz-calendar-calendar tbody th[scope="row"]', '.flz-calendar-person-heading', 'position: sticky', 'inset-inline-start: 0', '.flz-calendar-weekend', '.flz-calendar-holiday', '.flz-calendar-outside-month', '.flz-calendar-period-matrix'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Fixierter Monatslayoutvertrag fehlt: {$contract}");
}
foreach (['.flz-calendar-calendar th.flz-calendar-compact-day', '.flz-calendar-calendar td.flz-calendar-compact-day', '.flz-calendar-cell-entries:empty', 'min-width: 4.5rem', 'min-height: 0'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Adaptiver Sondertagvertrag fehlt: {$contract}");
}
foreach (['.flz-calendar-app { display: flex; flex-direction: column;', '#flz-calendar-calendar-view { display: flex; flex: 1 1 auto; min-height: 0; flex-direction: column;', '.flz-calendar-overview { display: flex; flex: 1 1 auto; min-height: 0; flex-direction: column;', '.flz-calendar-calendar-tables, .flz-calendar-period-matrix { flex: 1 1 auto; min-height: 0;', '.flz-calendar-calendar thead th.flz-calendar-compact-day { width: 4.5rem; min-width: 4.5rem; max-width: 4.5rem;'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Ständig zugänglicher Tabellen-Scrollvertrag fehlt: {$contract}");
}
foreach (['.flz-calendar-navigation button { max-width: 100%; height: auto; white-space: normal; overflow-wrap: anywhere;', '.flz-calendar-period-toggle { display: inline-flex; flex-wrap: wrap; max-width: 100%;'] as $contract) {
    if (!str_contains($css, $contract)) {
        throw new RuntimeException("Lange übersetzte Navigationsbeschriftungen sind nicht layoutstabil: {$contract}");
    }
}
foreach (['.flz-calendar-filters { position: relative;', '.flz-calendar-filter-grid { position: absolute;', 'max-height: min(32rem, calc(100dvh - var(--header-height, 50px) - 8rem))', 'overflow: auto;', 'z-index: 40'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Überlagernder, scrollbar erreichbarer Filtervertrag fehlt: {$contract}");
}
foreach (['.flz-calendar-calendar-tables { display: flex; overflow: hidden;', '.flz-calendar-period-matrix { display: flex; min-width: 0; overflow: hidden;', '.flz-calendar-table-wrap { flex: 1 1 auto; width: 100%; max-width: 100%; min-width: 0; height: auto; max-height: none; overflow: auto;'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Viewport-fester horizontaler Scrollvertrag fehlt: {$contract}");
}
foreach (['.flz-calendar-mobile-calendar { display: none;', '@media (max-width: 700px)', '.flz-calendar-table-wrap { display: none;', '.flz-calendar-mobile-calendar { display: grid;', '.flz-calendar-mobile-day > summary', '.flz-calendar-mobile-holiday', '.flz-calendar-mobile-person', '.flz-calendar-mobile-cell .flz-calendar-icon-button', '.flz-calendar-navigation #flz-calendar-toggle-view { display: none;', 'min-height: 44px', 'min-width: 44px !important'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Echte mobile Kalenderdarstellung fehlt: {$contract}");
}
foreach (['.flz-calendar-back-to-top { display: none;', '#flz-calendar-calendar-view, .flz-calendar-overview, .flz-calendar-calendar-tables, .flz-calendar-period-matrix { flex: none; min-height: auto; overflow: visible;', '.flz-calendar-back-to-top { display: inline-flex; position: fixed;', 'min-width: 44px;', 'min-height: 44px;'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Einzelner mobiler Vertikalscroller oder Rücksprung fehlt: {$contract}");
}
foreach (['grid-template-areas:', '"period period"', '"previous next"', '#flz-calendar-previous-period { grid-area: previous;', '#flz-calendar-next-period { grid-area: next;', '.flz-calendar-tabs button,', '.flz-calendar-filter-grid button,', '.flz-calendar-dialog__actions button { min-height: 44px;'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Mobile Navigation oder Touch-Ziele sind nicht stabil: {$contract}");
}
foreach (['.flz-calendar-dialog__hint {', 'background: var(--color-error)', '.flz-calendar-entry__title { display: block; overflow: visible', '.flz-calendar-calendar thead th { position: sticky; top: 0; z-index: 20', '.flz-calendar-group-heading { position: sticky; inset-inline-start: 0;'] as $contract) {
    if (!str_contains($css, $contract)) throw new RuntimeException("Abnahmefähiger Fokus-/Kontrast-/Sticky-Vertrag fehlt: {$contract}");
}
if (!str_contains($css, '.flz-calendar-dialog__hint:empty { display: none; }')) {
    throw new RuntimeException('Leere Dialogfehlermeldungen bleiben als bedeutungsloser rosa Balken sichtbar.');
}
if (!str_contains($template, 'id="flz-calendar-type" type="hidden"')) throw new RuntimeException('Der durch die Aktion festgelegte Eintragstyp wird weiterhin redundant ausgewählt.');
if (!str_contains($template, 'id="flz-calendar-employee" type="hidden"') || !str_contains($template, 'id="flz-calendar-employee-name"') || str_contains($template, '<select id="flz-calendar-employee"')) {
    throw new RuntimeException('Die bereits durch die Kalenderzelle festgelegte Person bleibt im Eintragsdialog auswählbar.');
}
if (!str_contains($css, '.flz-calendar-readonly-field { display: grid; grid-column: 1 / -1;') || !str_contains($css, '.flz-calendar-readonly-field output { display: block;')) {
    throw new RuntimeException('Die feste Personendarstellung besitzt keinen stabilen, dialogbreiten Feldrahmen.');
}
if (!str_contains($css, 'max-height: calc(100dvh - var(--header-height, 50px))')) {
    throw new RuntimeException('Der App-Root wächst über den sichtbaren Nextcloud-Inhaltsbereich hinaus.');
}
echo "LayoutSmokeTest: OK\n";
