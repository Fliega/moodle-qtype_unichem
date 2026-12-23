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

#[CoversClass(gas_part::class)]
#[CoversClass(gas_validator::class)]
/**
 * Tests for changes of a gas.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\gas_part
 * @covers     \qtype_unichem\local\mode\gas_validator
 */
final class gas_part_test extends \basic_testcase {
    /**
     * Definition with a changed path of the starter.
     *
     * @param array $change Changed keys.
     * @return definition
     */
    private function define(array $change): definition {
        $data = json_decode(kinetics_starter::gas_path()->to_json(), true);
        return definition::from_json(json_encode(['gas_path' => $change + $data['gas_path']] + $data));
    }

    /**
     * Mode of a changed path.
     *
     * @param array $change Changed keys.
     * @return mode_base
     */
    private function make_mode(array $change): mode_base {
        $definition = $this->define($change);
        $this->assertSame([], $definition->errors);
        return $definition->make_mode(new settings());
    }

    public function test_starter(): void {
        $mode = $this->make_mode([]);
        $right = [
            'gp_process1' => 'isothermal', 'gp_process2' => 'isobaric', 'gp_process3' => 'isochoric', 'gp_work' => '0.7726',
            'gp_efficiency' => '0.1338',
        ];
        $this->assertSame($right, $mode->get_correct_response());
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame(1.0, $mode->grade(['gp_work' => '773 J', 'gp_efficiency' => '13.4 %'] + $right)->fraction());
        $this->assertSame('', $mode->get_validation_error($right));
        // An adiabatic change between the same states does the work 1.5 (p1 V1 - p2 V2), here none, less 2 kJ at constant pressure.
        $own = ['gp_process1' => 'adiabatic', 'gp_work' => '-2', 'gp_efficiency' => ''] + $right;
        $codes = array_map(static fn(item_result $item): string => $item->code, $mode->grade($own)->items);
        $this->assertSame(['incorrect', 'correct', 'correct', 'follows', 'blank'], array_values($codes));
        $task = $mode->export_task()['parts'][0];
        $this->assertSame([3, 3, 3], [count($task['states']), count($task['steps']), count($task['plot']['legs'])]);
        $this->assertSame(['', '', ''], array_column($task['steps'], 'kind'));
        $this->assertDoesNotMatchRegularExpression('~0\.77|0\.133|weight|"process":"iso~', json_encode($task));
    }

    public function test_states(): void {
        $mode = $this->make_mode(['ask' => ['states' => 2, 'work' => 1, 'heat' => 1, 'energy' => 1]]);
        $right = $mode->get_correct_response();
        $this->assertSame(['20', '2', '10', '2', '0.7726', '0.7726', '0'], array_values($right));
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $wrong = ['gp_2_pressure' => '3', 'gp_3_pressure' => '3'] + $right;
        $this->assertEqualsWithDelta((1 + 3) / 5, $mode->grade($wrong)->fraction(), 1e-9);
        // Isothermal from 10 to 20 L as before, isobaric at 3 bar.
        $own = ['gp_work' => '-0.227', 'gp_heat' => '-227 J'] + $wrong;
        $this->assertSame('follows', $mode->grade($own)->items['_gp_work']->code);
        $this->assertSame('follows', $mode->grade($own)->items['_gp_heat']->code);
        foreach (['', '0', 'x', '5 K'] as $impossible) {
            $items = $mode->grade(['gp_2_volume' => $impossible] + $own)->items;
            $this->assertSame('incorrect', $items['_gp_work']->code);
        }
        $this->assertStringContainsString('Check: State 2, volume', $mode->get_validation_error(['gp_2_volume' => 'x'] + $right));
        $task = $mode->export_task()['parts'][0];
        $this->assertSame([[], []], [$task['plot']['legs'], $task['plot']['marks']]);
        $this->assertSame([true, true], [$task['isopen'], $task['isclosed']]);
        $this->assertSame(['volume' => '10', 'pressure' => '4'], $task['states'][0]['given']);
        $this->assertNull($task['states'][1]['given']);
        $this->assertCount(3, $mode->export_key()[6]['plot']['legs']);
    }

    public function test_nothing_follows_from_states_that_are_too_large(): void {
        $mode = $this->make_mode(['ask' => ['states' => 1, 'work' => 1, 'heat' => 1, 'energy' => 1, 'efficiency' => 1]]);
        $energies = ['gp_work' => '777', 'gp_heat' => '777', 'gp_energy' => '777', 'gp_efficiency' => '777'];
        $fields = ['gp_2_volume', 'gp_2_pressure', 'gp_3_volume', 'gp_3_pressure'];
        // The second one is only too large in the unit of the field.
        foreach (['1e300', '1.7e308 m^3', '1.7e308'] as $huge) {
            foreach ([$fields, ['gp_2_volume', 'gp_2_pressure'], ['gp_3_volume', 'gp_3_pressure']] as $some) {
                $items = $mode->grade(array_fill_keys($some, $huge) + $energies + $mode->get_correct_response())->items;
                foreach (['_gp_work', '_gp_heat', '_gp_energy', '_gp_efficiency'] as $id) {
                    $this->assertSame('incorrect', $items[$id]->code, "$huge $id");
                }
            }
        }
    }

    public function test_open_path(): void {
        $mode = $this->make_mode([
            'gas' => 'diatomic', 'steps' => [['process' => 'adiabatic', 'volume_l' => 20, 'label' => 'Expansion']],
            'ask' => ['states' => 1, 'heat' => 1], 'axes' => ['volume_l' => 30, 'pressure_bar' => 5],
        ]);
        $this->assertSame(['gp_2_volume' => '20', 'gp_2_pressure' => '1.516', 'gp_heat' => '0'], $mode->get_correct_response());
        $task = $mode->export_task()['parts'][0];
        $this->assertSame(['Expansion', 'adiabatic'], [$task['steps'][0]['text'], $task['steps'][0]['kind']]);
        $this->assertSame([[0, 30.0], [0, 5.0]], [$task['plot']['axis'], $task['plot']['range']]);
        $this->assertFalse($task['isclosed']);
    }

    public function test_definitions(): void {
        $steps = json_decode(kinetics_starter::gas_path()->to_json(), true)['gas_path']['steps'];
        $wrong = [
            ['x' => 1], ['gas' => 'x'], ['gas' => 5], ['start' => 5], ['start' => ['volume_l' => 0, 'pressure_bar' => 1]],
            ['axes' => ['volume_l' => 15, 'pressure_bar' => 5]], ['axes' => 5], ['steps' => []], ['steps' => 5],
            ['steps' => [5], 'ask' => []], ['steps' => [['process' => 'x', 'volume_l' => 5]]],
            ['steps' => [['process' => 'isobaric', 'pressure_bar' => 5]]],
            ['steps' => [['process' => 'isochoric', 'volume_l' => 5]]],
            ['steps' => [['process' => 'isothermal']]], ['steps' => [['process' => 'isothermal', 'to_start' => true]]],
            ['steps' => [['process' => 'isothermal', 'volume_l' => 5, 'pressure_bar' => 8]]],
            ['steps' => [['process' => 'isobaric', 'volume_l' => 10]], 'ask' => ['work' => 1]],
            ['steps' => [$steps[0], $steps[1], ['process' => 'isothermal', 'to_start' => true]]],
            ['steps' => [$steps[0], $steps[1]]],
            ['start' => ['volume_l' => 10, 'pressure_bar' => 1e6], 'steps' => [['process' => 'isothermal', 'volume_l' => 1e-6]],
                'ask' => ['work' => 1]],
        ];
        foreach ($wrong as $change) {
            $this->assertCount(1, $this->define($change)->errors, json_encode($change));
        }
        // The last step is rounded, but close enough.
        $rounded = [
            'steps' => [
                ['process' => 'isothermal', 'volume_l' => 20], ['process' => 'adiabatic', 'volume_l' => 56.6],
                ['process' => 'isothermal', 'volume_l' => 28.3], ['process' => 'adiabatic', 'to_start' => true],
            ],
            'ask' => ['efficiency' => 1],
        ];
        $answer = (float)$this->make_mode($rounded)->get_correct_response()['gp_efficiency'];
        $this->assertEqualsWithDelta(0.5, $answer, 0.005);
    }
}
