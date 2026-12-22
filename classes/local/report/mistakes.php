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

namespace qtype_unichem\local\report;

use qtype_unichem\local\mode\item_result;
use qtype_unichem\local\mode\misconception;

/**
 * Counts how many students made which mistakes in the chemistry questions of a quiz.
 *
 * Every student counts once for each mistake, however many attempts there are. All versions of a question count together.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mistakes {
    /** @var int Number of quiz attempts that are read at a time. */
    private const BATCH = 100;

    /** @var array[] Questions by the id of their question bank entry, with their parts and mistakes. */
    private array $questions = [];

    /**
     * Constructor.
     *
     * @param int $quizid Id of the quiz.
     * @param int $groupid Id of the group, 0 for all students.
     */
    private function __construct(
        /** @var int Id of the quiz. */
        private readonly int $quizid,
        /** @var int Id of the group, 0 for all students. */
        private readonly int $groupid,
    ) {
    }

    /**
     * Whether students finished attempts with chemistry questions in a quiz.
     *
     * @param int $quizid Id of the quiz.
     * @return bool
     */
    public static function has_questions(int $quizid): bool {
        global $DB;
        $sql = "SELECT 1
                  FROM {quiz_attempts} quiza
                  JOIN {question_attempts} qa ON qa.questionusageid = quiza.uniqueid
                  JOIN {qtype_unichem_options} o ON o.questionid = qa.questionid
                 WHERE quiza.quiz = :quiz AND quiza.preview = 0 AND quiza.state = :state";
        return $DB->record_exists_sql($sql, ['quiz' => $quizid, 'state' => 'finished']);
    }

    /**
     * The report, from the cache if it is not older than some minutes.
     *
     * @param int $quizid Id of the quiz.
     * @param int $groupid Id of the group, 0 for all students.
     * @param bool $isfresh Whether to count again in any case.
     * @return array With time, students and questions, see {@see mistakes::export()}.
     */
    public static function get(int $quizid, int $groupid = 0, bool $isfresh = false): array {
        $cache = \core_cache\cache::make('qtype_unichem', 'mistakes');
        $key = $quizid . '_' . $groupid;
        $report = $isfresh ? false : $cache->get($key);
        if ($report === false) {
            $report = (new self($quizid, $groupid))->collect();
            $cache->set($key, $report);
        }
        return $report;
    }

    /**
     * Go through the attempts and count.
     *
     * @return array Report.
     */
    private function collect(): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/question/engine/lib.php');
        [$join, $params] = $this->groupid
            ? ['JOIN {groups_members} gm ON gm.userid = quiza.userid AND gm.groupid = :groupid', ['groupid' => $this->groupid]]
            : ['', []];
        $params += ['quiz' => $this->quizid, 'state' => 'finished'];
        $sql = "SELECT quiza.uniqueid, quiza.userid
                  FROM {quiz_attempts} quiza $join
                 WHERE quiza.quiz = :quiz AND quiza.preview = 0 AND quiza.state = :state
              ORDER BY quiza.uniqueid";
        $users = $DB->get_records_sql_menu($sql, $params);
        foreach (array_chunk($users, self::BATCH, true) as $batch) {
            $this->read_batch($batch);
        }
        return ['time' => time(), 'students' => count(array_unique($users)), 'questions' => $this->export()];
    }

    /**
     * Count the mistakes in some quiz attempts.
     *
     * @param array $users Users by the id of the question usage.
     */
    private function read_batch(array $users): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(array_keys($users), SQL_PARAMS_NAMED);
        $sql = "SELECT DISTINCT q.id, q.name, qv.questionbankentryid, qv.version
                  FROM {question_attempts} qa
                  JOIN {question} q ON q.id = qa.questionid AND q.qtype = :qtype
                  JOIN {question_versions} qv ON qv.questionid = q.id
                 WHERE qa.questionusageid $insql
              ORDER BY qv.version, q.id";
        $mapper = new \question_engine_data_mapper();
        foreach ($DB->get_records_sql($sql, $params + ['qtype' => 'unichem']) as $question) {
            $entry = (int)$question->questionbankentryid;
            $this->questions[$entry] ??= ['name' => '', 'version' => 0, 'parts' => []];
            if ($question->version > $this->questions[$entry]['version']) {
                $this->questions[$entry]['name'] = $question->name;
                $this->questions[$entry]['version'] = (int)$question->version;
            }
            $attempts = $mapper->load_attempts_at_question($question->id, new \qubaid_list(array_keys($users)));
            foreach ($attempts as $attempt) {
                $items = $attempt->get_question()->get_task()->grade($attempt->get_last_qt_data())->items;
                foreach ($items as $item) {
                    $this->count_item($entry, $item, (int)$users[$attempt->get_usage_id()]);
                }
            }
        }
    }

    /**
     * Count the result of one part of an answer.
     *
     * @param int $entry Id of the question bank entry.
     * @param item_result $item Result.
     * @param int $userid User.
     */
    private function count_item(int $entry, item_result $item, int $userid): void {
        if (!$item->answered) {
            return;
        }
        $parts = &$this->questions[$entry]['parts'];
        $parts[$item->id] ??= ['label' => $item->label, 'users' => [], 'mistakes' => []];
        $parts[$item->id]['users'][$userid] = true;
        if ($item->fraction >= 1) {
            return;
        }
        $istagged = misconception::is_code($item->code);
        $parts[$item->id]['mistakes'][$item->code] ??= [
            'code' => $istagged ? misconception::strip_code($item->code) : '',
            'text' => $istagged && $item->feedback !== '' ? $item->feedback : $item->message,
            'users' => [],
        ];
        $parts[$item->id]['mistakes'][$item->code]['users'][$userid] = true;
    }

    /**
     * Numbers without the users behind them. The mistakes that authors named come first, then the frequent ones.
     *
     * @return array[] Questions with name and parts. Parts have label, answered and mistakes. Mistakes have code (empty if the
     *     author did not name it), text and count.
     */
    private function export(): array {
        $questions = [];
        foreach ($this->questions as $question) {
            $parts = [];
            foreach ($question['parts'] as $part) {
                $mistakes = array_map(static fn(array $mistake): array => [
                    'code' => $mistake['code'], 'text' => $mistake['text'], 'count' => count($mistake['users']),
                ], $part['mistakes']);
                usort($mistakes, static fn(array $one, array $other): int =>
                    [$one['code'] === '', -$one['count']] <=> [$other['code'] === '', -$other['count']]);
                $parts[] = ['label' => $part['label'], 'answered' => count($part['users']), 'mistakes' => $mistakes];
            }
            $questions[] = ['name' => $question['name'], 'parts' => $parts];
        }
        \core_collator::asort_array_of_arrays_by_key($questions, 'name', \core_collator::SORT_NATURAL);
        return array_values($questions);
    }
}
