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

namespace qtype_unichem\local\mode;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(equation_part::class)]
#[CoversClass(part_base::class)]
#[CoversClass(verdict::class)]
/**
 * Tests for grading balanced equations.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\equation_part
 * @covers     \qtype_unichem\local\mode\part_base
 * @covers     \qtype_unichem\local\mode\verdict
 */
final class equation_part_test extends \basic_testcase {
    /** @var array Permanganate and iron(II) in acid. */
    private const REDOX = ['reaction' => 'MnO4^- + Fe^2+ -> Mn^2+ + Fe^3+', 'medium' => 'acidic', 'weight' => 77];

    /** @var array Its right answer. */
    private const RIGHT = [
        'eq_l1' => '1', 'eq_l2' => '5', 'eq_lproton' => '8', 'eq_lwater' => '', 'eq_r1' => '1', 'eq_r2' => '5', 'eq_rproton' => '',
        'eq_rwater' => '4',
    ];

    /**
     * Result of an answer.
     *
     * @param array $data Entry in the definition.
     * @param array $response Answer.
     * @return item_result
     */
    private function grade(array $data, array $response): item_result {
        $this->assertSame([], equation_part::validate($data));
        return (new equation_part($data, new settings()))->grade($response)['_equation'];
    }

    public function test_redox(): void {
        $part = new equation_part(self::REDOX, new settings());
        $this->assertSame(self::RIGHT, $part->get_correct_response());
        $this->assertSame('MnO4^- + 5 Fe^2+ + 8 H^+ -> Mn^2+ + 5 Fe^3+ + 4 H2O', $part->export_key()[0]['answer']);
        $double = ['eq_l1' => '2', 'eq_l2' => '10', 'eq_lproton' => '16', 'eq_r1' => '2', 'eq_r2' => '10', 'eq_rwater' => '8'];
        $half = ['eq_l1' => '1/2', 'eq_l2' => '2.5', 'eq_lproton' => '4', 'eq_r1' => '0,5', 'eq_r2' => '5/2', 'eq_rwater' => '2'];
        $cases = [
            [self::RIGHT, verdict::CORRECT],
            [['eq_l1' => '', 'eq_r1' => ''] + self::RIGHT, verdict::CORRECT],
            [$double, verdict::MULTIPLE],
            [$half, verdict::MULTIPLE],
            [['eq_lproton' => '9', 'eq_rproton' => '1'] + self::RIGHT, verdict::MULTIPLE],
            [['eq_l2' => '1', 'eq_r2' => '1'] + self::RIGHT, verdict::UNBALANCED],
            [['eq_l2' => 'five'] + self::RIGHT, verdict::UNREADABLE],
            [['eq_lproton' => '-8'] + self::RIGHT, verdict::UNREADABLE],
            [array_fill_keys(array_keys(self::RIGHT), '0'), verdict::UNBALANCED],
            [array_fill_keys(array_keys(self::RIGHT), ' '), verdict::BLANK],
        ];
        foreach ($cases as $i => [$response, $verdict]) {
            $item = $this->grade(self::REDOX, $response);
            $this->assertSame($verdict->value, $item->code, "Case $i");
            $this->assertSame($verdict->fraction(), $item->fraction, "Case $i");
            $this->assertSame($verdict !== verdict::BLANK, $item->answered, "Case $i");
        }
        $this->assertSame(1.0, $this->grade(['reduced' => false] + self::REDOX, $half)->fraction);
    }

    public function test_message_names_what_is_not_balanced(): void {
        $item = $this->grade(self::REDOX, ['eq_l2' => '1', 'eq_r2' => '1'] + self::RIGHT);
        $this->assertSame('Not balanced: charge', $item->message);
        $item = $this->grade(self::REDOX, ['eq_rwater' => '3'] + self::RIGHT);
        $this->assertSame('Not balanced: O, H', $item->message);
        $this->assertSame('1 MnO4^- + 5 Fe^2+ + 8 H^+ -> 1 Mn^2+ + 5 Fe^3+ + 3 H2O', $item->answer);
    }

    public function test_complete_answers(): void {
        $part = new equation_part(self::REDOX, new settings());
        $this->assertSame('', $part->get_validation_error(self::RIGHT));
        $this->assertStringContainsString('all coefficients', $part->get_validation_error(['eq_l1' => ''] + self::RIGHT));
        $this->assertStringContainsString('whole numbers', $part->get_validation_error(['eq_l1' => 'x'] + self::RIGHT));
    }

    public function test_task_for_the_browser_holds_no_key(): void {
        $task = (new equation_part(['feedback' => 'secret'] + self::REDOX, new settings()))->export_task();
        $this->assertSame(['id', 'terms', 'arrow', 'optional', 'smallest'], array_keys($task));
        $this->assertSame(['field', 'species', 'isleft'], array_keys($task['terms'][0]));
        // Protons and water are offered on both sides.
        $this->assertCount(8, $task['terms']);
        $this->assertDoesNotMatchRegularExpression('~secret|77|"[58]"~', json_encode($task));
    }

    public function test_validation(): void {
        $wrong = [
            null, 'H2 -> H2', ['reaktion' => 'x'], [], ['reaction' => 5], ['reaction' => 'H2 -> O2'], ['medium' => 'neutral'],
            ['medium' => []], ['reduced' => 1], ['weight' => -1], ['weight' => '1'], ['feedback' => []],
        ];
        foreach ($wrong as $data) {
            $data = is_array($data) && $data && !isset($data['reaction']) ? $data + self::REDOX : $data;
            $this->assertCount(1, equation_part::validate($data), json_encode($data));
        }
    }
}
