      <details id="flz-calendar-filters" class="flz-calendar-filters flz-details">
        <summary id="flz-calendar-filter-heading" aria-controls="flz-calendar-filter-panel"><?php p($l->t('Filter und Personenvergleich')); ?> <span id="flz-calendar-filter-status" class="flz-calendar-filter-status"><?php p($l->t('Alle Personen')); ?></span></summary>
        <div id="flz-calendar-filter-panel" class="flz-calendar-filter-grid" role="group" aria-labelledby="flz-calendar-filter-heading">
            <fieldset><legend><?php p($l->t('Rollen')); ?></legend><div id="flz-calendar-role-filters"></div></fieldset>
            <fieldset><legend><?php p($l->t('Bereiche')); ?></legend><div id="flz-calendar-area-filters"></div></fieldset>
            <div class="flz-calendar-person-filter">
                <label for="flz-calendar-person-search"><?php p($l->t('Person suchen')); ?></label>
                <input id="flz-calendar-person-search" type="search" autocomplete="off" aria-controls="flz-calendar-search-results">
                <ul id="flz-calendar-search-results" class="flz-calendar-search-results"></ul>
            </div>
            <div class="flz-calendar-selection-filter">
                <strong><?php p($l->t('Ausgewählte Personen')); ?></strong>
                <ul id="flz-calendar-selected-people" class="flz-calendar-selected-people"><li><?php p($l->t('Keine explizite Auswahl – Gruppenfilter gelten.')); ?></li></ul>
                <div class="flz-calendar-selection-actions flz-buttonset">
                    <button type="button" id="flz-calendar-reset-selection" hidden><span class="flz-calendar-button-icon icon-close" aria-hidden="true"></span><span><?php p($l->t('Auswahl zurücksetzen')); ?></span></button>
                    <button type="button" id="flz-calendar-open-meeting-finder" disabled><span class="flz-calendar-button-icon icon-calendar-dark" aria-hidden="true"></span><span><?php p($l->t('Meetinglücke finden')); ?></span></button>
                </div>
            </div>
            <div class="flz-calendar-filter-actions flz-buttonset">
                <button type="button" id="flz-calendar-save-default"><?php p($l->t('Zum Standard machen')); ?></button>
                <button type="button" id="flz-calendar-close-filters"><?php p($l->t('Schließen')); ?></button>
            </div>
        </div>
      </details>
