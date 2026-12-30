<?php

declare(strict_types=1);

namespace OCA\FlzCalendar\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * DPA-Angebots-Log (Merkmal „D“): flz_calendar_dpa_log protokolliert
 * Terminblockierungen (MeetingService::block) an D-markierten Assistenzen.
 * Fail-closed: ohne flz_dpa-Vertrag dpa-d-marked bleibt die Tabelle leer.
 */
final class Version000010Date20261221 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        if (!$schema->hasTable('flz_calendar_dpa_log')) {
            $t = $schema->createTable('flz_calendar_dpa_log');
            $t->addColumn('id', Types::BIGINT, ['autoincrement'=>true,'notnull'=>true,'unsigned'=>true]);
            $t->addColumn('meeting_uid', Types::STRING, ['length'=>64,'notnull'=>true]);
            $t->addColumn('employee_uid', Types::STRING, ['length'=>255,'notnull'=>true]);
            $t->addColumn('kind', Types::STRING, ['length'=>16,'notnull'=>true]); // offer
            $t->addColumn('channel', Types::STRING, ['length'=>16,'notnull'=>false]); // calendar
            $t->addColumn('outcome', Types::STRING, ['length'=>16,'notnull'=>false]);
            $t->addColumn('blocked_start', Types::DATETIME_IMMUTABLE, ['notnull'=>true]);
            $t->addColumn('actor_uid', Types::STRING, ['length'=>255,'notnull'=>true]);
            $t->addColumn('occurred_at', Types::DATETIME_IMMUTABLE, ['notnull'=>true]);
            $t->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['notnull'=>true]);
            $t->setPrimaryKey(['id']);
            $t->addIndex(['meeting_uid'],'flz_cal_dpa_log_meeting');
            $t->addIndex(['employee_uid'],'flz_cal_dpa_log_emp');
        }
        return $schema;
    }
}
