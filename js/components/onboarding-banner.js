(function() {
    'use strict';
    const l10n = window.FlzCalendar.l10n;

    /** Zweck: Onboarding-Banner für Store-Neuinstallationen ohne Organisationsdefinition. */
    class OnboardingBanner {
        constructor(options) {
            this.container = options.container || document.getElementById('flz-calendar-onboarding');
            this.repository = options.repository;
            this.onSaved = options.onSaved || (() => {});
            this.onError = options.onError || (() => {});
            this.checkboxes = [];
            this.busy = false;
        }

        /** Blendet das Banner nur für Admins ohne konfigurierte Organisation ein. */
        async refresh(viewContext) {
            if (!viewContext || viewContext.organizationConfigured || !viewContext.isAdmin) {
                this.hide();
                return;
            }
            try {
                this.render(await this.repository.onboarding());
            } catch (error) {
                this.hide();
                this.onError(error);
            }
        }

        hide() {
            this.checkboxes = [];
            this.container.replaceChildren();
            this.container.hidden = true;
        }

        render(data) {
            this.checkboxes = [];
            this.container.replaceChildren();
            if (!data || data.configured) {
                this.container.hidden = true;
                return;
            }
            const banner = document.createElement('div');
            banner.className = 'flz-calendar-onboarding';
            banner.setAttribute('role', 'region');
            banner.setAttribute('aria-label', l10n.t('Kalender-Gruppen zuordnen'));
            const heading = document.createElement('strong');
            heading.textContent = l10n.t('Kalender-Gruppen zuordnen');
            const text = document.createElement('p');
            text.textContent = l10n.t('Weisen Sie bestehende Gruppen dem Kalender zu, damit deren Mitglieder im Kalender sichtbar sind. Ohne Zuordnung ist nur die Administrator-Gruppe sichtbar.');
            const groups = data.groups || [];
            const list = document.createElement('ul');
            list.className = 'flz-calendar-onboarding-groups';
            for (const group of groups) {
                const item = document.createElement('li');
                const label = document.createElement('label');
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = group.assigned === true;
                checkbox.dataset.gid = group.gid;
                const name = document.createElement('span');
                name.textContent = `${group.displayName || group.gid} (${l10n.n('{count} Mitglied', '{count} Mitglieder', group.members || 0, { count: group.members || 0 })})`;
                label.append(checkbox, name);
                item.append(label);
                list.append(item);
                this.checkboxes.push(checkbox);
            }
            const save = document.createElement('button');
            save.type = 'button';
            save.className = 'primary';
            save.textContent = l10n.t('Zuordnung speichern');
            save.disabled = groups.length === 0;
            save.addEventListener('click', () => this.save());
            banner.append(heading, text, groups.length
                ? list
                : Object.assign(document.createElement('p'), { textContent: l10n.t('Keine Gruppen vorhanden.') }), save);
            this.container.append(banner);
            this.container.hidden = false;
        }

        async save() {
            if (this.busy) return;
            const groups = this.checkboxes.filter(checkbox => checkbox.checked).map(checkbox => checkbox.dataset.gid);
            if (groups.length === 0) {
                this.onError(l10n.t('Mindestens eine Gruppe muss zugeordnet werden.'));
                return;
            }
            this.busy = true;
            try {
                const result = await this.repository.saveOnboarding(groups);
                this.hide();
                this.onSaved(result);
            } catch (error) {
                this.onError(error);
            } finally {
                this.busy = false;
            }
        }
    }

    window.FlzCalendar = window.FlzCalendar || {};
    window.FlzCalendar.components = window.FlzCalendar.components || {};
    window.FlzCalendar.components.OnboardingBanner = OnboardingBanner;
})();
