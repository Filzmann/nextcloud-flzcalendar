(function() {
    'use strict';
    const CalendarDate = window.FlzCalendar.modules.CalendarDate;
    const l10n = window.FlzCalendar.l10n;

    /**
     * Zweck: Rendert die Wochen- oder Monatsmatrix in beiden Ausrichtungen inklusive Fachgruppen- und Hierarchiesortierung.
     * Zusammenspiel: main.js filtert Personen; CalendarCell rendert den Inhalt eines Mitarbeiter-Tags.
     */
    class WeekTable {
        constructor(options) {
            this.container = options.container;
            this.calendarCell = options.calendarCell;
            this.organization = options.organization;
            this.timeline = new window.FlzCalendar.modules.CalendarTimeline();
            this.holidays = options.holidays || new window.FlzCalendar.modules.HolidayCalendar();
        }

        setHolidays(calendars) { this.holidays.set(calendars); }

        render(employees, state) {
            const previousWrap = this.container.querySelector?.('.flz-calendar-table-wrap');
            const previousScroll = { left: previousWrap?.scrollLeft || 0, top: previousWrap?.scrollTop || 0 };
            const orderedEmployees = this.orderedEmployees(employees);
            const range = state.visibleRange();
            const days = this.daysInRange(range.start, range.end);
            const matrix = this.periodMatrix(orderedEmployees, state, days);
            this.container.replaceChildren(matrix);
            const wrap = matrix.children[0];
            wrap.scrollLeft = previousScroll.left;
            wrap.scrollTop = previousScroll.top;
        }

        periodMatrix(employees, state, days) {
            const block = document.createElement('section');
            block.className = 'flz-calendar-period-matrix';
            const wrap = document.createElement('div');
            wrap.className = 'flz-calendar-table-wrap flz-table-wrap';
            const table = document.createElement('table');
            table.className = 'flz-calendar-calendar flz-table';
            const caption = this.node('caption', l10n.t('Geplante Dienste und Termine je Mitarbeiter*in'));
            const head = document.createElement('thead');
            const body = document.createElement('tbody');
            table.append(caption, head, body);
            wrap.append(table);
            block.append(wrap);
            const activeMonth = state.period === 'month' ? state.month : null;
            const compactDays = new Set(days
                .filter(day => this.isCompactDay(day, state, employees))
                .map(day => CalendarDate.isoDay(day)));
            if (state.vertical) this.vertical(employees, state, days, head, body, activeMonth, compactDays);
            else this.horizontal(employees, state, days, head, body, activeMonth, compactDays);
            block.append(this.mobileCalendar(employees, state, days, activeMonth));
            return block;
        }

        mobileCalendar(employees, state, days, activeMonth = null) {
            const list = document.createElement('div');
            list.className = 'flz-calendar-mobile-calendar';
            if (employees.length === 0) {
                list.append(this.node('p', l10n.t('Keine Personen entsprechen den aktuellen Filtern.'), 'flz-calendar-mobile-empty'));
                return list;
            }
            for (const day of days) {
                const section = document.createElement('details');
                section.className = this.classes('flz-calendar-mobile-day', 'flz-details', this.dayClasses(day, activeMonth));
                section.open = state.period === 'week'
                    || (activeMonth !== null && day.getDate() === 1 && !this.outsideMonth(day, activeMonth));
                const summary = this.node('summary', this.dayLabel(day, { weekday: 'long', day: '2-digit', month: 'long' }));
                const holiday = this.holidays.name(day);
                if (holiday) {
                    summary.title = holiday;
                    summary.append(this.node('span', holiday, 'flz-calendar-mobile-holiday'));
                }
                section.append(summary);
                for (const employee of employees) section.append(this.mobilePerson(employee, day, state));
                list.append(section);
            }
            return list;
        }

        mobilePerson(employee, day, state) {
            const article = document.createElement('article');
            article.className = 'flz-calendar-mobile-person';
            article.append(
                this.node('h3', employee.displayName),
                this.node('p', this.clusterLabel(employee), 'flz-calendar-mobile-person-context'),
            );
            const dayEnd = new Date(day); dayEnd.setDate(dayEnd.getDate() + 1);
            const overlaps = value => value.employeeUid === employee.uid
                && new Date(value.start) < dayEnd
                && new Date(value.end) > day;
            const entries = state.data.entries.filter(overlaps);
            const absences = (state.data.absences || []).filter(overlaps);
            const planningConflicts = (state.data.planningConflicts || []).filter(overlaps);
            const cell = document.createElement('div');
            cell.className = 'flz-calendar-mobile-cell';
            cell.dataset.employeeUid = employee.uid;
            cell.dataset.day = CalendarDate.isoDay(day);
            cell.innerHTML = this.calendarCell.render(entries, employee, absences, null, day, null, planningConflicts);
            article.append(cell);
            return article;
        }

        vertical(employees, state, days, head, body, activeMonth = null, compactDays = new Set()) {
            const header = document.createElement('tr'); header.append(this.node('th', l10n.t('Mitarbeiter*in')));
            for (const day of days) {
                const compact = compactDays.has(CalendarDate.isoDay(day));
                const dayHeading = this.node('th', this.dayLabel(day, { weekday: 'short', day: '2-digit', month: '2-digit' }), this.dayClasses(day, activeMonth, compact));
                dayHeading.title = this.holidays.name(day);
                dayHeading.scope = 'col'; header.append(dayHeading);
            }
            head.replaceChildren(header);

            const rows = [];
            let previousCluster = null;
            for (const employee of employees) {
                const cluster = this.clusterLabel(employee);
                if (!state.selected.size && cluster !== previousCluster) {
                    const groupRow = document.createElement('tr');
                    const groupCell = this.node('th', cluster, 'flz-calendar-group-heading');
                    groupCell.colSpan = days.length + 1; groupRow.append(groupCell); rows.push(groupRow); previousCluster = cluster;
                }
                const row = document.createElement('tr');
                const name = this.node('th', employee.displayName, this.classes('flz-calendar-person-heading', state.selected.has(employee.uid) ? 'flz-calendar-selected' : ''));
                name.scope = 'row'; row.append(name);
                const employeeEntries = state.data.entries.filter(entry => entry.employeeUid === employee.uid);
                const employeePlanningConflicts = (state.data.planningConflicts || []).filter(conflict => conflict.employeeUid === employee.uid);
                const layout = this.timeline.layout([...employeeEntries, ...employeePlanningConflicts], days);
                for (const day of days) {
                    row.append(this.cellFor(employee, day, state.data.entries, state.data.absences || [], state.data.planningConflicts || [], layout, activeMonth, compactDays.has(CalendarDate.isoDay(day))));
                }
                rows.push(row);
            }
            body.replaceChildren(...rows);
        }

        horizontal(employees, state, days, head, body, activeMonth = null, compactDays = new Set()) {
            const header = document.createElement('tr'); header.append(this.node('th', l10n.t('Tag')));
            for (const employee of employees) {
                const name = this.node('th', employee.displayName, this.classes('flz-calendar-person-heading', state.selected.has(employee.uid) ? 'flz-calendar-selected' : ''));
                name.scope = 'col'; header.append(name);
            }
            head.replaceChildren(header);
            const rows = days.map(day => {
                const row = document.createElement('tr');
                const compact = compactDays.has(CalendarDate.isoDay(day));
                const label = this.node('th', this.dayLabel(day, { weekday: 'long', day: '2-digit', month: '2-digit' }), this.dayClasses(day, activeMonth, compact));
                label.title = this.holidays.name(day);
                label.scope = 'row'; row.append(label);
                const dayEnd = new Date(day); dayEnd.setDate(dayEnd.getDate() + 1);
                const visibleUids = new Set(employees.map(employee => employee.uid));
                const dayEntries = state.data.entries.filter(entry => visibleUids.has(entry.employeeUid) && new Date(entry.start) < dayEnd && new Date(entry.end) > day);
                const dayPlanningConflicts = (state.data.planningConflicts || []).filter(conflict => visibleUids.has(conflict.employeeUid) && new Date(conflict.start) < dayEnd && new Date(conflict.end) > day);
                const layout = this.timeline.layout([...dayEntries, ...dayPlanningConflicts], [day]);
                for (const employee of employees) row.append(this.cellFor(employee, day, state.data.entries, state.data.absences || [], state.data.planningConflicts || [], layout, activeMonth, compact));
                return row;
            });
            body.replaceChildren(...rows);
        }

        cellFor(employee, day, allEntries, allAbsences, allPlanningConflicts, layout, activeMonth = null, compact = false) {
            const cell = document.createElement('td');
            const dayEnd = new Date(day); dayEnd.setDate(dayEnd.getDate() + 1);
            const entries = allEntries.filter(entry => entry.employeeUid === employee.uid && new Date(entry.start) < dayEnd && new Date(entry.end) > day);
            const absences = allAbsences.filter(absence => absence.employeeUid === employee.uid && new Date(absence.start) < dayEnd && new Date(absence.end) > day);
            const planningConflicts = allPlanningConflicts.filter(conflict => conflict.employeeUid === employee.uid && new Date(conflict.start) < dayEnd && new Date(conflict.end) > day);
            cell.dataset.employeeUid = employee.uid;
            cell.dataset.day = CalendarDate.isoDay(day);
            if (compact) cell.classList.add('flz-calendar-compact-day');
            if (this.outsideMonth(day, activeMonth)) cell.classList.add('flz-calendar-outside-month');
            if (this.isWeekend(day)) cell.classList.add('flz-calendar-weekend');
            const holiday = this.holidays.name(day);
            if (holiday) {
                cell.classList.add('flz-calendar-holiday');
                cell.dataset.holiday = holiday;
            }
            cell.innerHTML = this.calendarCell.render(entries, employee, absences, layout, day, this.timeline, planningConflicts);
            return cell;
        }

        dayLabel(day, options) {
            return l10n.date(day, options);
        }

        dayClasses(day, activeMonth, compact = false) {
            return this.classes(
                compact ? 'flz-calendar-compact-day' : '',
                this.outsideMonth(day, activeMonth) ? 'flz-calendar-outside-month' : '',
                this.isWeekend(day) ? 'flz-calendar-weekend' : '',
                this.holidays.name(day) ? 'flz-calendar-holiday' : '',
            );
        }

        isWeekend(day) {
            return day.getDay() === 0 || day.getDay() === 6;
        }

        outsideMonth(day, activeMonth) {
            return activeMonth !== null && (day.getFullYear() !== activeMonth.getFullYear() || day.getMonth() !== activeMonth.getMonth());
        }

        isCompactDay(day, state, employees) {
            if (!this.isWeekend(day) && !this.holidays.name(day)) return false;
            const dayEnd = new Date(day);
            dayEnd.setDate(dayEnd.getDate() + 1);
            const visibleUids = new Set(employees.map(employee => employee.uid));
            const overlaps = value => visibleUids.has(value.employeeUid)
                && new Date(value.start) < dayEnd
                && new Date(value.end) > day;
            return !state.data.entries.some(overlaps) && !(state.data.planningConflicts || []).some(overlaps);
        }

        clusterLabel(employee) {
            const organization = this.organization();
            const staffRoles = new Set(organization.leadershipStaffRoleGroups());
            if (employee.roles.some(role => staffRoles.has(role))) return organization.staffBlockLabel;
            const roleNames = employee.roles.slice()
                .sort((a, b) => organization.roleOrder(a) - organization.roleOrder(b))
                .map(value => organization.roleShortLabel(value));
            const roles = roleNames.length > 1 ? `${roleNames[0]} (${roleNames.slice(1).join(', ')})` : roleNames[0] || l10n.t('Ohne Fachrolle');
            const areas = employee.areas.slice()
                .sort((a, b) => organization.areaOrder(a) - organization.areaOrder(b))
                .map(value => organization.areaShortLabel(value)).join('/');
            return areas ? `${roles}-${areas}` : roles;
        }

        orderedEmployees(employees) {
            return employees.slice().sort((a, b) => this.employeeOrder(a, b));
        }

        employeeOrder(a, b) {
            const roleComparison = this.groupRoleRank(a) - this.groupRoleRank(b);
            if (roleComparison !== 0) return roleComparison;
            const areaComparison = this.groupAreaRank(a) - this.groupAreaRank(b);
            if (areaComparison !== 0) return areaComparison;
            const clusterComparison = this.clusterLabel(a).localeCompare(this.clusterLabel(b), l10n.locale);
            if (clusterComparison !== 0) return clusterComparison;
            const hierarchyComparison = this.staffRank(a) - this.staffRank(b);
            return hierarchyComparison || a.displayName.localeCompare(b.displayName, l10n.locale);
        }

        groupRoleRank(employee) {
            const organization = this.organization();
            const staffRoles = organization.staffRoleGroups();
            const staffRoleSet = new Set(staffRoles);
            if (employee.roles.some(role => staffRoleSet.has(role))) {
                return Math.min(...staffRoles.map(role => organization.roleOrder(role)));
            }
            return this.staffRank(employee);
        }

        groupAreaRank(employee) {
            const organization = this.organization();
            const staffRoles = new Set(organization.staffRoleGroups());
            if (employee.roles.some(role => staffRoles.has(role))) return Number.MIN_SAFE_INTEGER;
            const ranks = employee.areas.map(area => organization.areaOrder(area));
            return ranks.length ? Math.min(...ranks) : Number.MAX_SAFE_INTEGER;
        }

        staffRank(employee) {
            const ranks = employee.roles.map(role => this.organization().roleOrder(role));
            return ranks.length ? Math.min(...ranks) : Number.MAX_SAFE_INTEGER;
        }

        daysInRange(start, end) {
            const days = [];
            for (let day = new Date(start); day < end; day.setDate(day.getDate() + 1)) days.push(new Date(day));
            return days;
        }
        classes(...values) { return values.filter(Boolean).join(' '); }
        node(tag, value, className) { const result = document.createElement(tag); result.textContent = value; if (className) result.className = className; return result; }
    }

    window.FlzCalendar = window.FlzCalendar || {};
    window.FlzCalendar.components = window.FlzCalendar.components || {};
    window.FlzCalendar.components.WeekTable = WeekTable;
})();
