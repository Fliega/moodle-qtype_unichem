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
use PHPUnit\Framework\Attributes\DataProvider;
use qtype_unichem\local\mode\definition;
use qtype_unichem\local\studio\library;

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
 * @copyright  2026 Fliega {@link http://fliega.com}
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
     * Settings in the backup, changed by hand or damaged, and those that are restored.
     *
     * @return array<string, array>
     */
    public static function damaged_provider(): array {
        $limits = ['numerictolerance' => '-5', 'negativepenalty' => '7', 'sigfigtolerance' => 'x', 'canvaswidth' => '99999',
            'canvasheight' => '', 'valencelinter' => 'none'];
        $task = '{"mode":"stoichiometry","ice_table_cells":[{"cell_id":"a","label":"{{x}}","expected":"2"}]}';
        $older = '{"mode":"stoichiometry","ice_table_cells":[],"property_of_an_older_version":true}';
        return [
            'cut off' => [['definition' => substr($task, 0, 50)], true, []],
            'empty' => [['definition' => ''], true, []],
            'text' => [['definition' => '"text"', 'mode' => 'unknown'], true, []],
            'rules cut off' => [['definition' => $task, 'procedural' => '{"parameters":'], true, []],
            'rules without parameters' => [['definition' => $task, 'procedural' => '5'], true, []],
            'numbers' => [$limits, false, array_keys($limits)],
            'numbers no column can hold' => [
                ['canvaswidth' => '1e30', 'sigfigtolerance' => '-1e30'], false, ['canvaswidth', 'sigfigtolerance'],
            ],
            'refused by the form of today' => [['definition' => $older], false, []],
        ];
    }

    /**
     * A question without a readable task gets the example. Everything else is kept.
     *
     * @dataProvider damaged_provider
     * @param array $changes Settings in the backup.
     * @param bool $isreplaced Whether the task is replaced.
     * @param string[] $defaults Settings that get the default.
     */
    #[DataProvider('damaged_provider')]
    public function test_damaged_settings_are_replaced(array $changes, bool $isreplaced, array $defaults): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $question] = $this->make_course();
        $record = $DB->get_record('qtype_unichem_options', ['questionid' => $question->id]);

        [$options, $logs] = $this->restore_changed((int)$course->id, $changes);

        $starter = ['mode' => 'stoichiometry', 'definition' => definition::starter()->to_json(), 'procedural' => null];
        $expected = array_intersect_key(\qtype_unichem::OPTION_DEFAULTS, array_flip($defaults))
            + ($isreplaced ? $starter : []) + $changes + (array)$record;
        foreach (array_keys(\qtype_unichem::OPTION_DEFAULTS) as $field) {
            $this->assertEquals($expected[$field], $options->$field, $field);
        }
        $this->assertCount((int)$isreplaced + (int)(bool)$defaults, $logs);
        $restored = \question_bank::load_question($options->questionid);
        if ($isreplaced) {
            $quba = \question_engine::make_questions_usage_by_activity('unit_test', \context_system::instance());
            $quba->set_preferred_behaviour('deferredfeedback');
            $slot = $quba->add_question($restored, 1);
            $quba->start_question($slot);
            $this->assertNotSame('', $quba->render_question($slot, new \question_display_options()));
        }
    }

    public function test_decimals_and_words_fit_their_columns(): void {
        $this->resetAfterTest();
        [$course] = $this->make_course();
        [$options] = $this->restore_changed((int)$course->id, [
            'canvaswidth' => '300.4', 'sigfigtolerance' => '1.0', 'enforcestereo' => 'no', 'cascadegrading' => '99999999999',
        ]);
        $this->assertEquals(
            [300, 1, 0, 1],
            [$options->canvaswidth, $options->sigfigtolerance, $options->enforcestereo, $options->cascadegrading]
        );
    }

    /**
     * Every task of the library comes back from a backup exactly as it was.
     */
    public function test_library_is_restored_unchanged(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $question] = $this->make_course();
        $category = $DB->get_field_sql('SELECT be.questioncategoryid FROM {question_versions} v
            JOIN {question_bank_entries} be ON be.id = v.questionbankentryid WHERE v.questionid = ?', [$question->id]);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $expected = [];
        foreach (library::NAMES as $name) {
            $task = library::get($name);
            $id = $generator->create_question('unichem', 'ice', ['category' => $category, 'name' => "Library $name"])->id;
            $expected["Library $name"] = [$task->get_mode(), $task->get_definition_json(), $task->get_rules_json()];
            [$mode, $json, $rules] = $expected["Library $name"];
            $DB->set_field('qtype_unichem_options', 'mode', $mode, ['questionid' => $id]);
            $DB->set_field('qtype_unichem_options', 'definition', $json, ['questionid' => $id]);
            $DB->set_field('qtype_unichem_options', 'procedural', $rules, ['questionid' => $id]);
        }
        $lastid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {question}');

        $this->backup_and_restore((int)$course->id);

        $sql = 'SELECT q.name, o.mode, o.definition, o.procedural FROM {question} q
            JOIN {qtype_unichem_options} o ON o.questionid = q.id WHERE q.id > ? AND ' . $DB->sql_like('q.name', '?');
        $records = $DB->get_records_sql($sql, [$lastid, 'Library %']);
        $this->assertCount(count(library::NAMES), $records);
        foreach ($records as $record) {
            $this->assertSame($expected[$record->name], [$record->mode, $record->definition, $record->procedural], $record->name);
        }
    }

    /**
     * Back up a course with one chemistry question, change its settings in the backup and restore it as a new course.
     *
     * @param int $courseid Course id.
     * @param array $changes Settings by name.
     * @return array Settings of the restored question, and warnings in the log of the restore.
     */
    private function restore_changed(int $courseid, array $changes): array {
        global $CFG, $DB, $USER;
        $folder = $this->backup($courseid, false);
        $file = $CFG->tempdir . '/backup/' . $folder . '/questions.xml';
        $xml = file_get_contents($file);
        foreach ($changes as $field => $value) {
            $tag = "<$field>" . htmlspecialchars($value, ENT_XML1) . "</$field>";
            $xml = preg_replace_callback("~<$field>.*?</$field>~s", static fn(): string => $tag, $xml, -1, $count);
            $this->assertSame(1, $count, $field);
        }
        file_put_contents($file, $xml);
        $lastid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {qtype_unichem_options}');
        $newcourseid = \restore_dbops::create_new_course('Changed', 'changed', (int)get_course($courseid)->category);
        $rc = new \restore_controller(
            $folder,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            (int)$USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $restoreid = $rc->get_restoreid();
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        $options = $DB->get_records_select('qtype_unichem_options', 'id > ?', [$lastid]);
        $this->assertCount(1, $options);
        $logs = $DB->get_fieldset_select(
            'backup_logs',
            'message',
            'backupid = ? AND ' . $DB->sql_like('message', '?'),
            [$restoreid, '%Chemistry question%']
        );
        return [reset($options), $logs];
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
