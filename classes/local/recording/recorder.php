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

namespace qtype_unichem\local\recording;

/**
 * Stores the steps in which students work on an answer.
 *
 * The browser reports the steps, so they explain how an answer came about but never replace it.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class recorder {
    /** @var string Table of the steps. */
    public const TABLE = 'qtype_unichem_telemetry';

    /** @var int Largest number of steps in one request. */
    public const MAX_BATCH = 100;

    /** @var int Largest number of steps of a question attempt. */
    public const MAX_STEPS = 3000;

    /** @var int Largest size of all steps of a question attempt in bytes. */
    public const MAX_TOTAL = 2000000;

    /** @var int Seconds by which a step can be later than the end of the attempt, for slow connections. */
    private const GRACE = 60;

    /** @var int Seconds to wait until another request of the same user has stored its steps. */
    private const PATIENCE = 10;

    /**
     * Whether the site records steps.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return (bool)get_config('qtype_unichem', 'recording');
    }

    /**
     * Whether the page should record the steps in a question.
     *
     * @param \question_attempt $qa Question attempt.
     * @param \question_display_options $options What is shown.
     * @return bool
     */
    public static function should_record(\question_attempt $qa, \question_display_options $options): bool {
        return self::is_enabled() && !$options->readonly && self::is_in_activity($qa, $options);
    }

    /**
     * Whether a question attempt is stored and belongs to an activity, unlike a preview from the question bank.
     *
     * @param \question_attempt $qa Question attempt.
     * @param \question_display_options $options What is shown.
     * @return bool
     */
    private static function is_in_activity(\question_attempt $qa, \question_display_options $options): bool {
        return is_numeric($qa->get_database_id()) && $options->context instanceof \core\context\module;
    }

    /**
     * Whether to offer the current user the recorded steps of a question.
     *
     * @param \question_attempt $qa Question attempt.
     * @param \question_display_options $options What is shown.
     * @return bool
     */
    public static function should_offer_replay(\question_attempt $qa, \question_display_options $options): bool {
        global $DB;
        return $options->readonly && self::is_in_activity($qa, $options)
            && has_capability('qtype/unichem:replay', $options->context)
            && $DB->record_exists(self::TABLE, ['questionattemptid' => $qa->get_database_id()])
            && attempt_info::find((int)$qa->get_database_id())?->can_replay();
    }

    /**
     * Store steps. Those that are stored already or not valid are left out.
     *
     * @param array[] $steps Steps, each with attemptid, pageload, seq, age (milliseconds), action and delta.
     * @param int $userid User who sends them.
     * @param int $patience Seconds to wait until another request of the user has stored its steps.
     * @return int[] Ids of question attempts that take no more steps.
     * @throws \moodle_exception If other requests of the user take too long. The browser tries again.
     */
    public static function save(array $steps, int $userid, int $patience = self::PATIENCE): array {
        // An attempt belongs to one user, so requests cannot fill the room that is left at the same time.
        $lock = \core\lock\lock_config::get_lock_factory('qtype_unichem_recorder')->get_lock("user$userid", $patience);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            return self::store($steps, $userid);
        } finally {
            $lock->release();
        }
    }

    /**
     * Store steps while no other request of the user does.
     *
     * @param array[] $steps Steps, see {@see recorder::save()}.
     * @param int $userid User who sends them.
     * @return int[] Ids of question attempts that take no more steps.
     */
    private static function store(array $steps, int $userid): array {
        global $DB;
        $attempts = [];
        foreach ($steps as $step) {
            $attempts[$step['attemptid']][] = $step;
        }
        $now = (int)floor(microtime(true) * 1000);
        $records = $stopped = [];
        foreach ($attempts as $id => $own) {
            $attempt = self::is_enabled() ? attempt_info::find($id) : null;
            if ($attempt?->userid !== $userid) {
                $stopped[] = $id;
                continue;
            }
            $new = self::make_records($attempt, $own, $now);
            if (self::has_room($id, $new)) {
                array_push($records, ...$new);
            } else {
                $stopped[] = $id;
            }
        }
        if ($records) {
            // If the same steps arrive twice at the same moment, the index refuses them and the browser tries again.
            $DB->insert_records(self::TABLE, $records);
        }
        return $stopped;
    }

    /**
     * Records of the steps that are new and valid.
     *
     * @param attempt_info $attempt Question attempt.
     * @param array[] $steps Steps.
     * @param int $now Current time in milliseconds.
     * @return array[] Records.
     */
    private static function make_records(attempt_info $attempt, array $steps, int $now): array {
        $latest = $attempt->timefinished === null ? $now : ($attempt->timefinished + self::GRACE) * 1000;
        $records = [];
        foreach ($steps as $step) {
            $action = action::tryFrom($step['action']);
            $delta = $action ? delta::read($action, $step['delta']) : null;
            $time = $now - max(0, $step['age']);
            if (!$delta || $step['seq'] < 0 || $time > $latest || !preg_match('~^[a-z0-9]{8,16}$~D', $step['pageload'])) {
                continue;
            }
            $records[$step['pageload'] . ' ' . $step['seq']] = [
                'questionattemptid' => $attempt->id, 'userid' => $attempt->userid, 'contextid' => $attempt->contextid,
                'pageload' => $step['pageload'], 'seq' => $step['seq'], 'eventtime' => max(0, $time),
                'timereceived' => intdiv($now, 1000), 'actiontype' => $action->value, 'delta' => $delta->to_json(),
            ];
        }
        return array_values(array_diff_key($records, self::find_stored($attempt->id, $records)));
    }

    /**
     * Steps that are stored already.
     *
     * @param int $attemptid Id of the question attempt.
     * @param array[] $records Records.
     * @return array<string, bool> By page load and number.
     */
    private static function find_stored(int $attemptid, array $records): array {
        global $DB;
        if (!$records) {
            return [];
        }
        [$pagesql, $pages] = $DB->get_in_or_equal(array_unique(array_column($records, 'pageload')), SQL_PARAMS_NAMED);
        [$seqsql, $numbers] = $DB->get_in_or_equal(array_unique(array_column($records, 'seq')), SQL_PARAMS_NAMED);
        $stored = $DB->get_records_select(
            self::TABLE,
            "questionattemptid = :attempt AND pageload $pagesql AND seq $seqsql",
            ['attempt' => $attemptid] + $pages + $numbers,
            '',
            'id, pageload, seq'
        );
        $keys = array_map(static fn(\stdClass $record): string => $record->pageload . ' ' . $record->seq, $stored);
        return array_fill_keys($keys, true);
    }

    /**
     * Whether more steps fit into the limits of a question attempt.
     *
     * @param int $attemptid Id of the question attempt.
     * @param array[] $records New records.
     * @return bool
     */
    private static function has_room(int $attemptid, array $records): bool {
        global $DB;
        $size = $DB->sql_length('delta');
        $used = $DB->get_record_sql(
            "SELECT COUNT(1) AS steps, COALESCE(SUM($size), 0) AS size
               FROM {" . self::TABLE . "}
              WHERE questionattemptid = :attempt",
            ['attempt' => $attemptid]
        );
        $added = array_sum(array_map('strlen', array_column($records, 'delta')));
        return $used->steps + count($records) <= self::MAX_STEPS && $used->size + $added <= self::MAX_TOTAL;
    }

    /**
     * Delete steps that are older than the site keeps them, and those of attempts that no longer exist.
     */
    public static function clean_up(): void {
        global $DB;
        $retention = (int)get_config('qtype_unichem', 'recordingretention');
        if ($retention > 0) {
            $DB->delete_records_select(self::TABLE, 'timereceived < :limit', ['limit' => time() - $retention]);
        }
        $DB->delete_records_select(self::TABLE, 'questionattemptid NOT IN (SELECT id FROM {question_attempts})');
    }
}
