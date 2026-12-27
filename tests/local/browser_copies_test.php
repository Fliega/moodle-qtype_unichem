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

namespace qtype_unichem\local;

use core\hook\output\before_footer_html_generation;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use question_engine;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(browser_copies::class)]
/**
 * Tests of the data with which the browser throws away its copies of answers.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\browser_copies
 */
final class browser_copies_test extends \advanced_testcase {
    /**
     * Start an attempt at a quiz with one question.
     *
     * @return quiz_attempt
     */
    private function start_quiz(): quiz_attempt {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course);
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'questionsperpage' => 0, 'sumgrades' => 1]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        $question = $questions->create_question('unichem', 'butanol', ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        quiz_settings::create((int)$quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        $this->setUser($student);
        $attempt = $generator->get_plugin_generator('mod_quiz')->create_attempt($quiz->id, $student->id);
        return quiz_attempt::create($attempt->id);
    }

    public function test_hash_is_the_one_of_the_browser(): void {
        // Calculated with the module qtype_unichem/received.
        $this->assertSame('811c9dc5', browser_copies::hash(''));
        $this->assertSame('325953ba', browser_copies::hash('{"case":{"diagnosis":"d2"}}'));
        $this->assertSame('e2e62f81', browser_copies::hash('Größe 5′ 🧬'));
    }

    public function test_received_answers_have_their_age(): void {
        $attempt = $this->start_quiz();
        $usage = question_engine::load_questions_usage_by_activity($attempt->get_uniqueid());
        $this->assertSame([], browser_copies::export_received($usage->get_question_attempt(1), 'answer'));
        $now = time();
        foreach ([[300, 'first'], [200, 'second'], [100, '']] as [$age, $answer]) {
            $usage->process_action(1, ['answer' => $answer], $now - $age);
        }
        $qa = $usage->get_question_attempt(1);
        $received = browser_copies::export_received($qa, 'answer');
        $this->assertSame(array_map([browser_copies::class, 'hash'], ['', 'second', 'first']), array_column($received, 0));
        foreach ([100, 200, 300] as $index => $age) {
            $this->assertEqualsWithDelta($age, $received[$index][1], 5);
        }
    }

    public function test_automatically_saved_answers_have_arrived(): void {
        $attempt = $this->start_quiz();
        $usage = question_engine::load_questions_usage_by_activity($attempt->get_uniqueid());
        $usage->process_autosave(1, ['answer' => 'first'], time() - 50);
        question_engine::save_questions_usage_by_activity($usage);
        $usage = question_engine::load_questions_usage_by_activity($attempt->get_uniqueid());
        $received = browser_copies::export_received($usage->get_question_attempt(1), 'answer');
        $this->assertSame(browser_copies::hash('first'), $received[0][0]);
        $this->assertEqualsWithDelta(50, $received[0][1], 5);
    }

    public function test_copies_are_deleted_after_submission(): void {
        global $PAGE, $SESSION;
        $this->preventResetByRollback();
        $attempt = $this->start_quiz();
        $usageid = (int)$attempt->get_uniqueid();
        $PAGE->set_url('/');
        $usage = question_engine::load_questions_usage_by_activity($usageid);
        browser_copies::remember($usage->get_question_attempt(1));
        $this->assertSame([$usageid => false], $SESSION->qtype_unichem_copies);
        browser_copies::before_footer(new before_footer_html_generation($PAGE->get_renderer('core')));
        $this->assertSame([$usageid => false], $SESSION->qtype_unichem_copies);
        self::submit($attempt);
        $this->assertSame([$usageid => true], $SESSION->qtype_unichem_copies);
        browser_copies::before_footer(new before_footer_html_generation($PAGE->get_renderer('core')));
        $this->assertSame([], $SESSION->qtype_unichem_copies);
        $this->assertStringContainsString("forget([$usageid])", $PAGE->requires->get_end_code());
    }
    /**
     * Submit an attempt.
     *
     * @param quiz_attempt $attempt Attempt.
     */
    private static function submit(quiz_attempt $attempt): void {
        // Moodle 4.5 submits and grades in one step.
        method_exists($attempt, 'process_submit') ? $attempt->process_submit(time(), false)
            : $attempt->process_finish(time(), false);
    }

    public function test_copies_stay_if_the_submission_fails(): void {
        global $DB, $SESSION;
        $this->preventResetByRollback();
        $attempt = $this->start_quiz();
        $usageid = (int)$attempt->get_uniqueid();
        browser_copies::remember(question_engine::load_questions_usage_by_activity($usageid)->get_question_attempt(1));
        $transaction = $DB->start_delegated_transaction();
        self::submit($attempt);
        try {
            $transaction->rollback(new \moodle_exception('error'));
        } catch (\moodle_exception $e) {
            $this->assertSame('error', $e->errorcode);
        }
        $this->assertSame(quiz_attempt::IN_PROGRESS, quiz_attempt::create($attempt->get_attemptid())->get_state());
        $this->assertSame([$usageid => false], $SESSION->qtype_unichem_copies);

        self::submit(quiz_attempt::create($attempt->get_attemptid()));
        $this->assertSame([$usageid => true], $SESSION->qtype_unichem_copies);
    }
}
