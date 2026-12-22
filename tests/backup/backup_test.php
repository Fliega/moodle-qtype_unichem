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

namespace qtype_unichem\backup;

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/type/unichem/backup/moodle2/backup_qtype_unichem_plugin.class.php');
require_once($CFG->dirroot . '/question/type/unichem/backup/moodle2/restore_qtype_unichem_plugin.class.php');

#[CoversClass(\backup_qtype_unichem_plugin::class)]
#[CoversClass(\restore_qtype_unichem_plugin::class)]
/**
 * Tests for backup and restore of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_qtype_unichem_plugin
 * @covers     \restore_qtype_unichem_plugin
 */
final class backup_test extends \advanced_testcase {
    public function test_course_copy_keeps_settings_and_answers(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $question, $attemptid] = $this->make_course();
        $original = \question_bank::load_question($question->id);

        $newcourseid = $this->backup_and_restore((int)$course->id);

        $newquiz = $DB->get_record('quiz', ['course' => $newcourseid], '*', MUST_EXIST);
        $newquestionid = (int)$DB->get_field_sql("SELECT MAX(id) FROM {question} WHERE qtype = ?", ['unichem']);
        $this->assertNotEquals((int)$question->id, $newquestionid);
        $restored = \question_bank::load_question($newquestionid);
        foreach (array_keys(\qtype_unichem::OPTION_DEFAULTS) as $field) {
            $this->assertSame($original->$field, $restored->$field, $field);
        }

        $slot = quiz_attempt::create($attemptid)->get_slots()[0];
        $newattemptid = (int)$DB->get_field('quiz_attempts', 'id', ['quiz' => $newquiz->id], MUST_EXIST);
        $newattempt = quiz_attempt::create($newattemptid)->get_question_attempt($slot);
        $this->assertSame('2.68', $newattempt->get_last_qt_var('c_final_ph'));
    }

    public function test_backup_covers_every_column(): void {
        $this->assertSame(array_keys(\qtype_unichem::OPTION_DEFAULTS), \backup_qtype_unichem_plugin::FIELDS);
    }

    public function test_identity_hash_matches_the_database(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $question] = $this->make_course();

        $tags = $this->question_tags_from_backup((int)$course->id);
        $frombackup = \restore_questions_parser_processor::generate_question_identity_hash(
            \restore_qtype_unichem_plugin::convert_backup_to_questiondata($tags)
        );

        $record = $DB->get_record('question', ['id' => $question->id], '*', MUST_EXIST);
        $record->export_process = true;
        get_question_options($record);
        unset($record->export_process, $record->categoryobject, $record->questioncategoryid);
        $this->assertSame($frombackup, \restore_questions_parser_processor::generate_question_identity_hash($record));

        // A question with another tolerance is a different question.
        $DB->set_field('qtype_unichem_options', 'numerictolerance', 7, ['questionid' => $question->id]);
        $record = $DB->get_record('question', ['id' => $question->id], '*', MUST_EXIST);
        $record->export_process = true;
        get_question_options($record);
        unset($record->export_process, $record->categoryobject, $record->questioncategoryid);
        $this->assertNotSame($frombackup, \restore_questions_parser_processor::generate_question_identity_hash($record));
    }

    /**
     * A course with a quiz holding a chemistry question, and an attempt with one cell filled in.
     *
     * @return array Course, question record and attempt id.
     */
    private function make_course(): array {
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'preferredbehaviour' => 'deferredfeedback']);
        $context = \context_module::instance($quiz->cmid);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category(['contextid' => $context->id]);
        $question = $questiongenerator->create_question('unichem', 'ice', ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);

        $quizobj = quiz_settings::create((int)$quiz->id, (int)$student->id);
        $quizobj->get_grade_calculator()->recompute_quiz_sumgrades();
        $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
        $quba->set_preferred_behaviour('deferredfeedback');
        $attempt = quiz_create_attempt($quizobj, 1, false, time(), false, $student->id);
        quiz_start_new_attempt($quizobj, $quba, $attempt, 1, time());
        quiz_attempt_save_started($quizobj, $quba, $attempt);
        $slot = $quba->get_slots()[0];
        $quba->process_action($slot, ['c_final_ph' => '2.68']);
        \question_engine::save_questions_usage_by_activity($quba);
        return [$course, $question, (int)$attempt->id];
    }

    /**
     * Back up a course with its users and restore it into a new course.
     *
     * @param int $courseid Course id.
     * @return int Id of the new course.
     */
    private function backup_and_restore(int $courseid): int {
        global $USER;
        $folder = $this->backup($courseid, true);
        $course = get_course($courseid);
        $newcourseid = \restore_dbops::create_new_course(
            $course->fullname . ' copy',
            $course->shortname . '_copy',
            (int)$course->category
        );
        $rc = new \restore_controller(
            $folder,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            (int)$USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return (int)$newcourseid;
    }

    /**
     * The tags of the chemistry question in the questions file of a course backup, as restore reads them.
     *
     * @param int $courseid Course id.
     * @return array
     */
    private function question_tags_from_backup(int $courseid): array {
        global $CFG;
        $folder = $this->backup($courseid, false);
        $processor = new class ('none') extends \restore_questions_parser_processor {
            /** @var array Tags of the chemistry questions found. */
            public array $found = [];

            #[\Override]
            protected function dispatch_chunk($data) {
                if (($data['tags']['qtype'] ?? '') === 'unichem') {
                    $this->found[] = $data['tags'];
                }
            }
        };
        $parser = new \progressive_parser();
        $parser->set_file($CFG->tempdir . '/backup/' . $folder . '/questions.xml');
        $parser->set_processor($processor);
        $parser->process();
        $this->assertCount(1, $processor->found);
        return $processor->found[0];
    }

    /**
     * Back up a course into an unpacked backup folder.
     *
     * @param int $courseid Course id.
     * @param bool $users Whether to include users and their attempts.
     * @return string Name of the folder in the backup temp folder.
     */
    private function backup(int $courseid, bool $users): string {
        global $CFG, $USER;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $courseid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            (int)$USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value($users);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $folder = 'qtype_unichem_' . random_string(8);
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $CFG->tempdir . '/backup/' . $folder);
        $bc->destroy();
        return $folder;
    }
}
