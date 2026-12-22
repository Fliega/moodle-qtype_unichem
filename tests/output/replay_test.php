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

namespace qtype_unichem\output;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\event\replay_viewed;
use qtype_unichem\local\recording\attempt_info;
use qtype_unichem\local\recording\recorder;
use qtype_unichem\tests\quiz_attempts;

#[CoversClass(replay::class)]
#[CoversClass(attempt_info::class)]
#[CoversClass(replay_viewed::class)]
/**
 * Tests for the replay of recorded steps.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\output\replay
 * @covers     \qtype_unichem\local\recording\attempt_info
 * @covers     \qtype_unichem\event\replay_viewed
 */
final class replay_test extends \advanced_testcase {
    use quiz_attempts;

    /** @var int Id of the question attempt. */
    private int $id;

    /** @var int Id of the student. */
    private int $studentid;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/question/type/unichem/lib.php');
        $this->resetAfterTest();
        set_config('recording', 1, 'qtype_unichem');
        $this->create_quiz();
        $this->studentid = (int)$this->getDataGenerator()->create_and_enrol($this->course, 'student')->id;
        $attempt = $this->start_quiz_attempt($this->studentid);
        $this->id = $attempt->questionattemptid;
        recorder::save([
            self::make_step($this->id, 0, 'open', [], 200000),
            self::make_step($this->id, 1, 'change', ['field' => 'answer', 'value' => self::draw('CO')], 5000),
            self::make_step($this->id, 2, 'change', ['field' => 'answer', 'value' => self::draw('CCCC')], 4000),
        ], $this->studentid);
        $this->finish_quiz_attempt($attempt, 'CCCC');
    }

    /**
     * Data of the page.
     *
     * @param int $step Number of the step.
     * @return array
     */
    private function export(int $step): array {
        global $PAGE;
        $PAGE->set_url('/');
        return (new replay(attempt_info::find($this->id)))->export_for_template($PAGE->get_renderer('qtype_unichem'), $step);
    }

    public function test_export(): void {
        $this->setAdminUser();
        $data = $this->export(2);
        $this->assertSame([2, 3], [$data['current'], $data['total']]);
        $this->assertTrue($data['isfinished']);
        $this->assertTrue($data['issame']);
        $this->assertStringContainsString('CH4O', $data['state']);
        $this->assertStringContainsString('Draw the alcohol.', $data['questiontext']);
        $this->assertSame([false, true, false], array_column($data['steps'], 'iscurrent'));
        $this->assertNotSame('', $data['steps'][0]['late']);
        $this->assertSame('', $data['steps'][1]['late']);
        $this->assertStringStartsWith('(R)-butan-2-ol: Added: C1', $data['text']);
        $this->assertSame(3, $this->export(99)['current']);
        $this->assertSame(1, $this->export(-1)['current']);
        $this->assertStringContainsString('C4H10', $this->export(3)['state']);
    }

    public function test_other_answer_and_no_steps(): void {
        global $DB;
        $this->setAdminUser();
        $DB->delete_records(recorder::TABLE, ['seq' => 2]);
        $this->assertFalse($this->export(1)['issame']);
        $DB->delete_records(recorder::TABLE);
        $data = $this->export(1);
        $this->assertFalse($data['hassteps']);
        $this->assertSame(0, $data['current']);
    }

    public function test_who_can_replay(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $attempt = attempt_info::find($this->id);
        $this->setUser($this->studentid);
        $this->assertFalse($attempt->can_replay());
        $this->setUser($generator->create_and_enrol($this->course, 'teacher'));
        $this->assertFalse($attempt->can_replay());
        $teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertTrue($attempt->can_replay());

        // With separate groups, only the students in the own groups.
        $context = \context_module::instance($this->quiz->cmid);
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['id' => $this->quiz->cmid]);
        rebuild_course_cache((int)$this->course->id);
        role_change_permission(
            (int)$this->get_role_id('editingteacher'),
            $context,
            'moodle/site:accessallgroups',
            CAP_PROHIBIT
        );
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $teacher->id]);
        $this->assertFalse($attempt->can_replay());
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $this->studentid]);
        $this->assertTrue($attempt->can_replay());
    }

    /**
     * Id of a role.
     *
     * @param string $name Short name.
     * @return int
     */
    private function get_role_id(string $name): int {
        global $DB;
        return (int)$DB->get_field('role', 'id', ['shortname' => $name], MUST_EXIST);
    }

    public function test_fragment(): void {
        $context = \context_module::instance($this->quiz->cmid);
        $this->setAdminUser();
        $args = ['context' => $context, 'attempt' => (string)$this->id, 'step' => '2'];
        $this->assertStringContainsString('CH4O', qtype_unichem_output_fragment_replay($args));
        try {
            qtype_unichem_output_fragment_replay(['context' => \context_system::instance()] + $args);
            $this->fail('The context has to be that of the attempt.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString('Replay', $e->debuginfo . $e->getMessage() . $e->a);
        }
        $this->setUser($this->studentid);
        $this->expectException(\required_capability_exception::class);
        qtype_unichem_output_fragment_replay($args);
    }

    public function test_event(): void {
        $context = \context_module::instance($this->quiz->cmid);
        $sink = $this->redirectEvents();
        replay_viewed::create(['context' => $context, 'objectid' => $this->id, 'relateduserid' => $this->studentid])->trigger();
        [$event] = $sink->get_events();
        $this->assertStringContainsString((string)$this->id, $event->get_description());
        $this->assertStringContainsString('replay.php', $event->get_url()->out());
        $this->assertNotEmpty(replay_viewed::get_name());
        $this->expectException(\coding_exception::class);
        replay_viewed::create(['context' => $context, 'objectid' => $this->id]);
    }
}
