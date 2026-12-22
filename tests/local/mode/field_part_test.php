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

#[CoversClass(field_part::class)]
#[CoversClass(field_validator::class)]
/**
 * Tests for crystal field diagrams.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\field_part
 * @covers     \qtype_unichem\local\mode\field_validator
 */
final class field_part_test extends \basic_testcase {
    /** @var array Iron(II) with weak ligands. */
    private const IRON = [
        'metal' => 'Fe', 'oxidation_state' => 2, 'geometry' => 'octahedral', 'spin_state' => 'high',
        'ask' => ['diagram' => 2, 'spin' => 1, 'unpaired' => 1, 'cfse' => 1, 'moment' => 1],
    ];

    /**
     * Mode of a definition with a crystal field.
     *
     * @param array $field Entry of the crystal field.
     * @param settings $settings Settings.
     * @return mode_base
     */
    private function make_mode(array $field, settings $settings = new settings()): mode_base {
        $definition = definition::from_json(json_encode(['mode' => 'inorganic', 'crystal_field' => $field]));
        $this->assertSame([], $definition->errors);
        return $definition->make_mode($settings);
    }

    /**
     * Answer with a diagram.
     *
     * @param string $contents Contents of xy, xz, yz, z2 and x2-y2 with bars between.
     * @return array
     */
    private function fill(string $contents): array {
        return array_combine(['cf_xy', 'cf_xz', 'cf_yz', 'cf_z2', 'cf_x2y2'], explode('|', $contents));
    }

    public function test_right_answers_are_calculated(): void {
        $mode = $this->make_mode(self::IRON);
        $right = $mode->get_correct_response();
        $this->assertSame($this->fill('ud|u|u|u|u') + [
            'cf_spin' => 'high', 'cf_unpaired' => '4', 'cf_cfse' => '-0.4', 'cf_moment' => '4.9',
        ], $right);
        $this->assertSame([1.0, ''], [$mode->grade($right)->fraction(), $mode->get_validation_error($right)]);
        $answers = array_column($mode->export_key(), 'answer');
        $this->assertSame(['t2g: ↑↓ ↑ ↑; eg: ↑ ↑', 'High spin', '4', '-0.4 Δo', '4.9 μB'], $answers);
        $strict = $this->make_mode(self::IRON, new settings(numerictolerance: 0));
        $this->assertSame(1.0, $strict->grade($right)->fraction());
    }

    public function test_results_of_the_diagram(): void {
        $mode = $this->make_mode(self::IRON);
        $results = [
            'd|ud|d|d|d' => [1.0, 'correct'], 'ud|u|d|u|u' => [0.5, 'hund'], 'ud|ud||u|u' => [0.5, 'hund'],
            'ud|ud|ud||' => [0.0, 'spinstate'], 'ud|ud|u|u|' => [0.0, 'levels'], 'u|u|u|u|u' => [0.0, 'delectrons'],
            '||||' => [0.0, 'blank'], 'x||||' => [0.0, 'blank'],
        ];
        foreach ($results as $contents => [$fraction, $code]) {
            $item = $mode->grade($this->fill($contents))->items['_cf_diagram'];
            $this->assertSame([$fraction, $code], [$item->fraction, $item->code], $contents);
            $this->assertTrue($code === 'blank' || isset($mode->get_outcomes()['_cf_diagram'][$code]));
        }
    }

    public function test_answers_can_follow_from_the_own_diagram(): void {
        $low = $this->fill('ud|ud|ud||') + ['cf_spin' => 'low', 'cf_unpaired' => '0', 'cf_cfse' => '-2.4', 'cf_moment' => '0'];
        $codes = static fn(mode_base $mode, array $response): array =>
            array_values(array_map(static fn(item_result $item): string => $item->code, $mode->grade($response)->items));
        $mode = $this->make_mode(self::IRON);
        $this->assertSame(['spinstate', 'follows', 'follows', 'follows', 'follows'], $codes($mode, $low));
        $strict = $this->make_mode(self::IRON, new settings(cascadegrading: false));
        $this->assertSame(['spinstate', ...array_fill(0, 4, 'incorrect')], $codes($strict, $low));
        // A diagram with the wrong number of electrons is no base for the other answers.
        $empty = $this->fill('u||||') + ['cf_spin' => 'high', 'cf_unpaired' => '1', 'cf_cfse' => '0.4', 'cf_moment' => '4,9'];
        $this->assertSame(['delectrons', 'correct', 'incorrect', 'correct', 'correct'], $codes($mode, $empty));
        $unreadable = ['cf_unpaired' => 'x', 'cf_cfse' => '-0.4 kg'] + $empty;
        $this->assertStringContainsString('Unpaired electrons; Stabilisation', $mode->get_validation_error($unreadable));
        $this->assertStringContainsString('all fields', $mode->get_validation_error($this->fill('u||||')));
    }

    public function test_browser_gets_no_key(): void {
        $mode = $this->make_mode(['feedback' => 'secret'] + self::IRON);
        $task = $mode->export_task()['parts'][0];
        $this->assertSame(['Fe^2+', 'octahedral'], [$task['name'], $task['geometry']]);
        $this->assertDoesNotMatchRegularExpression('~secret|weight|spin_state|electrons":|0\.4~', json_encode($task));
        $mode = $this->make_mode(['ask' => ['unpaired' => 1]] + self::IRON);
        $this->assertSame([], $mode->export_task()['parts'][0]['levels']);
        $this->assertSame(['cf_unpaired'], array_keys($mode->get_expected_data()));
    }

    public function test_definitions(): void {
        $wrong = [
            ['d_electrons' => 6], ['ask' => ['x' => 1]], ['name' => 5], ['geometry' => 'linear'], ['geometry' => ['octahedral']],
            ['metal' => 'Al'], ['metal' => null], ['oxidation_state' => 9], ['oxidation_state' => '2'], ['spin_state' => null],
            ['spin_state' => 'mid'], ['oxidation_state' => 8], ['metal' => 'Ni'], ['geometry' => 'square_planar'],
        ];
        foreach ($wrong as $change) {
            $data = ['mode' => 'inorganic', 'crystal_field' => $change + self::IRON];
            $this->assertCount(1, definition::from_json(json_encode($data))->errors, json_encode($change));
        }
        $nickel = ['metal' => 'Ni', 'oxidation_state' => 2, 'geometry' => 'octahedral'];
        $this->assertSame('ud', $this->make_mode($nickel)->get_correct_response()['cf_xy']);
        $platinum = ['metal' => 'Pt', 'geometry' => 'square_planar', 'spin_state' => 'low', 'ask' => ['unpaired' => 1]];
        $platinum += self::IRON;
        $this->assertSame('0', $this->make_mode($platinum)->get_correct_response()['cf_unpaired']);
    }
}
