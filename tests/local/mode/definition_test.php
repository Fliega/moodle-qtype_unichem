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

#[CoversClass(definition::class)]
#[CoversClass(stoichiometry_mode::class)]
#[CoversClass(cells_part::class)]
#[CoversClass(cell::class)]
/**
 * Tests for reading and checking definitions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\definition
 * @covers     \qtype_unichem\local\mode\stoichiometry_mode
 * @covers     \qtype_unichem\local\mode\cells_part
 * @covers     \qtype_unichem\local\mode\cell
 */
final class definition_test extends \basic_testcase {
    /**
     * Problems of a definition with one cell.
     *
     * @param array $cell Changes to a valid cell; null removes a property.
     * @return string[]
     */
    private function check_cell(array $cell): array {
        $cell = array_filter(
            array_merge(['cell_id' => 'x', 'label' => 'x', 'expected' => '1.50', 'unit' => 'M'], $cell),
            static fn(mixed $value): bool => $value !== null
        );
        return definition::from_json(json_encode(['mode' => 'stoichiometry', 'ice_table_cells' => [$cell]]))->errors;
    }

    public function test_starter_is_valid_and_survives_a_round_trip(): void {
        $starter = definition::starter();
        $this->assertSame([], $starter->errors);
        $this->assertSame('stoichiometry', $starter->get_mode());
        $this->assertSame($starter->to_json(), definition::from_json($starter->to_json())->to_json());
    }

    public function test_starter_key_solves_the_equilibrium(): void {
        // Exact solution of x * x / (0.250 - x) = Ka.
        $ka = 1.8e-5;
        $x = (-$ka + sqrt($ka * $ka + 4 * $ka * 0.250)) / 2;
        $answers = definition::starter()->make_mode(new settings())->get_correct_response();
        $this->assertSame(sprintf('%.5f', $x), $answers['c_E_h3o']);
        $this->assertSame(sprintf('%.5f', -$x), $answers['c_C_acid']);
        $this->assertSame(sprintf('%.3f', 0.250 - $x), $answers['c_E_acid']);
        $this->assertSame(sprintf('%.2f', -log10($x)), $answers['c_final_ph']);
    }

    public function test_unusable_definitions(): void {
        $unusable = ['', '[]', '3', 'null', '{"mode": "magic"}', '{"mode": ["stoichiometry"]}', '{"mode": "stoichiometry"}'];
        foreach ($unusable as $json) {
            $this->assertCount(1, definition::from_json($json)->errors, $json);
        }
        $this->assertCount(1, definition::from_json(str_repeat(' ', definition::MAX_SIZE + 1))->errors);
        $this->assertCount(1, definition::from_json('{"mode": "stoichiometry", "ice_table_cells": [5]}')->errors);
        $this->assertCount(
            2,
            definition::from_json('{"mode": "stoichiometry", "reaction_display": 5, "ice_table_cells": "x"}')->errors
        );
    }

    public function test_cells(): void {
        $this->assertSame([], $this->check_cell([]));
        $this->assertSame([], $this->check_cell(['expected' => 1.5, 'weight' => 0.25, 'tolerance' => 0.1]));
        $this->assertSame([], $this->check_cell(['expected' => '2.68', 'unit' => 'pH', 'sigfigs' => 2]));
        $wrong = [
            ['cell_id' => '1a'], ['cell_id' => str_repeat('a', 29)], ['cell_id' => "a\n"], ['wieght' => 1], ['label' => null],
            ['label' => 5], ['row' => 'Initial'], ['expected' => null], ['given' => '5'], ['expected' => '1.5 M'],
            ['expected' => 'x'], ['expected' => [1]], ['unit' => 'foo'], ['unit_shown' => 'yes'], ['weight' => -1],
            ['weight' => '1'], ['tolerance' => -1], ['sigfigs' => 2], ['sigfigs' => 0], ['sigfigs' => 3, 'expected' => 1.5],
            ['expected' => '2.67', 'unit' => 'pH', 'sigfigs' => 3], ['weight' => 0], ['expected' => null, 'given' => '5'],
        ];
        foreach ($wrong as $cell) {
            $this->assertCount(1, $this->check_cell($cell), json_encode($cell));
        }
    }

    public function test_cells_must_not_collide(): void {
        $cell = ['expected' => '1', 'row' => 'Initial', 'column' => 'HF'];
        $make = static fn(array $first, array $second): string =>
            json_encode(['mode' => 'stoichiometry', 'ice_table_cells' => [$first + $cell, $second + $cell]]);
        $this->assertCount(1, definition::from_json($make(['cell_id' => 'a'], ['cell_id' => 'b']))->errors);
        $this->assertCount(1, definition::from_json($make(['cell_id' => 'a'], ['cell_id' => 'A', 'row' => 'Change']))->errors);
        $this->assertSame([], definition::from_json($make(['cell_id' => 'a'], ['cell_id' => 'b', 'row' => 'Change']))->errors);
    }

    public function test_parts_can_be_combined(): void {
        $data = [
            'mode' => 'stoichiometry',
            'equation' => ['reaction' => 'H2 + O2 -> H2O'],
            'lewis' => ['structures' => ['O']],
            'ice_table_cells' => [['cell_id' => 'x', 'label' => 'x', 'given' => '5']],
        ];
        $definition = definition::from_json(json_encode($data));
        $this->assertSame([], $definition->errors);
        $mode = $definition->make_mode(new settings());
        $this->assertSame(['eq_l1', 'eq_l2', 'eq_r1', 'lw_n1'], array_keys($mode->get_expected_data()));
        $this->assertSame(1.0, $mode->grade($mode->get_correct_response())->fraction());
        $this->assertSame(array_keys($mode->grade([])->items), array_keys($mode->get_outcomes()));
        $this->assertNull($mode->summarise([]));
        $data['equation']['weight'] = 0;
        $data['lewis']['ask'] = ['structure' => 0];
        $this->assertCount(1, definition::from_json(json_encode($data))->errors);
        $data['equation'] = $data['lewis'] = null;
        $this->assertCount(2, definition::from_json(json_encode($data))->errors);
    }

    public function test_task_for_the_browser_holds_no_key(): void {
        $cell = [
            'cell_id' => 'e', 'label' => 'Energy', 'expected' => '1234.5', 'unit' => 'kJ/mol', 'sigfigs' => 5, 'weight' => 77,
            'tolerance' => 0.321, 'feedback' => 'secretfeedback',
        ];
        $data = ['mode' => 'stoichiometry', 'subtype' => 'secretsubtype', 'given_params' => ['secret' => 987]];
        $data['ice_table_cells'] = [$cell];
        $task = definition::from_json(json_encode($data))->make_mode(new settings())->export_task();
        $this->assertSame(['reaction', 'parts'], array_keys($task));
        $this->assertSame(['type', 'cells'], array_keys($task['parts'][0]));
        $known = ['label', 'row', 'column', 'field', 'id', 'unit', 'needsunit'];
        $this->assertSame($known, array_keys($task['parts'][0]['cells'][0]));
        $this->assertDoesNotMatchRegularExpression('~secret|987|1234|kJ|77|321~', json_encode($task));
    }
}
