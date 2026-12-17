import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { runInNewContext } from 'node:vm';

const execute = (relativePath, source, context) => {
    context.window.FlzCalendar ||= {};
    context.window.FlzCalendar.l10n ||= {
        locale: 'de-DE',
        date: (value, options = {}) => new Intl.DateTimeFormat('de-DE', options).format(value),
        time: (value, options = {}) => new Intl.DateTimeFormat('de-DE', { hour: '2-digit', minute: '2-digit', timeZone: 'UTC', ...options }).format(value),
        lower: value => String(value).toLocaleLowerCase('de-DE'),
        t: (message, parameters = {}) => Object.entries(parameters).reduce((text, [key, value]) => text.replaceAll(`{${key}}`, String(value)), message),
        n: (singular, plural, count) => (count === 1 ? singular : plural).replaceAll('{count}', String(count)),
    };
    return runInNewContext(source, context, {
        filename: fileURLToPath(new URL(relativePath, import.meta.url)),
    });
};

const source = readFileSync(new URL('../../js/main.js', import.meta.url), 'utf8');
const repository = readFileSync(new URL('../../js/repositories/calendar-repository.js', import.meta.url), 'utf8');
const model = readFileSync(new URL('../../js/models/calendar-entry.js', import.meta.url), 'utf8');
const organizationModel = readFileSync(new URL('../../js/models/organization.js', import.meta.url), 'utf8');
const calendarCell = readFileSync(new URL('../../js/components/calendar-cell.js', import.meta.url), 'utf8');
const calendarFilters = readFileSync(new URL('../../js/components/calendar-filters.js', import.meta.url), 'utf8');
const entryDialog = readFileSync(new URL('../../js/components/entry-dialog.js', import.meta.url), 'utf8');
const meetingFinder = readFileSync(new URL('../../js/components/meeting-finder.js', import.meta.url), 'utf8');
const shiftDefaults = readFileSync(new URL('../../js/components/shift-defaults.js', import.meta.url), 'utf8');
const shiftCalendarSync = readFileSync(new URL('../../js/components/shift-calendar-sync.js', import.meta.url), 'utf8');
const externalCalendars = readFileSync(new URL('../../js/components/external-calendars.js', import.meta.url), 'utf8');
const dateSource = readFileSync(new URL('../../js/modules/calendar-date.js', import.meta.url), 'utf8');
const publicHolidaysSource = readFileSync(new URL('../../js/modules/holiday-calendar.js', import.meta.url), 'utf8');
const timelineSource = readFileSync(new URL('../../js/modules/calendar-timeline.js', import.meta.url), 'utf8');
const stateSource = readFileSync(new URL('../../js/modules/calendar-state.js', import.meta.url), 'utf8');
const entryWorkflow = readFileSync(new URL('../../js/modules/entry-workflow.js', import.meta.url), 'utf8');
const meetingCapabilities = readFileSync(new URL('../../js/modules/meeting-capabilities.js', import.meta.url), 'utf8');
const weekTable = readFileSync(new URL('../../js/components/week-table.js', import.meta.url), 'utf8');
const weekNavigation = readFileSync(new URL('../../js/components/week-navigation.js', import.meta.url), 'utf8');
const tabNavigation = readFileSync(new URL('../../js/components/tab-navigation.js', import.meta.url), 'utf8');
for (const contract of [
    'weekTable.render(employees, state)',
    'entryWorkflow.save(data)',
    'repository.savePreferences(state.toPreference())',
    'applyOrganization(data.organization)',
    'tabs.show(state.activeTab, false)',
    'shiftDefaults.set(state.data.shiftDefaults || {})',
    'repository.saveShiftDefaults(defaults)',
    'shiftCalendarSync.set(state.data.calendarSync || {})',
    'repository.saveCalendarSync(enabled)',
    'new window.FlzCalendar.components.ExternalCalendars',
    'externalCalendars.load()',
    'meetingFinder.open(CalendarDate.isoDay(state.monday)',
    'repository.range(range.start, range.end)',
    "state.period === 'month'",
    'meetingCapabilities.apply(data.entries, data.employees)',
    'weekTable.setHolidays(data.holidayCalendars || [])',
    "state.isUnfiltered() ? l10n.t('Alle Personen')",
    'const sequence = ++loadSequence',
    'if (sequence !== loadSequence) return;',
    'if (sequence === loadSequence) show(error, true)',
]) {
    if (!source.includes(contract)) throw new Error(`Frontend-Vertrag fehlt: ${contract}`);
}
for (const contract of ['class EntryWorkflow', "['delete', l10n.t('Dienst und Termine löschen')]", "['detach', l10n.t('Nur Dienst löschen; Termine als Sperrtermine behalten')]", "dialog.addEventListener('cancel'", 'document.activeElement', 'returnFocus.focus()', 'this.dialog.open({ employee', 'this.repository.updateMeeting(existing.meetingUid', 'this.repository.removeMeeting(entry.meetingUid)', 'existing?.seriesUid', "['occurrence', l10n.t('Nur dieses Vorkommen')]", "['series', l10n.t('Gesamte Serie')]", 'if (!employee?.canManage) return;', 'this.show(error, true)']) {
    if (!entryWorkflow.includes(contract)) throw new Error(`Eintragsworkflow-Vertrag fehlt: ${contract}`);
}
if (!entryWorkflow.includes("button.closest('[data-employee-uid][data-day]')")) {
    throw new Error('Eintragsaktionen sind weiterhin ausschließlich an Tabellenzellen statt an den gemeinsamen Desktop-/Mobilvertrag gebunden.');
}
const workflowContext = { window: { confirm: () => true }, document: {}, Element: class {}, Date, Number, Promise };
execute('../../js/modules/entry-workflow.js', entryWorkflow, workflowContext);
const workflow = Object.create(workflowContext.window.FlzCalendar.modules.EntryWorkflow.prototype);
let deletionError = null;
workflow.repository = { remove: async () => { throw new Error('Löschen fehlgeschlagen'); } };
workflow.show = (error, isError) => { if (isError) deletionError = error; };
workflow.reload = async () => {};
await workflow.remove({ id: 7, type: 'appointment', meetingUid: null });
if (deletionError?.message !== 'Löschen fehlgeschlagen') throw new Error('Fehler beim abschließenden Löschen wird nicht angezeigt.');
const capabilitiesContext = { window: {}, Map };
execute('../../js/modules/meeting-capabilities.js', meetingCapabilities, capabilitiesContext);
const capabilities = new capabilitiesContext.window.FlzCalendar.modules.MeetingCapabilities();
const mixedMeeting = [{ employeeUid: 'a', meetingUid: 'meeting-1' }, { employeeUid: 'b', meetingUid: 'meeting-1' }];
capabilities.apply(mixedMeeting, [{ uid: 'a', canManage: true }, { uid: 'b', canManage: false }]);
if (mixedMeeting.some(entry => entry.canManageMeeting !== false)) throw new Error('Meeting mit nicht bearbeitbarer Person wurde in der UI freigegeben.');
const manageableMeeting = [{ employeeUid: 'a', meetingUid: 'meeting-2' }, { employeeUid: 'b', meetingUid: 'meeting-2' }];
capabilities.apply(manageableMeeting, [{ uid: 'a', canManage: true }, { uid: 'b', canManage: true }]);
if (manageableMeeting.some(entry => entry.canManageMeeting !== true)) throw new Error('Vollständig bearbeitbares Meeting wurde in der UI gesperrt.');
for (const contract of ['class CalendarFilters', 'this.renderLeadershipStaffCheckbox()', 'this.state.selected.clear()', 'this.state.persist()', 'this.onChange()', "l10n.t('Keine explizite Auswahl – Gruppenfilter gelten.')", 'this.organization().staffBlockLabel', 'organization.areaOrder(a) - organization.areaOrder(b)']) {
    if (!calendarFilters.includes(contract)) throw new Error(`Kalenderfilter-Komponentenvertrag fehlt: ${contract}`);
}
for (const contract of ['class TabNavigation', "addEventListener('click'", "this.show('settings')", "this.onChange(active)"]) {
    if (!tabNavigation.includes(contract)) throw new Error(`Tab-Komponentenvertrag fehlt: ${contract}`);
}
for (const contract of ['class WeekTable', 'flz-calendar-group-heading', 'flz-calendar-period-matrix', 'flz-calendar-mobile-calendar', 'flz-calendar-mobile-day', 'flz-calendar-mobile-person', 'flz-calendar-outside-month', 'state.data.planningConflicts || []', 'this.calendarCell.render(entries, employee, absences, layout, day, this.timeline, planningConflicts)', 'this.calendarCell.render(entries, employee, absences, null, day, null, planningConflicts)', 'this.timeline.layout([...employeeEntries, ...employeePlanningConflicts], days)', 'this.timeline.layout([...dayEntries, ...dayPlanningConflicts], [day])', 'organization.staffBlockLabel', 'organization.roleShortLabel(value)', 'organization.areaShortLabel(value)', 'this.daysInRange(range.start, range.end)', 'groupCell.colSpan = days.length + 1', 'this.orderedEmployees(employees)', 'this.staffRank(a) - this.staffRank(b)', 'roleNames.slice(1)', "join('/')"]) {
    if (!weekTable.includes(contract)) throw new Error(`Wochenmatrix-Komponentenvertrag fehlt: ${contract}`);
}
const timelineContext = { window: {}, Date, Set, Math };
execute('../../js/modules/calendar-timeline.js', timelineSource, timelineContext);
const CalendarTimeline = timelineContext.window.FlzCalendar.modules.CalendarTimeline;
const calendarTimeline = new CalendarTimeline();
const timelineDay = new Date(2026, 6, 6);
const timelineEntries = [
    { start: '2026-07-06T08:00:00', end: '2026-07-06T16:00:00' },
    { start: '2026-07-06T10:00:00', end: '2026-07-06T11:00:00' },
];
const calendarLayout = calendarTimeline.layout(timelineEntries, [timelineDay]);
if (calendarTimeline.gridRow(calendarLayout, timelineEntries[0], timelineDay) !== '2 / 5' || !calendarLayout.rows.includes('64px')) {
    throw new Error('Kalendereinträge werden nicht hoch genug für Zeit und Titel auf das gemeinsame Zeitraster abgebildet.');
}
for (const contract of ['class WeekNavigation', "this.setPeriod('week')", "this.setPeriod('month')", 'this.move(-7)', 'this.moveMonth(', 'this.state.persist()', 'this.onWeekChange', 'this.onViewChange', 'CalendarDate.isoWeekValue', 'CalendarDate.monthValue', "l10n.t('Tage als Zeilen')", "l10n.t('Personen als Zeilen')"]) {
    if (!weekNavigation.includes(contract)) throw new Error(`Wochennavigations-Komponentenvertrag fehlt: ${contract}`);
}
const navigationContext = { window: {}, document: {}, Date, Number, String };
execute('../../js/modules/calendar-date.js', dateSource, navigationContext);
execute('../../js/components/week-navigation.js', weekNavigation, navigationContext);
const navigation = Object.create(navigationContext.window.FlzCalendar.components.WeekNavigation.prototype);
let navigationPersisted = false; let navigationLoaded = false;
navigation.state = { monday: new Date(2026, 0, 5), persist: () => { navigationPersisted = true; } };
navigation.render = () => {};
navigation.onWeekChange = () => { navigationLoaded = true; };
navigation.select('2026-W29');
if (navigationContext.window.FlzCalendar.modules.CalendarDate.isoWeekValue(navigation.state.monday) !== '2026-W29' || !navigationPersisted || !navigationLoaded) {
    throw new Error('Ausgewählte Kalenderwoche wird nicht korrekt berechnet, persistiert und geladen.');
}
navigation.state = {
    monday: new Date(2026, 6, 13), month: new Date(2026, 6, 1), period: 'month',
    persist: () => { navigationPersisted = true; },
};
navigation.onWeekChange = () => { navigationLoaded = true; };
navigation.moveMonth(1);
if (navigation.state.month.getFullYear() !== 2026 || navigation.state.month.getMonth() !== 7) {
    throw new Error('Monatsnavigation wechselt nicht stabil zum Folgemonat.');
}
navigation.setPeriod('week');
if (navigation.state.period !== 'week' || navigation.state.monday.getDay() !== 1) {
    throw new Error('Umschalter stellt beim Wechsel zur Woche keinen gültigen Wochenanfang her.');
}
const navigationElement = () => ({ hidden: null, value: '', textContent: '', attributes: {}, setAttribute(name, value) { this.attributes[name] = value; } });
const monthNavigation = Object.create(navigationContext.window.FlzCalendar.components.WeekNavigation.prototype);
monthNavigation.state = { monday: new Date(2026, 6, 13), month: new Date(2026, 6, 1), period: 'month', vertical: false };
for (const property of ['label', 'weekNumber', 'monthNumber', 'weekPicker', 'monthPicker', 'previous', 'next', 'weekButton', 'monthButton', 'toggleView', 'heading']) monthNavigation[property] = navigationElement();
monthNavigation.render();
if (monthNavigation.toggleView.hidden !== false || monthNavigation.toggleView.textContent !== 'Personen als Zeilen' || monthNavigation.toggleView.attributes['aria-pressed'] !== 'true') {
    throw new Error('Ausrichtungsumschalter bleibt in der Monatsansicht nicht sichtbar oder verliert seinen Zustand.');
}
class FakeNode {
    constructor(tag = 'div') {
        this.tagName = tag.toUpperCase(); this.children = []; this.dataset = {}; this.className = ''; this.textContent = '';
        this.classList = {
            add: value => { if (!this.className.split(' ').includes(value)) this.className = `${this.className} ${value}`.trim(); },
            toggle: (value, enabled) => { if (enabled) this.classList.add(value); else this.className = this.className.split(' ').filter(item => item !== value).join(' '); },
        };
    }
    append(...children) { this.children.push(...children); }
    replaceChildren(...children) { this.children = children; }
}
const tableDocument = { createElement: tag => new FakeNode(tag) };
const tableContext = { window: {}, document: tableDocument, Date, Number, Set, Math };
execute('../../js/modules/calendar-date.js', dateSource, tableContext);
execute('../../js/modules/holiday-calendar.js', publicHolidaysSource, tableContext);
execute('../../js/modules/calendar-timeline.js', timelineSource, tableContext);
execute('../../js/components/week-table.js', weekTable, tableContext);
const publicHolidays = new tableContext.window.FlzCalendar.modules.HolidayCalendar([{
    year: 2026,
    publicHolidays: [
        { name: 'Karfreitag', startDate: '2026-04-03', endDate: '2026-04-03' },
        { name: 'Tag der Arbeit', startDate: '2026-05-01', endDate: '2026-05-01' },
    ],
}, {
    year: 2028,
    publicHolidays: [{ name: '75. Jahrestag des Aufstandes vom 17. Juni 1953', startDate: '2028-06-17', endDate: '2028-06-17' }],
}]);
if (publicHolidays.name(new Date(2026, 4, 1)) !== 'Tag der Arbeit'
    || publicHolidays.name(new Date(2026, 3, 3)) !== 'Karfreitag'
    || publicHolidays.name(new Date(2028, 5, 17)) !== '75. Jahrestag des Aufstandes vom 17. Juni 1953'
    || publicHolidays.name(new Date(2026, 4, 2)) !== '') {
    throw new Error('Gemeinsame gesetzliche Feiertage werden nicht vollständig und datumsstabil gelesen.');
}
const clusterTable = Object.create(tableContext.window.FlzCalendar.components.WeekTable.prototype);
clusterTable.organization = () => ({
    staffRoleGroups: () => ['IT'], leadershipStaffRoleGroups: () => [], staffBlockLabel: 'Leitungen',
    roleLabel: value => ({'EB':'Einsatzbegleitung','StvBL':'Stellvertretende Büroleitung','Buero':'Büroorganisation'}[value] || value),
    areaLabel: value => ({'Bereich-Nordost':'Nordost','Bereich-West':'West'}[value] || value),
    roleShortLabel: value => ({'EB':'EB','StvBL':'Stellvertretende Büroleitung','Buero':'BO','PFK':'PFK','Bueroorganisation-Pflege':'BO-Pflege','IT':'IT'}[value] || value),
    areaShortLabel: value => ({'Bereich-Nordost':'NO','Bereich-West':'W'}[value] || value),
    roleOrder: value => ({'EB':10,'Buero':20,'StvBL':30}[value] ?? 999),
    areaOrder: value => ({'Bereich-West':10,'Bereich-Nordost':20}[value] ?? 999),
});
if (clusterTable.clusterLabel({ roles: ['StvBL', 'EB'], areas: ['Bereich-Nordost', 'Bereich-West'] }) !== 'EB (Stellvertretende Büroleitung)-W/NO') {
    throw new Error('Mehrfachrollen und -bereiche folgen im Gruppentitel nicht der Backend-Reihenfolge.');
}
for (const [employee, expected] of [
    [{ roles: ['Buero'], areas: ['Bereich-Nordost'] }, 'BO-NO'],
    [{ roles: ['EB'], areas: ['Bereich-West'] }, 'EB-W'],
    [{ roles: ['PFK'], areas: [] }, 'PFK'],
    [{ roles: ['Bueroorganisation-Pflege'], areas: [] }, 'BO-Pflege'],
    [{ roles: ['IT'], areas: [] }, 'IT'],
]) {
    if (clusterTable.clusterLabel(employee) !== expected) throw new Error(`Kalenderkürzel ${expected} fehlt in der Übersicht.`);
}
const backendOrderedEmployees = clusterTable.orderedEmployees([
    { uid: 'office-ne', displayName: 'Büro Nordost', roles: ['Buero'], areas: ['Bereich-Nordost'] },
    { uid: 'eb-ne', displayName: 'EB Nordost', roles: ['EB'], areas: ['Bereich-Nordost'] },
    { uid: 'eb-west', displayName: 'EB West', roles: ['EB'], areas: ['Bereich-West'] },
]);
if (backendOrderedEmployees.map(employee => employee.uid).join(',') !== 'eb-west,eb-ne,office-ne') {
    throw new Error('Kalendergruppen folgen nicht der im Backend festgelegten Rollen- und Bereichsreihenfolge.');
}
const monthContainer = new FakeNode();
const monthTable = new tableContext.window.FlzCalendar.components.WeekTable({
    container: monthContainer,
    calendarCell: { render: (entries, employee) => employee.canManage ? '<button data-action="add-entry">Add</button>' : '<span>read-only</span>' },
    organization: clusterTable.organization,
});
monthTable.setHolidays([{
    year: 2026,
    publicHolidays: [
        { name: 'Tag der Arbeit', startDate: '2026-05-01', endDate: '2026-05-01' },
        { name: 'Beispieltag', startDate: '2026-07-01', endDate: '2026-07-01' },
    ],
}]);
const monthDate = tableContext.window.FlzCalendar.modules.CalendarDate;
monthTable.render([{ uid: 'person-a', displayName: 'Person A', roles: ['Buero'], areas: ['Bereich-West'] }], {
    period: 'month', month: new Date(2026, 6, 1), vertical: false, selected: new Set(),
    data: { entries: [], absences: [] },
    visibleRange: () => monthDate.monthRange(new Date(2026, 6, 1)),
});
const flattenNodes = node => [node, ...node.children.flatMap(flattenNodes)];
const renderedNodes = flattenNodes(monthContainer);
if (monthContainer.children.length !== 1
    || renderedNodes.filter(node => node.tagName === 'TABLE').length !== 1
    || renderedNodes.filter(node => node.className.includes('flz-calendar-mobile-day')).length !== 35) {
    throw new Error('Monatsansicht wird nicht als eine durchgehende Planungsmatrix gerendert.');
}
const mobilePeople = renderedNodes.filter(node => node.className.split(' ').includes('flz-calendar-mobile-person'));
const julyMobileCell = renderedNodes.find(node => node.className.includes('flz-calendar-mobile-cell') && node.dataset.employeeUid === 'person-a' && node.dataset.day === '2026-07-01');
if (mobilePeople.length !== 35 || !julyMobileCell) {
    throw new Error(`Mobile Monatsansicht ordnet nicht jeden sichtbaren Tag verständlich einer Person zu (${mobilePeople.length} Personentage, Juli-Zelle: ${Boolean(julyMobileCell)}).`);
}
if (julyMobileCell.innerHTML.includes('data-action') || !julyMobileCell.innerHTML.includes('read-only')) {
    throw new Error('Mobile Darstellung erteilt einer nicht berechtigten Person eigene Eintragsaktionen.');
}
if (!renderedNodes.some(node => node.className.includes('flz-calendar-mobile-holiday') && node.textContent === 'Beispieltag')) {
    throw new Error('Feiertagsname ist mobil weiterhin nur per Hover statt sichtbar zugänglich.');
}
if (renderedNodes.filter(node => node.tagName === 'TH' && node.scope === 'row' && !node.className.includes('flz-calendar-person-heading')).length !== 35) {
    throw new Error('Tage-als-Zeilen-Monatsansicht bildet den sichtbaren Zeitraum nicht als fortlaufende Tageszeilen ab.');
}
if (!renderedNodes.some(node => node.className.includes('flz-calendar-outside-month'))) throw new Error('Randtage der Monatsansicht werden nicht gekennzeichnet.');
if (!renderedNodes.some(node => node.tagName === 'TD' && node.className.includes('flz-calendar-holiday') && node.dataset.holiday === 'Beispieltag')) throw new Error('Feiertage bleiben in der durchgehenden Monatsmatrix nicht an den Kalenderzellen gekennzeichnet.');
if (!renderedNodes.some(node => node.tagName === 'TD' && node.dataset.day === '2026-07-01' && node.className.includes('flz-calendar-compact-day'))
    || !renderedNodes.some(node => node.tagName === 'TD' && node.dataset.day === '2026-07-04' && node.className.includes('flz-calendar-compact-day'))) {
    throw new Error('Leere Feiertage und Wochenenden werden nicht als kompakte Kalendertage gerendert.');
}
if (!renderedNodes.some(node => node.tagName === 'TH' && node.scope === 'col' && node.className.includes('flz-calendar-person-heading') && node.textContent === 'Person A')) throw new Error('Monatsansicht übernimmt die gewählte Ausrichtung mit Personen als Spalten nicht.');
if (renderedNodes.some(node => node.tagName === 'TH' && node.scope === 'row' && node.textContent === 'Person A')) throw new Error('Monatsansicht erzwingt trotz Umschaltung weiterhin Personen als Zeilen.');
if (!renderedNodes.some(node => node.tagName === 'TH' && node.scope === 'row' && node.className.includes('flz-calendar-weekend') && node.textContent.includes('Samstag'))) throw new Error('Samstage werden nicht über den Wochentagsnamen gekennzeichnet.');
if (renderedNodes.some(node => node.textContent.includes('Wochenende'))) throw new Error('Wochenendtage tragen weiterhin das redundante Zusatzwort „Wochenende“.');
if (!renderedNodes.some(node => node.tagName === 'TD' && node.className.includes('flz-calendar-weekend'))) throw new Error('Wochenendspalten oder -zeilen werden in der Kalendermatrix nicht markiert.');
monthTable.render([{ uid: 'person-a', displayName: 'Person A', roles: ['Buero'], areas: ['Bereich-West'] }], {
    period: 'month', month: new Date(2026, 6, 1), vertical: true, selected: new Set(),
    data: { entries: [], absences: [] },
    visibleRange: () => monthDate.monthRange(new Date(2026, 6, 1)),
});
const verticalMonthNodes = flattenNodes(monthContainer);
if (verticalMonthNodes.filter(node => node.tagName === 'TH' && node.scope === 'col' && !node.className.includes('flz-calendar-person-heading')).length !== 35) {
    throw new Error('Personen-als-Zeilen-Monatsansicht bildet den sichtbaren Zeitraum nicht als fortlaufende Tagesspalten ab.');
}
if (!verticalMonthNodes.some(node => node.className.includes('flz-calendar-group-heading') && node.colSpan === 36)) {
    throw new Error('Gruppenüberschriften überspannen nicht die vollständige monatliche Tagesachse.');
}
if (!verticalMonthNodes.some(node => node.tagName === 'TH' && node.scope === 'row' && node.className.includes('flz-calendar-person-heading') && node.textContent === 'Person A')) throw new Error('Personenspalte der Monatsansicht ist nicht als fixierter Personenbezug gekennzeichnet.');
if (!verticalMonthNodes.some(node => node.tagName === 'TH' && node.scope === 'col' && node.className.includes('flz-calendar-weekend') && node.className.includes('flz-calendar-compact-day') && node.textContent.includes('Sa'))) throw new Error('Leere Samstage werden in der Tages-Spalten-Ansicht nicht kompakt gekennzeichnet.');
if (verticalMonthNodes.some(node => node.textContent.includes('Wochenende'))) throw new Error('Wochenendspalten tragen weiterhin das redundante Zusatzwort „Wochenende“.');
if (monthTable.dayLabel(new Date(2026, 4, 1), { weekday: 'long', day: '2-digit', month: '2-digit' }).includes('Tag der Arbeit')
    || !monthTable.dayClasses(new Date(2026, 4, 1), null).includes('flz-calendar-holiday')
    || !renderedNodes.some(node => node.tagName === 'TH' && node.title === 'Beispieltag')) {
    throw new Error('Feiertage müssen kompakt bleiben und ihren Namen außerhalb der Spaltenbreite als Tooltip tragen.');
}
monthTable.render([{ uid: 'person-a', displayName: 'Person A', roles: ['Buero'], areas: ['Bereich-West'] }], {
    period: 'month', month: new Date(2026, 6, 1), vertical: false, selected: new Set(),
    data: {
        entries: [{ employeeUid: 'person-a', type: 'shift', start: '2026-07-04T08:00:00', end: '2026-07-04T12:00:00' }],
        absences: [{
            employeeUid: 'person-a',
            start: '2026-07-05T00:00:00',
            end: '2026-07-06T00:00:00',
            marker: 'U',
            status: 'approved',
            blocks: false,
        }],
    },
    visibleRange: () => monthDate.monthRange(new Date(2026, 6, 1)),
});
const occupiedWeekendNodes = flattenNodes(monthContainer);
if (occupiedWeekendNodes.some(node => node.tagName === 'TD' && node.dataset.day === '2026-07-04' && node.className.includes('flz-calendar-compact-day'))) {
    throw new Error('Ein Sondertag mit Dienst wechselt nicht auf Normalgröße zurück.');
}
if (!occupiedWeekendNodes.some(node => node.tagName === 'TD' && node.dataset.day === '2026-07-05' && node.className.includes('flz-calendar-compact-day'))) {
    throw new Error('Ein Urlaubsmarker verhindert die Kompaktklasse eines ansonsten leeren Sondertags.');
}
monthTable.render([{ uid: 'person-a', displayName: 'Person A', roles: ['Buero'], areas: ['Bereich-West'] }], {
    period: 'week', month: new Date(2026, 6, 1), vertical: false, selected: new Set(),
    data: { entries: [], absences: [] },
    visibleRange: () => ({
        start: new Date(2026, 6, 6),
        end: new Date(2026, 6, 13),
        weeks: [new Date(2026, 6, 6)],
    }),
});
const weekNodes = flattenNodes(monthContainer);
if (weekNodes.filter(node => node.tagName === 'TH' && node.scope === 'row' && !node.className.includes('flz-calendar-person-heading')).length !== 7) {
    throw new Error('Die gemeinsame Periodenmatrix verändert die siebentägige Wochenansicht.');
}
for (const contract of ["params.set('people'", "params.set('roles'", "params.set('areas'", "params.set('period', 'month')", 'this.data.defaultFilters ||', 'this.data.currentUserProfile?.roles', 'if (this.selected.size) return this.selected.has(employee.uid)', 'showLeadershipStaff: this.showLeadershipStaff', 'this.roleIsAreaScoped', 'period: this.period']) {
    if (!stateSource.includes(contract)) throw new Error(`Kalenderzustandsvertrag fehlt: ${contract}`);
}
if (weekTable.includes("header.append(this.node('th', 'Gesamt'))")) throw new Error('Entfernte Gesamtspalte wird noch gerendert.');
if (source.includes('state.data.summaries')) throw new Error('Entfernter Gesamt-Payload wird noch verwendet.');
for (const contract of ['extends BaseRepository', 'range(start, end)', 'savePreferences(filters)', 'saveShiftDefaults(shiftDefaults)', 'saveCalendarSync(enabled)', 'meetingGaps(start, employeeUids, durationMinutes)', 'meetingRooms()', 'blockMeeting(start, end, employeeUids, title, roomId = 0)', 'updateMeeting(meetingUid, start, end, title)', 'removeMeeting(meetingUid)', "method: id == null ? 'POST' : 'PUT'", "seriesScope = 'occurrence'", '{ childMode, seriesScope }']) {
    if (!repository.includes(contract)) throw new Error(`Repository-Vertrag fehlt: ${contract}`);
}
for (const contract of ['class Organization extends BaseModel', 'roleLabel(groupId)', 'areaLabel(groupId)', 'roleShortLabel(groupId)', 'areaShortLabel(groupId)', 'staffRoleGroups()', 'leadershipStaffRoleGroups()', 'roleIsAreaScoped(groupId)', 'roleOrder(groupId)', 'areaOrder(groupId)', 'toArray()']) {
    if (!organizationModel.includes(contract)) throw new Error(`Organisationsmodell-Vertrag fehlt: ${contract}`);
}
const organizationContext = { window: { OCA: { FlzCalendar: { Shared: { models: { Model: class {} } } } } }, Number, String, JSON };
execute('../../js/models/organization.js', organizationModel, organizationContext);
const sortableOrganization = new organizationContext.window.FlzCalendar.models.Organization({
    roles: {
        pdl: { groupId: 'PDL', label: 'PDL', sortOrder: 10, staffBlock: true },
        staff_hr: { groupId: 'Stab-HR', label: 'HR', sortOrder: 20, staffBlock: true },
        finance: { groupId: 'Finanzen', label: 'Finanzen', sortOrder: 30, staffBlock: true },
        payroll: { groupId: 'Lohn', label: 'Lohn', sortOrder: 40, staffBlock: true },
        it: { groupId: 'IT', label: 'IT', sortOrder: 50, staffBlock: true },
        secretariat: { groupId: 'Sekretariat', label: 'Sekretariat', sortOrder: 60, staffBlock: true },
        office: { groupId: 'Buero', label: 'Büro', shortLabel: 'BO', sortOrder: 70, areaScoped: true },
    },
    areas: { northeast: { groupId: 'Bereich-Nordost', label: 'Nordost', shortLabel: 'NO', sortOrder: 30 } },
});
if (sortableOrganization.roleOrder('Buero') !== 70 || sortableOrganization.areaOrder('Bereich-Nordost') !== 30
    || sortableOrganization.roleIsAreaScoped('Buero') !== true || sortableOrganization.roleIsAreaScoped('PDL') !== false) {
    throw new Error('Das Kalender-Organisationsmodell übernimmt die Backend-Reihenfolge nicht.');
}
if (sortableOrganization.roleShortLabel('Buero') !== 'BO' || sortableOrganization.areaShortLabel('Bereich-Nordost') !== 'NO') {
    throw new Error('Das Kalender-Organisationsmodell übernimmt die zentralen Kürzel nicht.');
}
const legacyOrganization = new organizationContext.window.FlzCalendar.models.Organization({
    roles: { office: { groupId: 'legacy-office', label: 'Altes Büro' } },
    areas: { north: { groupId: 'legacy-north', label: 'Alter Norden' } },
});
if (legacyOrganization.roleShortLabel('legacy-office') !== 'Altes Büro' || legacyOrganization.areaShortLabel('legacy-north') !== 'Alter Norden') {
    throw new Error('Ältere Organisationsdefinitionen ohne Kürzelfelder fallen nicht auf ihre Langnamen zurück.');
}
if (sortableOrganization.leadershipStaffRoleGroups().join(',') !== 'PDL,Stab-HR') {
    throw new Error('IT, Sekretariat und Finanzen/Lohn bleiben ungewollt Teil des gemeinsamen Leitungs-/Stabsfilters.');
}
for (const contract of ['window.OCA.FlzCalendar.Shared.models.Model', 'extends BaseModel', 'toArray()', 'this.defaultDate', 'this.defaultModified', 'this.defaultDeleted', 'this.meetingUid', 'this.seriesUid', 'this.seriesTimezone', 'this.canManageMeeting']) {
    if (!model.includes(contract)) throw new Error(`Modell-Vertrag fehlt: ${contract}`);
}
for (const contract of ['class CalendarCell', 'flz-calendar-cell-actions', 'flz-calendar-entry__children', 'grid-template-rows:', 'grid-row:', 'entry.parentEntryId === shift.id', 'entry.canManageMeeting !== false', 'flz-calendar-entry__blocked-marker', 'flz-calendar-entry__series-marker', 'flz-calendar-entry--assistance', 'flz-calendar-assistance-label--full', 'flz-calendar-assistance-label--short', 'aria-hidden="true">🔒', "data-action=\"add-entry\"", "l10n.t('Dienst anlegen')", 'icon-calendar-dark']) {
    if (!calendarCell.includes(contract)) throw new Error(`Kalenderzellen-Vertrag fehlt: ${contract}`);
}
for (const contract of ['const previousWrap = this.container.querySelector', 'previousWrap?.scrollLeft', 'wrap.scrollLeft = previousScroll.left', 'wrap.scrollTop = previousScroll.top']) {
    if (!weekTable.includes(contract)) throw new Error(`Scrollpositionsvertrag fehlt: ${contract}`);
}
for (const contract of ['class MeetingFinder', 'this.returnFocus', 'this.selected = new Set(selected)', 'employeeUids.length < 2', 'this.repository.meetingGaps', 'renderResults(gaps, canBlockAll)', "l10n.t('In der nächsten Woche suchen')", "l10n.t('{employee} abwählen'", 'this.repository.blockMeeting', 'this.repository.meetingRooms()', 'flz-calendar-meeting-room', 'Number(this.room.value) || 0', 'Number(this.duration.value)']) {
    if (!meetingFinder.includes(contract)) throw new Error(`Meeting-Finder-Vertrag fehlt: ${contract}`);
}
for (const contract of ['class ShiftDefaults', 'Array.from({ length: 7 }', 'data-field="enabled"', 'this.onSave(this.collect())']) {
    if (!shiftDefaults.includes(contract)) throw new Error(`Dienstzeiten-Komponentenvertrag fehlt: ${contract}`);
}
for (const contract of ['class ShiftCalendarSync', 'this.onSave(this.input.checked)', 'status.calendarName', "l10n.t('Kalender ist aktiv: {calendar}.'"]) {
    if (!shiftCalendarSync.includes(contract)) throw new Error(`Dienstkalender-Komponentenvertrag fehlt: ${contract}`);
}
for (const contract of ['class ExternalCalendars', 'this.returnFocus', "provider === 'google'", 'window.location.assign(response.authorizationUrl)', 'this.dialog.showModal()', 'this.repository.connectCalDav', 'this.repository.disconnectExternalCalendar', 'window.confirm(', 'this.password.value = \'\'', 'Der Kopano-Betreiber muss CalDAV per HTTPS erlauben']) {
    if (!externalCalendars.includes(contract)) throw new Error(`Externe-Kalender-Komponentenvertrag fehlt: ${contract}`);
}
const externalElements = {};
const externalElement = id => externalElements[id] ||= { id, value: '', textContent: '', hidden: false, disabled: false, listeners: {}, addEventListener(type, listener) { this.listeners[type] = listener; }, focus() { this.focused = true; } };
const providerButtons = ['kopano', 'google', 'apple', 'manual'].map(provider => ({ ...externalElement(`connect-${provider}`), dataset: { externalConnect: provider } }));
const disconnectButtons = ['kopano', 'google', 'apple', 'manual'].map(provider => ({ ...externalElement(`disconnect-${provider}`), dataset: { externalDisconnect: provider } }));
const externalDialog = externalElement('flz-calendar-external-calendar-dialog'); externalDialog.dataset = { kopanoDefault: 'https://default.example.test/', calendarName: 'Team & Dienst' }; externalDialog.showModal = () => { externalDialog.open = true; }; externalDialog.close = () => { externalDialog.open = false; };
const externalForm = externalElement('flz-calendar-external-calendar-form'); externalForm.reportValidity = () => true; const externalSubmit = { disabled: false }; externalForm.querySelector = () => externalSubmit;
const externalRepository = {
    externalCalendars: async () => ({ externalCalendars: { kopano: { connected: false, available: true, calendarName: 'Team & Dienst' } } }),
    connectCalDav: async (...args) => { externalRepository.connected = args; return { externalCalendars: { kopano: { connected: true, available: true, calendarName: 'Team & Dienst' } } }; },
    disconnectExternalCalendar: async provider => ({ externalCalendars: { [provider]: { connected: false, available: true, calendarName: 'Team & Dienst' } } }),
    startGoogleCalendarConnection: async () => ({ authorizationUrl: 'https://accounts.google.test/oauth' }),
};
let assignedAuthorizationUrl = '';
const externalContext = {
    window: { confirm: () => true, location: { assign: value => { assignedAuthorizationUrl = value; } } },
    document: {
        getElementById: id => id === 'flz-calendar-external-calendar-dialog' ? externalDialog : id === 'flz-calendar-external-calendar-form' ? externalForm : externalElement(id),
        querySelectorAll: selector => selector === '[data-external-connect]' ? providerButtons : disconnectButtons,
        querySelector: selector => {
            const match = selector.match(/data-external-(connect|disconnect)="([^"]+)"/);
            return match ? (match[1] === 'connect' ? providerButtons : disconnectButtons).find(button => Object.values(button.dataset).includes(match[2])) : null;
        },
    },
    Object, Promise,
};
execute('../../js/components/external-calendars.js', externalCalendars, externalContext);
const externalComponent = new externalContext.window.FlzCalendar.components.ExternalCalendars({ repository: externalRepository, onMessage() {} });
await externalComponent.load();
await externalComponent.connect('kopano');
if (!externalDialog.open || externalElement('flz-calendar-external-server-url').value !== 'https://default.example.test/' || !externalElement('flz-calendar-external-server-url').focused) throw new Error('Kopano-Dialog verwendet nicht die administrierte Vorgabe oder setzt keinen Fokus.');
externalElement('flz-calendar-external-username').value = 'person-a'; externalElement('flz-calendar-external-password').value = 'secret';
await externalComponent.submit({ preventDefault() {} });
if (externalRepository.connected?.[0] !== 'kopano' || externalElement('flz-calendar-external-password').value !== '' || !externalElement('flz-calendar-external-kopano-status').textContent.includes('Team & Dienst')) throw new Error('CalDAV-Verbindung zeigt den administrierten Zielnamen nicht oder behält das Passwort im DOM.');
await externalComponent.connect('google');
if (assignedAuthorizationUrl !== 'https://accounts.google.test/oauth') throw new Error('Google-Verbindung startet keinen Top-Level-OAuth-Redirect.');
const syncInput = { checked: false };
const syncStatus = { textContent: '' };
const syncForm = { listener: null, addEventListener(type, listener) { this.listener = listener; }, reportValidity: () => true };
const syncContext = { window: {}, document: { getElementById: id => ({
    'flz-calendar-calendar-sync-form': syncForm,
    'flz-calendar-calendar-sync-enabled': syncInput,
    'flz-calendar-calendar-sync-status': syncStatus,
}[id]) } };
execute('../../js/components/shift-calendar-sync.js', shiftCalendarSync, syncContext);
let savedSync = null;
const syncComponent = new syncContext.window.FlzCalendar.components.ShiftCalendarSync({ onSave: async enabled => { savedSync = enabled; } });
syncComponent.set({ enabled: true, calendarName: 'Filzmann Dienste' });
await syncForm.listener({ preventDefault() {} });
if (!syncInput.checked || !syncStatus.textContent.includes('Filzmann Dienste') || savedSync !== true) throw new Error('Persönliche Kalenderaktivierung ist nicht tastaturbedienbar oder zeigt ihren Zustand nicht an.');
for (const contract of ['class EntryDialog', 'this.returnFocus', 'this.dialog.showModal()', 'this.showEmployee(', 'this.updateType()', 'this.updateRecurrence()', 'recurrenceFrequency:', 'recurrenceWeekdays:', 'recurrenceTimezone: this.timezone()', "typeof configured === 'string'", 'this.nextFreeShift', 'setCustomValidity(message)', "entry.type === 'shift'", 'start < new Date(entry.end)', 'end > new Date(entry.start)']) {
    if (!entryDialog.includes(contract)) throw new Error(`Eintragsdialog-Vertrag fehlt: ${contract}`);
}

const componentContext = {
    window: { OCA: { FlzCalendar: { Shared: { ui: { esc: value => String(value ?? '') } } } } },
    Date,
};
execute('../../js/components/calendar-cell.js', calendarCell, componentContext);
const cell = new componentContext.window.FlzCalendar.components.CalendarCell();
const cellHtml = cell.render([
    { id: 1, type: 'shift', start: '2026-07-06T08:00:00Z', end: '2026-07-06T16:00:00Z', title: '', parentEntryId: null },
    { id: 2, type: 'appointment', start: '2026-07-06T10:00:00Z', end: '2026-07-06T11:00:00Z', title: 'Teamtermin', parentEntryId: 1 },
], { canManage: true });
if (!cellHtml.includes('flz-calendar-entry__children') || cellHtml.indexOf('Teamtermin') < cellHtml.indexOf('flz-calendar-entry--shift')) {
    throw new Error('Termin wurde nicht sichtbar innerhalb des Dienstes gerendert.');
}
if ((cellHtml.match(/Teamtermin/g) || []).length !== 1) throw new Error('Enthaltener Termin wurde mehrfach gerendert.');
const overnightShift = { id: 3, type: 'shift', start: '2026-07-06T20:00:00Z', end: '2026-07-07T08:00:00Z', title: '', parentEntryId: null };
const overnightFirstDay = cell.render([overnightShift], { canManage: true }, [], null, new Date('2026-07-06T00:00:00Z'));
const overnightSecondDay = cell.render([overnightShift], { canManage: true }, [], null, new Date('2026-07-07T00:00:00Z'));
if (!overnightFirstDay.includes('20:00–24:00') || !overnightFirstDay.includes('Fortsetzung am Folgetag')) {
    throw new Error('Der erste Kalendertag eines Nachtdiensts zeigt keinen gekappten Zeitraum mit Fortsetzung.');
}
if (!overnightSecondDay.includes('00:00–08:00') || !overnightSecondDay.includes('Fortsetzung vom Vortag')) {
    throw new Error('Der zweite Kalendertag eines Nachtdiensts zeigt keinen gekappten Zeitraum mit Fortsetzung.');
}
if (!cellHtml.includes('08:00–16:00') || cellHtml.includes('Fortsetzung am Folgetag') || cellHtml.includes('Fortsetzung vom Vortag')) {
    throw new Error('Ein taggleicher Dienst wird durch die Nachtdienstprojektion verändert.');
}
const midnightDay = new Date(2026, 6, 6);
const midnightEnd = new Date(midnightDay); midnightEnd.setDate(midnightEnd.getDate() + 1);
const midnightStart = new Date(midnightEnd.getTime() - 4 * 60 * 60 * 1000);
const midnightEndingShift = { ...overnightShift, start: midnightStart.toISOString(), end: midnightEnd.toISOString() };
const midnightEndingHtml = cell.render([midnightEndingShift], { canManage: true }, [], null, midnightDay);
if (!midnightEndingHtml.includes('–24:00') || !midnightEndingHtml.includes('Fortsetzung am Folgetag')) {
    throw new Error('Ein exakt um Mitternacht endender Dienst wird am Starttag irreführend als 00:00 dargestellt.');
}
const timedCellHtml = cell.render(timelineEntries.map((entry, index) => ({ ...entry, id: index + 10, type: index === 0 ? 'shift' : 'appointment', parentEntryId: index === 0 ? null : 10, title: index === 0 ? '' : 'Zeitachsentermin' })), { canManage: true }, [], calendarLayout, timelineDay, calendarTimeline);
if (!timedCellHtml.includes('grid-template-rows:') || !timedCellHtml.includes('grid-row:2 / 5')) throw new Error('Kalenderzelle verwendet das gemeinsame Zeitraster nicht.');
const blockedHtml = cell.render([
    { id: 3, type: 'appointment', start: '2026-07-06T18:00:00Z', end: '2026-07-06T19:00:00Z', title: 'Blockiert', parentEntryId: null },
], { canManage: true });
if (!blockedHtml.includes('flz-calendar-entry--blocked') || !blockedHtml.includes('flz-calendar-entry__blocked-marker') || !blockedHtml.includes('Sperrtermin')) throw new Error('Sperrtermin wird nicht kräftig und textlich als Sperre gekennzeichnet.');
const seriesHtml = cell.render([
    { id: 4, type: 'appointment', start: '2026-07-06T10:00:00Z', end: '2026-07-06T11:00:00Z', title: 'Serie', parentEntryId: null, seriesUid: 'series-demo' },
], { canManage: true });
if (!seriesHtml.includes('flz-calendar-entry__series-marker') || !seriesHtml.includes('Serientermin')) throw new Error('Serientermin wird nicht zusätzlich zur visuellen Markierung textlich gekennzeichnet.');
const vacationHtml = cell.render([
    { id: 5, type: 'appointment', start: '2026-07-06T10:00:00Z', end: '2026-07-06T11:00:00Z', title: 'Erlaubter Sperrtermin', parentEntryId: null },
], { canManage: true }, [{ status: 'planned', marker: 'U?', blocks: false }]);
if (vacationHtml.includes('data-entry-type="shift"') || !vacationHtml.includes('data-entry-type="appointment"')) {
    throw new Error('Urlaub muss Dienste blockieren, Sperrtermine aber weiterhin erlauben.');
}
if (!vacationHtml.includes('>U?</') || vacationHtml.includes('Geplanter Urlaub – Dienste sind gesperrt, Termine bleiben möglich</span>')) {
    throw new Error('Urlaubsmarker ist nicht als kompakter, read-only Marker gerendert.');
}
if (!vacationHtml.includes('data-action="edit-entry"')) throw new Error('Sperrtermine bleiben während Urlaub bearbeitbar.');

const assistanceHtml = cell.render([], { canManage: true }, [], null, new Date('2026-07-06T00:00:00Z'), null, [{
    employeeUid: 'person-a',
    start: '2026-07-06T10:00:00Z',
    end: '2026-07-06T18:00:00Z',
    type: 'shift',
    label: 'Assistenz',
    sourceAppId: 'flzplaner',
}]);
if (!assistanceHtml.includes('flz-calendar-entry--assistance')
    || !assistanceHtml.includes('flz-calendar-assistance-label--full">Assistenz<')
    || !assistanceHtml.includes('flz-calendar-assistance-label--short')
    || !assistanceHtml.includes('>AS<')
    || assistanceHtml.includes('data-entry-id')
    || assistanceHtml.includes('edit-entry')
    || assistanceHtml.includes('delete-entry')) {
    throw new Error('Assistenzschicht wird nicht als responsiver, unveränderlicher Sperrtermin dargestellt.');
}

const maliciousTranslation = '<img src=x onerror=alert(1)>';
const escapingContext = {
    window: {
        FlzCalendar: {
            l10n: {
                time: () => '10:00',
                t: () => maliciousTranslation,
            },
        },
        OCA: {
            FlzCalendar: {
                Shared: {
                    ui: {
                esc: value => String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;'),
                    },
                },
            },
        },
    },
    Date,
};
execute('../../js/components/calendar-cell.js', calendarCell, escapingContext);
const escapingCell = new escapingContext.window.FlzCalendar.components.CalendarCell();
const escapedTranslationHtml = escapingCell.render([], { canManage: true });
if (escapedTranslationHtml.includes(maliciousTranslation) || !escapedTranslationHtml.includes('&lt;img')) {
    throw new Error('Übersetzungstexte werden in der HTML-erzeugenden Kalenderzelle nicht sicher escaped.');
}

const tabContext = { window: {} };
execute('../../js/components/tab-navigation.js', tabNavigation, tabContext);
const fakeButton = () => ({ listeners: {}, attributes: {}, addEventListener(type, listener) { this.listeners[type] = listener; }, setAttribute(name, value) { this.attributes[name] = value; }, click() { this.listeners.click(); } });
const calendarButton = fakeButton(); const settingsButton = fakeButton();
const calendarPanel = { hidden: false }; const settingsPanel = { hidden: true }; const tabChanges = [];
new tabContext.window.FlzCalendar.components.TabNavigation({ calendarButton, settingsButton, calendarPanel, settingsPanel, onChange: tab => tabChanges.push(tab) });
settingsButton.click();
if (!calendarPanel.hidden || settingsPanel.hidden || settingsButton.attributes['aria-selected'] !== 'true' || tabChanges[0] !== 'settings') {
    throw new Error('Klick auf den Einstellungs-Tab schaltet die Panels nicht um.');
}

const stateContext = { window: {}, Date, Set, URLSearchParams, Number };
execute('../../js/modules/calendar-date.js', dateSource, stateContext);
execute('../../js/modules/calendar-state.js', stateSource, stateContext);
const historyCalls = [];
const CalendarState = stateContext.window.FlzCalendar.modules.CalendarState;
const CalendarDate = stateContext.window.FlzCalendar.modules.CalendarDate;
const julyRange = CalendarDate.monthRange(new Date(2026, 6, 1));
if (CalendarDate.isoDay(julyRange.start) !== '2026-06-29' || CalendarDate.isoDay(julyRange.end) !== '2026-08-03' || julyRange.weeks.length !== 5) {
    throw new Error('Der sichtbare Monatsbereich behält vorhandene Randtage innerhalb der Drei-Tage-Grenze bei.');
}
const augustRange = CalendarDate.monthRange(new Date(2026, 7, 1));
if (CalendarDate.isoDay(augustRange.start) !== '2026-07-29' || CalendarDate.isoDay(augustRange.end) !== '2026-09-04') {
    throw new Error('Der sichtbare Monatsbereich begrenzt Randtage nicht auf höchstens drei Tage je Monatsgrenze.');
}
const augustApiRange = CalendarDate.completeWeekRange(augustRange.start, augustRange.end);
if (CalendarDate.isoDay(augustApiRange.start) !== '2026-07-27' || CalendarDate.isoDay(augustApiRange.end) !== '2026-09-07') {
    throw new Error('Der August-API-Bereich umfasst nicht die vollständigen Kalenderwochen des sichtbaren Monatsbereichs.');
}
for (let month = 0; month < 12; month += 1) {
    const selectedMonth = new Date(2026, month, 1);
    const range = CalendarDate.monthRange(selectedMonth);
    const apiRange = CalendarDate.completeWeekRange(range.start, range.end);
    const monthStart = CalendarDate.startOfMonth(selectedMonth);
    const afterMonth = new Date(monthStart);
    afterMonth.setMonth(afterMonth.getMonth() + 1);
    const leadingDays = Math.round((monthStart - range.start) / 86400000);
    const trailingDays = Math.round((range.end - afterMonth) / 86400000);
    if (leadingDays < 0 || leadingDays > 3 || trailingDays < 0 || trailingDays > 3) {
        throw new Error('Ein Monatsanfang oder Monatsende überschreitet die Randtage-Grenze.');
    }
    const apiDays = Math.round((apiRange.end - apiRange.start) / 86400000);
    if (apiRange.start.getDay() !== 1 || apiRange.end.getDay() !== 1 || apiDays < 28 || apiDays > 42 || apiDays % 7 !== 0
        || apiRange.start > range.start || apiRange.end < range.end) {
        throw new Error('Ein Monats-API-Bereich verletzt den vollständigen, begrenzten Wochenvertrag.');
    }
}
const monthHistoryCalls = [];
const monthState = new CalendarState(new Set(), { search: '?period=month&month=2026-07', pathname: '/apps/flzcalendar/' }, { replaceState: (...args) => monthHistoryCalls.push(args) }).restore();
if (monthState.period !== 'month' || CalendarDate.monthValue(monthState.month) !== '2026-07') throw new Error('Monatsansicht wird nicht aus der URL wiederhergestellt.');
monthState.persist();
if (!monthHistoryCalls.at(-1)[2].includes('period=month') || !monthHistoryCalls.at(-1)[2].includes('month=2026-07')) throw new Error('Monatsansicht wird nicht in der URL persistiert.');
const filterState = new CalendarState(new Set(['PDL']), { search: '', pathname: '/apps/flzcalendar/' }, { replaceState: (...args) => historyCalls.push(args) }).restore();
filterState.data = {
    defaultFilters: null,
    currentUserProfile: { roles: ['Buero'], areas: ['Bereich-Sued'] },
    employees: [
        { uid: 'bo', roles: ['Buero'], areas: ['Bereich-Sued'] },
        { uid: 'pdl', roles: ['PDL'], areas: [] },
    ],
};
filterState.applyInitialFilters();
if (filterState.showLeadershipStaff || filterState.availableEmployees().map(employee => employee.uid).join(',') !== 'bo') throw new Error('Eigengruppen-Standard wurde beim Refactoring verändert.');
filterState.showLeadershipStaff = true; filterState.persist();
if (filterState.availableEmployees().map(employee => employee.uid).join(',') !== 'bo,pdl' || !historyCalls.at(-1)[2].includes('staff=visible')) throw new Error('Der gemeinsame Stabs-/GF-Block wird nicht unabhängig zugeschaltet oder in der URL persistiert.');
filterState.showLeadershipStaff = false; filterState.persist();
if (filterState.availableEmployees().some(employee => employee.uid === 'pdl') || !historyCalls.at(-1)[2].includes('staff=hidden')) throw new Error('Stabsfilter oder URL-Persistenz wurde beim Refactoring verändert.');

const staffDefaultState = new CalendarState(new Set(['PDL']), { search: '', pathname: '/apps/flzcalendar/' }, { replaceState() {} }).restore();
staffDefaultState.data = {
    defaultFilters: null,
    currentUserProfile: { roles: ['PDL'], areas: [] },
    employees: filterState.data.employees,
};
staffDefaultState.applyInitialFilters();
if (!staffDefaultState.showLeadershipStaff || !staffDefaultState.leadershipStaffOnly || staffDefaultState.availableEmployees().map(employee => employee.uid).join(',') !== 'pdl') throw new Error('Mitglieder des gemeinsamen Leitungs-/Stabsblocks erhalten nicht ihren passenden Erststandard.');
const staffUrlCalls = [];
staffDefaultState.history = { replaceState: (...args) => staffUrlCalls.push(args) };
staffDefaultState.persist();
if (!staffUrlCalls.at(-1)[2].includes('staffOnly=1')) throw new Error('Reiner Leitungs-/Stabsfilter wird nicht in der URL persistiert.');
const restoredStaffState = new CalendarState(new Set(['PDL']), { search: '?staff=visible&staffOnly=1', pathname: '/apps/flzcalendar/' }, { replaceState() {} }).restore();
restoredStaffState.data = staffDefaultState.data;
restoredStaffState.applyInitialFilters();
if (!restoredStaffState.leadershipStaffOnly || restoredStaffState.availableEmployees().map(employee => employee.uid).join(',') !== 'pdl') throw new Error('Reiner Leitungs-/Stabsfilter geht beim Seiten-Reload verloren.');

const officeEmployees = [
    { uid: 'bl-now', roles: ['BL', 'Buero'], areas: ['Bereich-Nordost', 'Bereich-West'] },
    { uid: 'bl-south', roles: ['BL', 'Buero'], areas: ['Bereich-Sued'] },
    { uid: 'deputy-west', roles: ['StvBL', 'EB'], areas: ['Bereich-West'] },
    { uid: 'office-west', roles: ['Buero'], areas: ['Bereich-West'] },
    { uid: 'eb-west', roles: ['EB'], areas: ['Bereich-West'] },
    { uid: 'pfk', roles: ['PFK'], areas: [] },
    { uid: 'pdl', roles: ['PDL'], areas: [] },
];
const areaScopedRoles = new Set(['BL', 'StvBL', 'Buero', 'EB']);
const westState = new CalendarState(
    new Set(['PDL']),
    { search: '', pathname: '/apps/flzcalendar/' },
    { replaceState() {} },
    role => areaScopedRoles.has(role),
).restore();
westState.data = {
    defaultFilters: { people: [], roles: [], areas: ['Bereich-West'], vertical: true, showLeadershipStaff: false },
    currentUserProfile: { roles: [], areas: [] },
    employees: officeEmployees,
};
westState.applyInitialFilters();
if (westState.availableEmployees().map(employee => employee.uid).join(',') !== 'bl-now,deputy-west,office-west,eb-west,pfk') {
    throw new Error('Ein Bereichsfilter schneidet globale Rollen aus oder lässt eine bereichsgebundene Fremdbereichsrolle durch.');
}

const globalRoleInAreaState = new CalendarState(
    new Set(['PDL']),
    { search: '', pathname: '/apps/flzcalendar/' },
    { replaceState() {} },
    role => areaScopedRoles.has(role),
).restore();
globalRoleInAreaState.data = {
    defaultFilters: { people: [], roles: ['PFK'], areas: ['Bereich-West'], vertical: true, showLeadershipStaff: false },
    currentUserProfile: { roles: [], areas: [] },
    employees: officeEmployees,
};
globalRoleInAreaState.applyInitialFilters();
if (globalRoleInAreaState.availableEmployees().map(employee => employee.uid).join(',') !== 'pfk') {
    throw new Error('Eine globale Rolle wird durch die manipulierte Kombination mit einem Bereich unberechtigt ausgeblendet.');
}

const staffSwitchState = new CalendarState(new Set(['PDL']), { search: '', pathname: '/apps/flzcalendar/' }, { replaceState() {} }).restore();
staffSwitchState.data = { defaultFilters: null, currentUserProfile: { roles: [], areas: [] }, employees: officeEmployees };
staffSwitchState.applyInitialFilters();
staffSwitchState.showLeadershipStaff = false;
if (staffSwitchState.isUnfiltered() || staffSwitchState.availableEmployees().some(employee => employee.uid === 'pdl')) {
    throw new Error('Der allein bediente Leitungs-/Stabsschalter verändert die sichtbare Menge nicht.');
}

const officeRoleState = new CalendarState(new Set(['PDL']), { search: '', pathname: '/apps/flzcalendar/' }, { replaceState() {} }).restore();
officeRoleState.data = {
    defaultFilters: { people: [], roles: ['Buero'], areas: [], vertical: true, showLeadershipStaff: false },
    currentUserProfile: { roles: [], areas: [] },
    employees: officeEmployees,
};
officeRoleState.applyInitialFilters();
if (officeRoleState.availableEmployees().map(employee => employee.uid).join(',') !== 'office-west') {
    throw new Error('Der reine Büromitarbeiter*innen-Filter zeigt Personen mit vorrangiger Büroleitungsrolle.');
}

const ebRoleState = new CalendarState(new Set(['PDL']), { search: '', pathname: '/apps/flzcalendar/' }, { replaceState() {} }).restore();
ebRoleState.data = {
    defaultFilters: { people: [], roles: ['EB'], areas: [], vertical: true, showLeadershipStaff: false },
    currentUserProfile: { roles: [], areas: [] },
    employees: officeEmployees,
};
ebRoleState.applyInitialFilters();
if (ebRoleState.availableEmployees().map(employee => employee.uid).join(',') !== 'eb-west') {
    throw new Error('Der reine Einsatzbegleitungsfilter zeigt Personen mit vorrangiger Stellvertretungsrolle.');
}

// Explizite Personenauswahl schlägt Gruppenfilter: markierte Personen bleiben sichtbar,
// auch wenn ihre Rolle, ihr Bereich oder der Leitungs-/Stabsblock nicht gecheckt ist.
const explicitSelectionState = new CalendarState(
    new Set(['PDL']),
    { search: '?people=pfk,pdl&roles=Buero&areas=Bereich-West&staff=hidden', pathname: '/apps/flzcalendar/' },
    { replaceState() {} },
    role => areaScopedRoles.has(role),
).restore();
explicitSelectionState.data = {
    defaultFilters: null,
    currentUserProfile: { roles: [], areas: [] },
    employees: officeEmployees,
};
explicitSelectionState.applyInitialFilters();
if (explicitSelectionState.availableEmployees().map(employee => employee.uid).sort().join(',') !== 'pdl,pfk') {
    throw new Error('Explizit markierte Personen werden trotz nicht gecheckter Rollen-/Bereichs-/Stabsfilter ausgeblendet.');
}
if (explicitSelectionState.availableEmployees().some(employee => !['pfk', 'pdl'].includes(employee.uid))) {
    throw new Error('Bei expliziter Personenauswahl dürfen nicht markierte Personen nicht zusätzlich erscheinen.');
}

const emptyFilterState = new CalendarState(new Set(['PDL']), { search: '', pathname: '/apps/flzcalendar/' }, { replaceState() {} }).restore();
emptyFilterState.data = {
    defaultFilters: null,
    currentUserProfile: { roles: [], areas: [] },
    employees: officeEmployees,
};
emptyFilterState.applyInitialFilters();
if (!emptyFilterState.isUnfiltered() || emptyFilterState.availableEmployees().map(employee => employee.uid).join(',') !== officeEmployees.map(employee => employee.uid).join(',')) {
    throw new Error('Ohne Personen-, Rollen- oder Bereichsauswahl muessen alle Personen mit sichtbarer Planerrolle erscheinen.');
}
if ('empty' in emptyFilterState.toPreference()) throw new Error('Der ueberholte leere Eigengruppenfilter darf nicht mehr gespeichert werden.');
emptyFilterState.period = 'month';
if (emptyFilterState.toPreference().period !== 'month') throw new Error('Der Ansichtszeitraum wird nicht im persönlichen Standard gespeichert.');

const dialogContext = { window: {}, document: {}, Date };
execute('../../js/components/entry-dialog.js', entryDialog, dialogContext);
const dialog = Object.create(dialogContext.window.FlzCalendar.components.EntryDialog.prototype);
dialog.fields = { employee: { value: '' }, 'employee-name': { textContent: '' } };
dialog.setEmployees([{ uid: 'demo', displayName: 'Demo Person' }, { uid: 'other', displayName: 'Other Person' }]);
dialog.showEmployee('demo');
if (dialog.fields.employee.value !== 'demo' || dialog.fields['employee-name'].textContent !== 'Demo Person') {
    throw new Error('Der Eintragsdialog bindet die Zielperson nicht unveränderlich aus der Kalenderzelle.');
}
let startValidity = '';
let endValidity = '';
dialog.entries = () => [{ id: 7, employeeUid: 'demo', type: 'shift', start: '2026-07-06T10:00:00Z', end: '2026-07-06T18:00:00Z' }];
dialog.shiftDefaults = () => ({ '1': { enabled: true, start: '07:00', end: '15:00' } });
dialog.fields = {
    type: { value: 'shift' }, employee: { value: 'demo' },
    start: { value: '2026-07-06T13:00', setCustomValidity: value => { startValidity = value; } },
    end: { value: '2026-07-06T14:00', setCustomValidity: value => { endValidity = value; } },
    'entry-id': { value: '' }, 'time-help': { textContent: '' },
};
if (dialog.validate() !== false || startValidity === '' || endValidity === '') throw new Error('Dienstüberschneidung wurde im Dialog nicht blockiert.');
const suggestion = dialog.nextFreeShift('demo', new Date('2026-07-06T12:00:00'));
if (suggestion.start < new Date('2026-07-06T18:00:00Z') && suggestion.end > new Date('2026-07-06T10:00:00Z')) {
    throw new Error('Vorgeschlagener Dienst überschneidet den vorhandenen Dienst.');
}
dialog.entries = () => [];
dialog.shiftDefaults = () => ({ '1': { enabled: true, start: '20:00', end: '06:00' } });
const overnightSuggestion = dialog.nextFreeShift('demo', new Date('2026-07-06T12:00:00'));
if (overnightSuggestion.end - overnightSuggestion.start !== 10 * 60 * 60 * 1000) throw new Error('Persönlicher Nachtdienststandard wurde nicht übernommen.');
let recurrenceValidity = 'alt';
dialog.weekdays = Array.from({ length: 7 }, (_, index) => ({ value: String(index + 1), checked: false }));
dialog.fields = {
    'recurrence-frequency': { value: 'weekly', setCustomValidity: value => { recurrenceValidity = value; } },
    'recurrence-fields': { hidden: false }, 'recurrence-options': { hidden: true },
    'recurrence-weekdays': { hidden: true }, 'recurrence-interval': { required: false },
    'recurrence-until': { required: false, min: '', value: '' }, start: { value: '2026-07-06T09:00' },
};
dialog.updateRecurrence();
if (dialog.fields['recurrence-options'].hidden || dialog.fields['recurrence-weekdays'].hidden || !dialog.fields['recurrence-interval'].required || !dialog.fields['recurrence-until'].required || !dialog.weekdays[0].checked || recurrenceValidity !== '') {
    throw new Error('Wöchentliche Eingabe aktiviert Pflichtfelder oder Startwochentag nicht tastaturunabhängig.');
}
dialogContext.window.OC = { getTimeZone: () => 'Europe/Berlin' };
if (dialog.timezone() !== 'Europe/Berlin') throw new Error('Konfigurierte Nextcloud-Zeitzone wird nicht für die Serie übernommen.');
console.log('Calendar workflow smoke: OK');
