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

#[CoversClass(lewis_part::class)]
#[CoversClass(lewis_numbers::class)]
#[CoversClass(lewis_validator::class)]
#[CoversClass(part_base::class)]
/**
 * Tests for grading Lewis structures.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\lewis_part
 * @covers     \qtype_unichem\local\mode\lewis_numbers
 * @covers     \qtype_unichem\local\mode\lewis_validator
 * @covers     \qtype_unichem\local\mode\part_base
 */
final class lewis_part_test extends \basic_testcase {
    /** @var array Nitrate: O1, N2, O3, O4. */
    private const NITRATE = [
        'name' => 'NO3^-', 'structures' => ['[O-][N+](=O)[O-]'], 'ask' => ['electrons' => 1, 'structure' => 2, 'charges' => 1],
    ];

    /** @var array Its right answer. */
    private const RIGHT = [
        'lw_e' => '24', 'lw_b1' => '1', 'lw_b2' => '2', 'lw_b3' => '1', 'lw_n1' => '6', 'lw_n2' => '0', 'lw_n3' => '4',
        'lw_n4' => '6', 'lw_f1' => '-1', 'lw_f2' => '+1', 'lw_f3' => '0', 'lw_f4' => '-1',
    ];

    /**
     * Result codes and fractions of an answer.
     *
     * @param array $data Entry in the definition.
     * @param array $response Answer.
     * @param bool $cascade Whether errors are carried forward.
     * @return array Codes by the id of the item, with the fraction if it is neither 0 nor 1.
     */
    private function grade(array $data, array $response, bool $cascade = true): array {
        $this->assertSame([], lewis_part::validate($data));
        $items = (new lewis_part($data, new settings(cascadegrading: $cascade)))->grade($response);
        return array_values(array_map(
            static fn(item_result $item): string => $item->code . (in_array($item->fraction, [0.0, 1.0]) ? '' : $item->fraction),
            $items
        ));
    }

    public function test_nitrate(): void {
        $part = new lewis_part(self::NITRATE, new settings());
        $this->assertSame(self::RIGHT, array_map('strval', $part->get_correct_response()));
        $this->assertSame(['correct', 'correct', 'correct'], $this->grade(self::NITRATE, self::RIGHT));
        // The double bond can be at any oxygen atom.
        $other = ['lw_b1' => '2', 'lw_b2' => '1', 'lw_n1' => '4', 'lw_n3' => '6', 'lw_f1' => '', 'lw_f2' => '1+', 'lw_f3' => '-'];
        $this->assertSame(['correct', 'correct', 'correct'], $this->grade(self::NITRATE, $other + self::RIGHT));
        $this->assertSame(['blank', 'blank', 'blank'], $this->grade(self::NITRATE, []));
        $partial = ['lw_e' => '23', 'lw_f4' => '0'] + self::RIGHT;
        $this->assertSame(['incorrect', 'correct', 'partial0.75'], $this->grade(self::NITRATE, $partial));
        $this->assertSame(
            ['unreadable', 'unreadable', 'nostructure'],
            $this->grade(self::NITRATE, ['lw_e' => 'x', 'lw_b1' => '4'] + self::RIGHT)
        );
    }

    public function test_wrong_structures_carry_forward(): void {
        // Two double bonds: ten electrons at nitrogen, which has no charge then.
        $wrong = ['lw_b1' => '2', 'lw_n1' => '4', 'lw_f1' => '0', 'lw_f2' => '0'] + self::RIGHT;
        $this->assertSame(['correct', 'shells', 'correct'], $this->grade(self::NITRATE, $wrong));
        $this->assertSame(['correct', 'shells', 'nostructure'], $this->grade(self::NITRATE, $wrong, false));
        $this->assertSame(['correct', 'electrons', 'partial0.75'], $this->grade(self::NITRATE, ['lw_n2' => '2'] + self::RIGHT));
    }

    public function test_resonance_structures(): void {
        $cyanate = ['structures' => ['[O-]C#N']];
        $other = ['lw_b1' => '2', 'lw_b2' => '2', 'lw_n1' => '4', 'lw_n2' => '0', 'lw_n3' => '4'];
        $this->assertSame(['possible0.5'], $this->grade($cyanate, $other));
        $cyanate['structures'][] = 'O=C=[N-]';
        $this->assertSame(['correct'], $this->grade($cyanate, $other));
        // Boron trifluoride with a double bond has full shells, but bad charges.
        $boron = ['structures' => ['FB(F)F']];
        $double = ['lw_b1' => '2', 'lw_b2' => '1', 'lw_b3' => '1', 'lw_n1' => '4', 'lw_n2' => '0', 'lw_n3' => '6', 'lw_n4' => '6'];
        $this->assertSame(['possible0.5'], $this->grade($boron, $double));
        // Benzene: both ways to place the double bonds.
        $benzene = ['structures' => ['c1ccccc1']];
        $key = (new lewis_part($benzene, new settings()))->get_correct_response();
        $swapped = array_map(static fn(string $value): string => strtr($value, '12', '21'), $key);
        $this->assertNotSame($key, $swapped);
        $this->assertSame(['correct'], $this->grade($benzene, $swapped));
    }

    public function test_charges_of_a_given_structure(): void {
        $data = ['ask' => ['charges' => 1]] + self::NITRATE;
        $part = new lewis_part($data, new settings());
        $task = $part->export_task();
        $this->assertSame(['given' => '2'], $task['bonds'][1]['order']);
        $this->assertSame(['given' => '6'], $task['atoms'][0]['electrons']);
        $this->assertNull($task['electrons']);
        $this->assertSame(['lw_f1', 'lw_f2', 'lw_f3', 'lw_f4'], array_keys($part->get_correct_response()));
        $this->assertSame(['correct'], $this->grade($data, self::RIGHT));
        $this->assertSame(['unreadable'], $this->grade($data, ['lw_f1' => 'x'] + self::RIGHT));
        $this->assertSame(['incorrect'], $this->grade($data, ['lw_f1' => '2', 'lw_f2' => '2', 'lw_f3' => '2', 'lw_f4' => '2']));
    }

    public function test_task_for_the_browser_holds_no_key(): void {
        $task = (new lewis_part(['feedback' => 'secret'] + self::NITRATE, new settings()))->export_task();
        $this->assertSame(['name', 'bonds', 'atoms', 'electrons'], array_keys($task));
        $this->assertSame(['name' => 'O1–N2', 'order' => ['field' => 'lw_b1', 'id' => '_structure']], $task['bonds'][0]);
        $this->assertStringNotContainsString('given', json_encode($task));
        $this->assertDoesNotMatchRegularExpression('~secret|24|\[O-\]~', json_encode($task));
        $only = (new lewis_part(['ask' => ['electrons' => 1]] + self::NITRATE, new settings()))->export_task();
        $this->assertSame([[], []], [$only['bonds'], $only['atoms']]);
    }

    public function test_complete_answers_and_summary(): void {
        $part = new lewis_part(self::NITRATE, new settings());
        $this->assertSame('', $part->get_validation_error(self::RIGHT));
        $this->assertSame('Please fill in all fields.', $part->get_validation_error(['lw_f3' => ''] + self::RIGHT));
        foreach (['lw_e' => 'x', 'lw_b1' => '0', 'lw_n1' => '-2', 'lw_f1' => 'minus'] as $field => $value) {
            $error = $part->get_validation_error([$field => $value] + self::RIGHT);
            $this->assertStringContainsString('bond orders from 1 to 3', $error);
        }
        $items = $part->grade(['lw_b1' => '1', 'lw_n1' => '6', 'lw_f2' => '+1']);
        $this->assertSame('Bond order O1–N2: 1; Nonbonding electrons O1: 6', $items['_structure']->answer);
        $this->assertSame('N2: +1', $items['_charges']->answer);
    }

    public function test_validation(): void {
        $wrong = [
            null, [], ['structures' => []], ['structures' => 'O'], ['structures' => [5]], ['structures' => ['C1']],
            ['structures' => ['[Na+].[Cl-]']], ['structures' => ['[Fe]']], ['structures' => ['O=C=O', 'C=O']],
            ['structures' => ['[O-]C#N', '[O]C#N']], ['structures' => [str_repeat('C', 31)]],
            ['structures' => ['O'], 'ask' => []], ['structures' => ['O'], 'ask' => ['octets' => 1]],
            ['structures' => ['O'], 'ask' => ['charges' => -1]], ['structures' => ['O'], 'name' => 5],
            ['structures' => ['O'], 'smiles' => 'O'],
        ];
        foreach ($wrong as $data) {
            $this->assertCount(1, lewis_part::validate($data), json_encode($data));
        }
    }
}
