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

#[CoversClass(phase_part::class)]
#[CoversClass(phase_validator::class)]
/**
 * Tests for phase diagrams.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\phase_part
 * @covers     \qtype_unichem\local\mode\phase_validator
 */
final class phase_part_test extends \basic_testcase {
    /**
     * Definition with a changed diagram of the starter.
     *
     * @param array $change Changed keys.
     * @return definition
     */
    private function define(array $change): definition {
        $data = json_decode(kinetics_starter::phase_diagram()->to_json(), true);
        return definition::from_json(json_encode(['phase_diagram' => $change + $data['phase_diagram']] + $data));
    }

    public function test_starter(): void {
        $mode = $this->define([])->make_mode(new settings());
        $right = $mode->get_correct_response();
        $regions = ['pd_region1', 'pd_region2', 'pd_region3', 'pd_region4'];
        $this->assertSame([...$regions, 'pd_p_room', 'pd_transition'], array_keys($right));
        $phases = array_map(static fn(string $field): string => $right[$field], $regions);
        $this->assertSame('solid', $phases[0]);
        $this->assertEqualsCanonicalizing(['solid', 'liquid', 'gas', 'supercritical'], $phases);
        $this->assertSame('gas', $right['pd_p_room']);
        $this->assertEqualsWithDelta(194.7, (float)$right['pd_transition'], 1.5);
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame('correct', $mode->grade(['pd_transition' => '-78.5 °C'])->items['_pd_transition']->code);
        $this->assertEqualsWithDelta(5 / 6, $mode->grade(['pd_p_room' => 'liquid'] + $right)->fraction(), 1e-6);
        $this->assertSame('Phase at 298 K and 1 bar', $mode->export_key()[4]['label']);
    }

    public function test_picture(): void {
        $mode = $this->define([])->make_mode(new settings());
        $task = $mode->export_task()['parts'][0];
        [$plot] = $task['plots'];
        $this->assertSame(['I', 'II', 'III', 'IV'], array_column($plot['texts'], 'text'));
        $this->assertCount(3, $plot['curves']);
        foreach ($plot['curves'] as $curve) {
            // All lines but the end of the vaporisation line meet the triple point.
            $ends = [$curve[0], $curve[80]];
            $this->assertContainsEquals([216.6, round(log10(5.18), 4)], $ends);
        }
        $this->assertSame([[-1, '0.1'], [0, '1']], array_slice($plot['yticks'], 0, 2));
        $this->assertCount(18, $task['rows']);
        // Names of the phases are only in the choices.
        $public = ['questions' => []] + $task;
        $this->assertDoesNotMatchRegularExpression('~solid|liquid|gas~i', json_encode($public));
        $this->assertContains('Liquid', array_column($mode->export_key()[5]['plot']['texts'], 'text'));
    }

    public function test_definitions(): void {
        $triple = ['temperature_k' => 216.6, 'pressure_bar' => 5.18];
        $point = ['point_id' => 'a', 'temperature_k' => 298, 'pressure_bar' => 1];
        $wrong = [
            ['x' => 1], ['triple' => 5], ['critical' => $triple], ['triple' => ['temperature_k' => 216.6]],
            ['melting_slope' => 0.5],
            ['melting_slope' => 'x'], ['sublimation_heat' => 0], ['axes' => 5], ['axes' => ['temperature_k' => [200, 400]]],
            ['axes' => ['temperature_k' => [220, 400], 'pressure_bar' => [1, 100]]], ['points' => []], ['points' => 5],
            ['points' => [5]], ['points' => [$point, ['point_id' => 'A'] + $point]], ['points' => [['point_id' => '1'] + $point]],
            ['points' => [['temperature_k' => 900] + $point]], ['points' => [['temperature_k' => 194] + $point]],
            ['points' => [['x' => 1] + $point]], ['transition_pressure' => 80], ['transition_pressure' => 'x'],
            ['ask' => ['regions' => 1]], ['points' => array_fill(0, 11, $point)],
        ];
        foreach ($wrong as $change) {
            $this->assertCount(1, $this->define($change)->errors, json_encode($change));
        }
        $water = [
            'triple' => ['temperature_k' => 273.16, 'pressure_bar' => 0.00612],
            'melting_slope' => -135, 'sublimation_heat' => 51.06,
            'boiling_point' => 373.12, 'critical' => ['temperature_k' => 647.1, 'pressure_bar' => 220.6],
            'axes' => ['temperature_k' => [200, 750], 'pressure_bar' => [0.0001, 1000]],
        ];
        $definition = $this->define($water);
        $this->assertSame([], $definition->errors);
        $right = $definition->make_mode(new settings())->get_correct_response();
        $this->assertSame('solid', $right['pd_region1']);
        $this->assertContains('liquid', $right);
        $this->assertSame('373.1', $right['pd_transition']);
        foreach ([273, 647.1, 300, 'x'] as $boiling) {
            $this->assertCount(1, $this->define(['boiling_point' => $boiling] + $water)->errors, (string)$boiling);
        }
        // The triple point of carbon dioxide has a higher pressure than the atmosphere.
        $this->assertCount(1, $this->define(['boiling_point' => 250])->errors);
    }
}
