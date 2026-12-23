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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use qtype_unichem\local\molecule\drawing;

#[CoversClass(delta::class)]
/**
 * Tests for changes of an answer.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\recording\delta
 */
final class delta_test extends \basic_testcase {
    public function test_apply(): void {
        $response = ['answer' => '{"atoms":[]}', 'c_ph' => '7'];
        $change = delta::read(action::CHANGE, '{"field":"answer","at":10,"cut":0,"put":"1,2","size":15}');
        $this->assertSame('answer', $change->get_field());
        $this->assertSame('{"atoms":[1,2]}', $change->apply($response)['answer']);
        $this->assertSame('7', $change->apply($response)['c_ph']);
        $this->assertEquals($change, delta::read(action::CHANGE, $change->to_json()));

        $whole = delta::read(action::CHANGE, '{"field":"c_ph","value":"2,68 \u2212"}');
        $this->assertSame("2,68 \u{2212}", $whole->apply($response)['c_ph']);
        $this->assertSame(['c_ph' => '3'], delta::read(action::OPEN, '{"c_ph":"3"}')->apply($response));
        $leave = delta::read(action::LEAVE, '{}');
        $this->assertSame($response, $leave->apply($response));
        $this->assertNull($leave->get_field());
        $this->assertSame('{}', $leave->to_json());
    }

    public function test_changes_that_do_not_fit(): void {
        $change = delta::read(action::CHANGE, '{"field":"answer","at":4,"cut":2,"put":"x","size":5}');
        $this->assertNull($change->apply([]));
        $this->assertNull($change->apply(['answer' => 'abcdefgh']));
        $this->assertSame('abcdx', $change->apply(['answer' => 'abcdef'])['answer']);
        // No answer is longer than a drawing can be.
        $longest = ['answer' => str_repeat('1', drawing::MAX_SIZE - 1)];
        $data = ['field' => 'answer', 'at' => 0, 'cut' => 0, 'put' => '1', 'size' => drawing::MAX_SIZE];
        $this->assertNotNull(delta::read(action::CHANGE, json_encode($data))->apply($longest));
        $data = ['put' => '11', 'size' => drawing::MAX_SIZE + 1] + $data;
        $this->assertNull(delta::read(action::CHANGE, json_encode($data))->apply($longest));
    }

    /**
     * Data that is not a change.
     *
     * @return array[]
     */
    public static function invalid_provider(): array {
        return [
            'not JSON' => [action::CHANGE, 'x'],
            'no field' => [action::CHANGE, '{"value":"1"}'],
            'bad field' => [action::CHANGE, '{"field":"_params","value":"1"}'],
            'other type' => [action::CHANGE, '{"field":"a","value":1}'],
            'unknown key' => [action::CHANGE, '{"field":"a","value":"1","x":1}'],
            'negative place' => [action::CHANGE, '{"field":"a","at":-1,"cut":0,"put":"","size":0}'],
            'part missing' => [action::CHANGE, '{"field":"a","at":1,"cut":0,"put":""}'],
            'list as answer' => [action::OPEN, '["1"]'],
            'nested answer' => [action::OPEN, '{"a":{"b":"1"}}'],
            'leave with data' => [action::LEAVE, '{"a":"1"}'],
            'too large' => [action::CHANGE, '{"field":"a","value":"' . str_repeat('1', delta::MAX_SIZE) . '"}'],
        ];
    }

    /**
     * Data that is not a change is refused.
     *
     * @dataProvider invalid_provider
     * @param action $action What happened.
     * @param string $json Data.
     */
    #[DataProvider('invalid_provider')]
    public function test_invalid(action $action, string $json): void {
        $this->assertNull(delta::read($action, $json));
    }
}
