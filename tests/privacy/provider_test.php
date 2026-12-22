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
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\local\recording\recorder;
use qtype_unichem\tests\quiz_attempts;

#[CoversClass(provider::class)]
/**
 * Tests for the privacy provider.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\privacy\provider
 */
final class provider_test extends provider_testcase {
    use quiz_attempts;

    /**
     * Let two students work in a quiz whose steps are recorded.
     *
     * @return array Context and the ids of the students.
     */
    private function record(): array {
        $this->resetAfterTest();
        set_config('recording', 1, 'qtype_unichem');
        $this->create_quiz();
        $ids = [];
        foreach ([1, 2] as $number) {
            $ids[] = $id = (int)$this->getDataGenerator()->create_and_enrol($this->course, 'student')->id;
            $attempt = $this->start_quiz_attempt($id);
            $answer = ['field' => 'answer', 'value' => "answer {$number}"];
            recorder::save([self::make_step($attempt->questionattemptid, 0, 'change', $answer)], $id);
        }
        return [\context_module::instance($this->quiz->cmid), ...$ids];
    }

    public function test_find_and_export_steps(): void {
        global $DB;
        [$context, $first, $second] = $this->record();
        $this->assertEquals([$context->id], provider::get_contexts_for_userid($first)->get_contextids());
        $this->assertSame([], provider::get_contexts_for_userid((int)get_admin()->id)->get_contextids());
        $users = new userlist($context, 'qtype_unichem');
        provider::get_users_in_context($users);
        $this->assertEqualsCanonicalizing([$first, $second], $users->get_userids());

        provider::export_user_data(new approved_contextlist(\core_user::get_user($first), 'qtype_unichem', [$context->id]));
        $id = $DB->get_field(recorder::TABLE, 'questionattemptid', ['userid' => $first], MUST_EXIST);
        $data = writer::with_context($context)->get_data([get_string('recordedsteps', 'qtype_unichem'), (string)$id]);
        $this->assertCount(1, $data->steps);
        $this->assertStringContainsString('answer 1', $data->steps[0]->delta);
    }

    public function test_delete_steps(): void {
        global $DB;
        [$context, $first, $second] = $this->record();
        provider::delete_data_for_user(new approved_contextlist(\core_user::get_user($first), 'qtype_unichem', [$context->id]));
        $this->assertEquals([$second], $DB->get_fieldset_select(recorder::TABLE, 'userid', '1 = 1'));
        provider::delete_data_for_users(new approved_userlist($context, 'qtype_unichem', []));
        $this->assertSame(1, $DB->count_records(recorder::TABLE));
        provider::delete_data_for_users(new approved_userlist($context, 'qtype_unichem', [$second]));
        $this->assertSame(0, $DB->count_records(recorder::TABLE));

        [$context] = $this->record();
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame(2, $DB->count_records(recorder::TABLE));
        provider::delete_data_for_all_users_in_context($context);
        $this->assertSame(0, $DB->count_records(recorder::TABLE));
    }

    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('qtype_unichem'))->get_collection();
        $this->assertCount(7, $items);
        foreach ($items as $item) {
            $strings = [$item->get_summary(), ...array_values($item->get_privacy_fields() ?? [])];
            foreach ($strings as $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'qtype_unichem'), $string);
            }
        }
    }

    public function test_export_user_preferences(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        set_user_preference('qtype_unichem_numerictolerance', '5', $user);
        set_user_preference('qtype_unichem_enforcesigfigs', '1', $user);
        provider::export_user_preferences((int)$user->id);
        $preferences = writer::with_context(\context_system::instance())->get_user_preferences('qtype_unichem');
        $this->assertSame('5', $preferences->numerictolerance->value);
        $this->assertSame(get_string('yes'), $preferences->enforcesigfigs->value);
        $this->assertFalse(isset($preferences->penalty));
    }
}
