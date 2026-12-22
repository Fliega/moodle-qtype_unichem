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

namespace qtype_unichem\tests;

use mod_quiz\quiz_attempt;
use qtype_unichem\local\molecule\drawing_maker;

/**
 * Helps tests with attempts at chemistry questions in a quiz.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait quiz_attempts {
    /** @var \stdClass Course. */
    protected \stdClass $course;

    /** @var \stdClass Quiz. */
    protected \stdClass $quiz;

    /**
     * Create a quiz with a structure to draw. Its mirror image is a typical mistake.
     */
    protected function create_quiz(): void {
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->quiz = $generator->create_module('quiz', ['course' => $this->course->id, 'grade' => 100, 'sumgrades' => 1]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category();
        $definition = json_encode(['mode' => 'structure', 'drawing' => [
            'name' => '(R)-butan-2-ol', 'structures' => ['C[C@@H](O)CC'],
            'misconceptions' => [['code' => 'mirror', 'structure' => 'C[C@H](O)CC', 'feedback' => 'Look at the priorities.']],
        ]]);
        $question = $questions->create_question('unichem', 'butanol', ['category' => $category->id, 'definition' => $definition]);
        quiz_add_quiz_question($question->id, $this->quiz);
    }

    /**
     * Start an attempt.
     *
     * @param int $userid Student.
     * @return \stdClass Record of the quiz attempt, with questionattemptid.
     */
    protected function start_quiz_attempt(int $userid): \stdClass {
        global $DB;
        $this->setUser($userid);
        $attempt = $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_attempt($this->quiz->id, $userid);
        $record = $DB->get_record('quiz_attempts', ['id' => $attempt->id], '*', MUST_EXIST);
        $record->questionattemptid = (int)$DB->get_field('question_attempts', 'id', ['questionusageid' => $record->uniqueid]);
        return $record;
    }

    /**
     * Submit an attempt.
     *
     * @param \stdClass $attempt Record of the quiz attempt.
     * @param string $smiles Structure to answer with.
     */
    protected function finish_quiz_attempt(\stdClass $attempt, string $smiles): void {
        $response = [1 => ['answer' => self::draw($smiles)]];
        quiz_attempt::create($attempt->id)->process_submitted_actions(time(), false, $response);
        // The way to finish an attempt differs between versions of Moodle, the generator knows it.
        $this->getDataGenerator()->get_plugin_generator('mod_quiz')->submit_responses($attempt->id, [], false, true);
    }

    /**
     * Draw a structure.
     *
     * @param string $smiles SMILES.
     * @return string Drawing as JSON.
     */
    protected static function draw(string $smiles): string {
        return drawing_maker::read($smiles)->to_json();
    }

    /**
     * A step as the browser sends it.
     *
     * @param int $attemptid Id of the question attempt.
     * @param int $seq Number of the step.
     * @param string $action What happened.
     * @param array $delta Change of the answer.
     * @param int $age Milliseconds since the step.
     * @param string $pageload Name of the page view.
     * @return array
     */
    protected static function make_step(
        int $attemptid,
        int $seq,
        string $action,
        array $delta = [],
        int $age = 0,
        string $pageload = 'abcdefgh',
    ): array {
        return [
            'attemptid' => $attemptid, 'pageload' => $pageload, 'seq' => $seq, 'age' => $age, 'action' => $action,
            'delta' => json_encode((object)$delta),
        ];
    }
}
