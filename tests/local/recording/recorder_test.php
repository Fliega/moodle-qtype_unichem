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

use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\external\record_steps;
use qtype_unichem\task\clean_up_steps;
use qtype_unichem\tests\quiz_attempts;

#[CoversClass(recorder::class)]
#[CoversClass(attempt_info::class)]
#[CoversClass(record_steps::class)]
#[CoversClass(clean_up_steps::class)]
/**
 * Tests for storing steps.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\recording\recorder
 * @covers     \qtype_unichem\local\recording\attempt_info
 * @covers     \qtype_unichem\external\record_steps
 * @covers     \qtype_unichem\task\clean_up_steps
 */
final class recorder_test extends \advanced_testcase {
    use quiz_attempts;

    /** @var \stdClass Student. */
    private \stdClass $student;

    /** @var int Id of the question attempt. */
    private int $id;

    /** @var \stdClass Record of the quiz attempt. */
    private \stdClass $attempt;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('recording', 1, 'qtype_unichem');
        $this->create_quiz();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->attempt = $this->start_quiz_attempt((int)$this->student->id);
        $this->id = $this->attempt->questionattemptid;
    }

    /**
     * Send steps as the browser does.
     *
     * @param array[] $steps Steps.
     * @return int[] Ids of question attempts that take no more steps.
     */
    private function send(array $steps): array {
        return external_api::clean_returnvalue(record_steps::execute_returns(), record_steps::execute($steps))['stopped'];
    }

    public function test_steps_are_stored_once(): void {
        global $DB;
        $steps = [
            self::make_step($this->id, 0, 'open', [], 60000),
            self::make_step($this->id, 1, 'change', ['field' => 'answer', 'value' => 'x'], 30000),
        ];
        $this->assertSame([], $this->send($steps));
        $this->assertSame([], $this->send([...$steps, self::make_step($this->id, 2, 'leave')]));
        $records = array_values($DB->get_records(recorder::TABLE, null, 'seq'));
        $this->assertCount(3, $records);
        $this->assertEquals($this->student->id, $records[0]->userid);
        $this->assertEquals(\context_module::instance($this->quiz->cmid)->id, $records[0]->contextid);
        $this->assertEqualsWithDelta(time() - 30, $records[1]->eventtime / 1000, 5);
        $this->assertSame(['answer' => 'x'], history::load($this->id)->get_last_response());
    }

    public function test_invalid_steps_are_left_out(): void {
        global $DB;
        $this->assertSame([], $this->send([
            self::make_step($this->id, 0, 'dance'),
            self::make_step($this->id, 1, 'change', ['field' => 'answer']),
            self::make_step($this->id, -1, 'open'),
            self::make_step($this->id, 2, 'open', [], 0, 'short'),
            // A clock that runs ahead does not lead to steps in the future.
            self::make_step($this->id, 3, 'open', [], -100000),
        ]));
        $this->assertEqualsWithDelta(time(), $DB->get_field(recorder::TABLE, 'eventtime', []) / 1000, 5);
    }

    public function test_too_many_steps_at_a_time(): void {
        $this->expectException(\invalid_parameter_exception::class);
        $this->send(array_fill(0, recorder::MAX_BATCH + 1, self::make_step($this->id, 0, 'open')));
    }

    public function test_only_the_owner_can_send(): void {
        global $DB;
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $this->assertSame([$this->id, 999999], $this->send([
            self::make_step($this->id, 0, 'open'), self::make_step(999999, 0, 'open'),
        ]));
        $this->assertSame(0, $DB->count_records(recorder::TABLE));
    }

    public function test_attempts_prepared_by_the_quiz_belong_to_the_student(): void {
        global $DB;
        $DB->set_field('question_attempt_steps', 'userid', get_admin()->id, ['questionattemptid' => $this->id]);
        $this->assertSame((int)$this->student->id, attempt_info::find($this->id)->userid);
    }

    public function test_nothing_is_stored_when_recording_is_off(): void {
        global $DB;
        set_config('recording', 0, 'qtype_unichem');
        $this->assertSame([$this->id], $this->send([self::make_step($this->id, 0, 'open')]));
        $this->assertSame(0, $DB->count_records(recorder::TABLE));
    }

    public function test_after_the_end_only_earlier_steps_are_taken(): void {
        global $DB;
        $this->finish_quiz_attempt($this->attempt, 'CCCC');
        $DB->execute('UPDATE {question_attempt_steps} SET timecreated = timecreated - 600');
        $this->assertNotNull(attempt_info::find($this->id)->timefinished);
        $this->send([self::make_step($this->id, 0, 'open', [], 700000), self::make_step($this->id, 1, 'leave', [], 1000)]);
        $this->assertSame(['open'], $DB->get_fieldset_select(recorder::TABLE, 'actiontype', '1 = 1'));
    }

    public function test_limit_of_an_attempt(): void {
        global $DB;
        $long = str_repeat('1', delta::MAX_SIZE - 100);
        $answer = ['field' => 'answer', 'value' => $long];
        for ($seq = 0; $seq < 20; $seq++) {
            $this->assertSame([], $this->send([self::make_step($this->id, $seq, 'change', $answer)]));
        }
        $this->assertSame([$this->id], $this->send([self::make_step($this->id, 20, 'change', $answer)]));
        $this->assertSame(20, $DB->count_records(recorder::TABLE));
    }

    public function test_only_one_request_of_a_user_stores_at_a_time(): void {
        global $CFG, $DB;
        // This factory notices when the same request asks for a lock twice, on every database.
        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        $factory = \core\lock\lock_config::get_lock_factory('qtype_unichem_recorder');
        $lock = $factory->get_lock('user' . $this->student->id, 0);
        $this->assertNotFalse($lock);
        $steps = [self::make_step($this->id, 0, 'open')];
        try {
            recorder::save($steps, (int)$this->student->id, 0);
            $this->fail('Another request is storing steps.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locktimeout', $e->errorcode);
        } finally {
            $lock->release();
        }
        $this->assertSame(0, $DB->count_records(recorder::TABLE));
        $this->assertSame([], $this->send($steps));
        // The lock was given back.
        $this->assertSame([], $this->send([self::make_step($this->id, 1, 'leave')]));
        $this->assertSame(2, $DB->count_records(recorder::TABLE));
    }

    public function test_clean_up(): void {
        global $DB;
        $this->send([self::make_step($this->id, 0, 'open'), self::make_step($this->id, 1, 'leave')]);
        $DB->set_field(recorder::TABLE, 'timereceived', time() - 10 * DAYSECS, ['seq' => 0]);
        $task = new clean_up_steps();
        $this->assertNotEmpty($task->get_name());
        set_config('recordingretention', 0, 'qtype_unichem');
        $task->execute();
        $this->assertSame(2, $DB->count_records(recorder::TABLE));
        set_config('recordingretention', 5 * DAYSECS, 'qtype_unichem');
        $task->execute();
        $this->assertSame(['leave'], $DB->get_fieldset_select(recorder::TABLE, 'actiontype', '1 = 1'));

        $this->setAdminUser();
        quiz_delete_attempt($this->attempt->id, $this->quiz);
        $task->execute();
        $this->assertSame(0, $DB->count_records(recorder::TABLE));
    }
}
