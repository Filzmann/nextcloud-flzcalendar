<?php
translation('flzcalendar');
\OCP\Util::addScript('flzcalendar', 'shared/app-shell');
\OCP\Util::addScript('flzcalendar', 'shared/components');
\OCP\Util::addScript('flzcalendar', 'shared/api-client');
\OCP\Util::addScript('flzcalendar', 'shared/model');
\OCP\Util::addScript('flzcalendar', 'shared/repository');
\OCP\Util::addScript('flzcalendar', 'shared/ui');
\OCP\Util::addScript('flzcalendar', 'models/calendar-entry');
\OCP\Util::addScript('flzcalendar', 'models/organization');
\OCP\Util::addScript('flzcalendar', 'repositories/calendar-repository');
\OCP\Util::addScript('flzcalendar', 'shared/l10n');
\OCP\Util::addScript('flzcalendar', 'modules/calendar-date');
\OCP\Util::addScript('flzcalendar', 'modules/holiday-calendar');
\OCP\Util::addScript('flzcalendar', 'modules/calendar-state');
\OCP\Util::addScript('flzcalendar', 'modules/calendar-timeline');
\OCP\Util::addScript('flzcalendar', 'modules/entry-workflow');
\OCP\Util::addScript('flzcalendar', 'modules/meeting-capabilities');
\OCP\Util::addScript('flzcalendar', 'components/calendar-filters');
\OCP\Util::addScript('flzcalendar', 'components/calendar-cell');
\OCP\Util::addScript('flzcalendar', 'components/entry-dialog');
\OCP\Util::addScript('flzcalendar', 'components/meeting-finder');
\OCP\Util::addScript('flzcalendar', 'components/shift-defaults');
\OCP\Util::addScript('flzcalendar', 'components/shift-calendar-sync');
\OCP\Util::addScript('flzcalendar', 'components/external-calendars');
\OCP\Util::addScript('flzcalendar', 'components/tab-navigation');
\OCP\Util::addScript('flzcalendar', 'components/week-navigation');
\OCP\Util::addScript('flzcalendar', 'components/week-table');
\OCP\Util::addScript('flzcalendar', 'components/onboarding-banner');
\OCP\Util::addScript('flzcalendar', 'main');
\OCP\Util::addStyle('flzcalendar', 'style');
?>
<div id="flzcalendar-app" class="flz-calendar-app flz-app-shell">
    <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flzcalendar"></div>
<?php require __DIR__ . '/partials/frontend/header.php'; ?>
<?php require __DIR__ . '/partials/frontend/notice.php'; ?>
<?php require __DIR__ . '/partials/frontend/tabs.php'; ?>
    <section id="flz-calendar-calendar-view" role="tabpanel" aria-labelledby="flz-calendar-tab-calendar">
<?php require __DIR__ . '/partials/frontend/panel-filters.php'; ?>
<?php require __DIR__ . '/partials/frontend/view-overview.php'; ?>
    </section>
<?php require __DIR__ . '/partials/frontend/back-to-top.php'; ?>
    <?php echo $this->inc('partials/frontend/settings'); ?>
    <?php echo $this->inc('partials/frontend/entry-dialog'); ?>
    <?php echo $this->inc('partials/frontend/meeting-dialog'); ?>
</div>
