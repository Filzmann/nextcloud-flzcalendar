      <section class="flz-calendar-overview" aria-labelledby="flz-calendar-overview-heading">
        <div class="flz-calendar-overview-header">
            <h2 id="flz-calendar-overview-heading"><?php p($l->t('Wochenplan')); ?></h2>
            <nav aria-label="<?php p($l->t('Kalendernavigation')); ?>" class="flz-calendar-navigation">
                <div class="flz-calendar-period-toggle flz-buttonset" role="group" aria-label="<?php p($l->t('Ansichtszeitraum')); ?>">
                    <button type="button" id="flz-calendar-period-week" aria-pressed="true"><?php p($l->t('Woche')); ?></button>
                    <button type="button" id="flz-calendar-period-month" aria-pressed="false"><?php p($l->t('Monat')); ?></button>
                </div>
                <button type="button" id="flz-calendar-previous-period"><?php p($l->t('Vorherige Woche')); ?></button>
                <output id="flz-calendar-week-label" aria-live="polite"></output>
                <label id="flz-calendar-week-picker"><?php p($l->t('KW')); ?> <input id="flz-calendar-week-number" type="week"></label>
                <label id="flz-calendar-month-picker" hidden><?php p($l->t('Monat')); ?> <input id="flz-calendar-month-number" type="month"></label>
                <button type="button" id="flz-calendar-next-period"><?php p($l->t('Nächste Woche')); ?></button>
                <button type="button" id="flz-calendar-toggle-view" aria-pressed="false"><?php p($l->t('Tage als Zeilen')); ?></button>
            </nav>
        </div>
        <div id="flz-calendar-calendar-tables" class="flz-calendar-calendar-tables">
            <p><?php p($l->t('Daten werden geladen.')); ?></p>
        </div>
      </section>
