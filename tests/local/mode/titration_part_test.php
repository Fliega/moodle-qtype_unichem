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

#[CoversClass(titration_part::class)]
#[CoversClass(titration_point::class)]
#[CoversClass(titration_validator::class)]
/**
 * Tests for titration curves with points to find.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\titration_part
 * @covers     \qtype_unichem\local\mode\titration_point
 * @covers     \qtype_unichem\local\mode\titration_validator
 */
final class titration_part_test extends \basic_testcase {
    /** @var array Titration of phosphoric acid. */
    private const PHOSPHORIC = [
        'type' => 'acid_base', 'titrant' => ['concentration' => 0.1], 'max_volume_ml' => 60,
        'analyte' => ['kind' => 'acid', 'pka' => [2.15, 7.2, 12.35], 'concentration' => 0.1, 'volume_ml' => 20],
        'points' => [
            ['point_id' => 'a', 'at' => 'start'], ['point_id' => 'b', 'at' => 'equivalence', 'number' => 2, 'weight' => 2],
            ['point_id' => 'c', 'volume_ml' => 45], ['point_id' => 'd', 'at' => 'half_equivalence', 'label' => 'Buffer'],
        ],
    ];

    /**
     * Mode of a definition with a titration.
     *
     * @param array $titration Entry of the titration.
     * @return mode_base
     */
    private function make_mode(array $titration): mode_base {
        $definition = definition::from_json(json_encode(['mode' => 'spectroscopy', 'titration' => $titration]));
        $this->assertSame([], $definition->errors);
        return $definition->make_mode(new settings());
    }

    public function test_starter(): void {
        $starter = definition::titration_starter();
        $this->assertSame([], $starter->errors);
        $mode = $starter->make_mode(new settings());
        $right = $mode->get_correct_response();
        $this->assertSame(['tt_half_v' => '12.5', 'tt_half_y' => '4.76', 'tt_eq_v' => '25', 'tt_eq_y' => '8.73'], $right);
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame('', $mode->get_validation_error($right));
    }

    public function test_results(): void {
        $mode = definition::titration_starter()->make_mode(new settings());
        $expected = [
            ['25.5 mL', '8.9', 1.0, 'correct'], ['0,025 L', '8.73', 1.0, 'correct'], ['25', '7', 0.5, 'onlyvolume'],
            ['30', '8.73', 0.5, 'onlyvalue'], ['30', '7', 0.0, 'incorrect'], ['25', '', 0.5, 'onlyvolume'],
            ['', 'x', 0.0, 'incorrect'],
        ];
        foreach ($expected as [$volume, $value, $fraction, $code]) {
            $item = $mode->grade(['tt_eq_v' => $volume, 'tt_eq_y' => $value])->items['_tt_eq'];
            $this->assertSame([$fraction, $code, true], [$item->fraction, $item->code, $item->answered], "$volume $value");
            $this->assertArrayHasKey($code, $mode->get_outcomes()['_tt_eq']);
        }
        $this->assertNull($mode->summarise([]));
        $this->assertSame('Equivalence point: 25 mL, pH 9', $mode->summarise(['tt_eq_v' => '25', 'tt_eq_y' => '9']));
        $this->assertStringContainsString('all fields', $mode->get_validation_error(['tt_eq_v' => '25']));
        foreach (['x', '25 kg'] as $answer) {
            $this->assertStringContainsString('Check: Equivalence point', $mode->get_validation_error(['tt_eq_v' => $answer]));
        }
    }

    public function test_kinds_of_points(): void {
        $mode = $this->make_mode(self::PHOSPHORIC);
        $this->assertSame(['tt_a_y', 'tt_b_v', 'tt_b_y', 'tt_c_y', 'tt_d_v', 'tt_d_y'], array_keys($mode->get_expected_data()));
        $labels = ['Before titrant is added', 'Equivalence point 2', 'After adding 45 mL', 'Buffer'];
        $this->assertSame($labels, array_column($mode->export_key(), 'label'));
        $this->assertSame(['0', '', '45', ''], array_column($mode->export_task()['parts'][0]['points'], 'given'));
        $this->assertArrayNotHasKey('onlyvolume', $mode->get_outcomes()['_tt_a']);
        $this->assertSame('40', $mode->get_correct_response()['tt_b_v']);
        // The right answers are rounded and still count without any tolerance.
        $strict = $this->make_mode(['tolerance' => ['volume_ml' => 0, 'value' => 0]] + self::PHOSPHORIC);
        $this->assertSame(1.0, $strict->grade($strict->get_correct_response())->fraction());
        $this->assertSame('incorrect', $strict->grade(['tt_a_y' => '1.7'])->items['_tt_a']->code);
    }

    public function test_curve_can_be_left_out(): void {
        $task = $this->make_mode(self::PHOSPHORIC)->export_task()['parts'][0];
        $this->assertSame([401, 21], [count($task['plot']['points']), count($task['rows'])]);
        $mode = $this->make_mode(['show_curve' => false] + self::PHOSPHORIC);
        $task = $mode->export_task()['parts'][0];
        $this->assertSame([[], []], [$task['plot']['points'], $task['rows']]);
        $this->assertDoesNotMatchRegularExpression('~2\.15|12\.35|equivalence"|weight|number|40~', json_encode($task));
        $plot = $mode->export_key()[3]['plot'];
        $this->assertSame([401, 4], [count($plot['points']), count($plot['marks'])]);
    }

    public function test_redox(): void {
        $titration = [
            'type' => 'redox', 'max_volume_ml' => 50, 'points' => [['point_id' => 'eq', 'at' => 'equivalence']],
            'analyte' => ['e0' => 0.68, 'electrons' => 1, 'concentration' => 0.1, 'volume_ml' => 25],
            'titrant' => ['e0' => 1.44, 'electrons' => 1, 'concentration' => 0.1],
        ];
        $mode = $this->make_mode($titration);
        $this->assertSame(['tt_eq_v' => '25', 'tt_eq_y' => '1.06'], $mode->get_correct_response());
        $this->assertSame(1.0, $mode->grade(['tt_eq_v' => '25', 'tt_eq_y' => '1060 mV'])->fraction());
        $this->assertSame('25 mL, 1.06 V', $mode->export_key()[0]['answer']);
        $wrong = [
            ['points' => [['point_id' => 'a', 'at' => 'start']]], ['analyte' => ['e0' => 1.44] + $titration['analyte']],
            ['titrant' => ['concentration' => 0.1]], ['titrant' => ['electrons' => 0] + $titration['titrant']],
        ];
        foreach ($wrong as $change) {
            $data = ['mode' => 'spectroscopy', 'titration' => $change + $titration];
            $this->assertCount(1, definition::from_json(json_encode($data))->errors, json_encode($change));
        }
    }

    public function test_definitions(): void {
        $acid = self::PHOSPHORIC['analyte'];
        $wrong = [
            ['type' => 'x'], ['volume' => 5], ['analyte' => null], ['analyte' => ['kind' => 'x'] + $acid],
            ['analyte' => ['pka' => [7, 2]] + $acid], ['analyte' => ['pka' => 5] + $acid],
            ['analyte' => ['pka' => [1, 2, 3, 4, 5]] + $acid],
            ['analyte' => ['e0' => 1] + $acid], ['analyte' => ['concentration' => 0] + $acid],
            ['titrant' => ['concentration' => '1']],
            ['max_volume_ml' => 0], ['show_curve' => 1], ['name' => 5], ['tolerance' => 5], ['tolerance' => ['ph' => 1]],
            ['tolerance' => ['value' => -1]], ['points' => []], ['points' => 5],
        ];
        $wrongpoints = [
            5, ['point_id' => '1', 'at' => 'start'], ['point_id' => 'a'], ['point_id' => 'a', 'at' => 'end'],
            ['point_id' => 'a', 'at' => 'start', 'volume_ml' => 5], ['point_id' => 'a', 'at' => 'equivalence', 'number' => 4],
            ['point_id' => 'a', 'volume_ml' => 61], ['point_id' => 'a', 'volume_ml' => '5'],
            ['point_id' => 'a', 'at' => 'start', 'x' => 1], ['point_id' => 'a', 'at' => 'start', 'weight' => -1],
        ];
        foreach ($wrongpoints as $point) {
            $wrong[] = ['points' => [$point]];
        }
        $wrong[] = ['points' => [['point_id' => 'a', 'at' => 'start'], ['point_id' => 'A', 'at' => 'equivalence']]];
        foreach ($wrong as $change) {
            $data = ['mode' => 'spectroscopy', 'titration' => $change + self::PHOSPHORIC];
            $this->assertCount(1, definition::from_json(json_encode($data))->errors, json_encode($change));
        }
    }
}
