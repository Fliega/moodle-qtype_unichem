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
 * Where a question attempt belongs and who works on it.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class attempt_info {
    /**
     * Constructor.
     *
     * @param int $id Id of the question attempt.
     * @param int $contextid Context of the activity.
     * @param string $component Component that uses the question, such as mod_quiz.
     * @param int $userid User who works on it.
     * @param int|null $timefinished When it was finished, null if it is open.
     */
    private function __construct(
        /** @var int Id of the question attempt. */
        public readonly int $id,
        /** @var int Context of the activity. */
        public readonly int $contextid,
        /** @var string Component that uses the question. */
        public readonly string $component,
        /** @var int User who works on it. */
        public readonly int $userid,
        /** @var int|null When it was finished, null if it is open. */
        public readonly ?int $timefinished,
    ) {
    }

    /**
     * Find an attempt at a chemistry question in an activity.
     *
     * @param int $id Id of the question attempt.
     * @return self|null Null if there is none.
     */
    public static function find(int $id): ?self {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/question/engine/lib.php');
        // Quizzes can prepare attempts before students come, so the first step does not always tell whose attempt it is.
        $sql = "SELECT qa.id, qu.contextid, qu.component, quiza.userid AS quizuserid, first.userid AS stepuserid
                  FROM {question_attempts} qa
                  JOIN {question} q ON q.id = qa.questionid AND q.qtype = :qtype
                  JOIN {question_usages} qu ON qu.id = qa.questionusageid
                  JOIN {context} ctx ON ctx.id = qu.contextid AND ctx.contextlevel = :level
             LEFT JOIN {quiz_attempts} quiza ON quiza.uniqueid = qu.id AND qu.component = :quiz
             LEFT JOIN {question_attempt_steps} first ON first.questionattemptid = qa.id AND first.sequencenumber = 0
                 WHERE qa.id = :id";
        $params = ['qtype' => 'unichem', 'level' => CONTEXT_MODULE, 'quiz' => 'mod_quiz', 'id' => $id];
        $record = $DB->get_record_sql($sql, $params);
        if (!$record) {
            return null;
        }
        $steps = $DB->get_records(
            'question_attempt_steps',
            ['questionattemptid' => $id],
            'sequencenumber DESC',
            'id, state, timecreated',
            0,
            1
        );
        $last = reset($steps);
        $isfinished = $last && \question_state::get($last->state)->is_finished();
        return new self(
            (int)$record->id,
            (int)$record->contextid,
            (string)$record->component,
            (int)($record->quizuserid ?? $record->stepuserid),
            $isfinished ? (int)$last->timecreated : null
        );
    }

    /**
     * Whether the current user may look at the recorded steps.
     *
     * @return bool
     */
    public function can_replay(): bool {
        $context = \core\context::instance_by_id($this->contextid);
        if (!self::has_capabilities($context, $this->component)) {
            return false;
        }
        [$course, $cm] = get_course_and_cm_from_cmid($context->instanceid);
        return groups_user_groups_visible($course, $this->userid, $cm);
    }

    /**
     * Whether the current user may look at recorded steps in an activity, apart from groups.
     *
     * @param \core\context $context Context of the activity.
     * @param string $component Component that uses the question.
     * @return bool
     */
    private static function has_capabilities(\core\context $context, string $component): bool {
        return has_capability('qtype/unichem:replay', $context)
            && ($component !== 'mod_quiz' || has_capability('mod/quiz:viewreports', $context));
    }
}
