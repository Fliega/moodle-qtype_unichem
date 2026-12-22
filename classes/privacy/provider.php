<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace qtype_unichem\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use qtype_unichem\local\recording\recorder;

/**
 * Privacy provider for the recorded steps and the remembered settings of the last new question.
 *
 * Answers belong to the question engine, which exports and deletes them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /** @var string[] Remembered settings. */
    private const PREFERENCES = [
        'defaultmark', 'penalty', 'numerictolerance', 'enforcesigfigs', 'sigfigtolerance', 'negativepenalty',
    ];

    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $fields = [];
        foreach (['questionattemptid', 'userid', 'eventtime', 'timereceived', 'actiontype', 'delta'] as $field) {
            $fields[$field] = 'privacy:metadata:telemetry:' . $field;
        }
        $collection->add_database_table(recorder::TABLE, $fields, 'privacy:metadata:telemetry');
        foreach (self::PREFERENCES as $name) {
            $collection->add_user_preference('qtype_unichem_' . $name, 'privacy:preference:' . $name);
        }
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contexts = new contextlist();
        $table = recorder::TABLE;
        $contexts->add_from_sql("SELECT DISTINCT contextid FROM {{$table}} WHERE userid = :userid", ['userid' => $userid]);
        return $contexts;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        $table = recorder::TABLE;
        $params = ['contextid' => $userlist->get_context()->id];
        $userlist->add_from_sql('userid', "SELECT userid FROM {{$table}} WHERE contextid = :contextid", $params);
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            $params = ['contextid' => $context->id, 'userid' => $contextlist->get_user()->id];
            $records = $DB->get_recordset(recorder::TABLE, $params, 'questionattemptid, eventtime, pageload, seq');
            $attempts = [];
            foreach ($records as $record) {
                $attempts[$record->questionattemptid][] = (object)[
                    'eventtime' => transform::datetime(intdiv((int)$record->eventtime, 1000)),
                    'timereceived' => transform::datetime($record->timereceived),
                    'actiontype' => $record->actiontype,
                    'delta' => $record->delta,
                ];
            }
            $records->close();
            foreach ($attempts as $id => $steps) {
                $path = [get_string('recordedsteps', 'qtype_unichem'), (string)$id];
                writer::with_context($context)->export_data($path, (object)['steps' => $steps]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $DB->delete_records(recorder::TABLE, ['contextid' => $context->id]);
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contextids() as $contextid) {
            $DB->delete_records(recorder::TABLE, ['contextid' => $contextid, 'userid' => $contextlist->get_user()->id]);
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if (!$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $params['contextid'] = $userlist->get_context()->id;
        $DB->delete_records_select(recorder::TABLE, "contextid = :contextid AND userid $insql", $params);
    }

    #[\Override]
    public static function export_user_preferences(int $userid) {
        foreach (self::PREFERENCES as $name) {
            $value = get_user_preferences('qtype_unichem_' . $name, null, $userid);
            if ($value !== null) {
                $description = get_string('privacy:preference:' . $name, 'qtype_unichem');
                $value = $name === 'enforcesigfigs' ? transform::yesno($value) : $value;
                writer::export_user_preference('qtype_unichem', $name, $value, $description);
            }
        }
    }
}
