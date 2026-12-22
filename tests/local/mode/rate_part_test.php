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

#[CoversClass(rate_part::class)]
#[CoversClass(rate_validator::class)]
#[CoversClass(arrhenius_part::class)]
#[CoversClass(scatter::class)]
/**
 * Tests for rate laws and the temperature dependence of rate constants.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\rate_part
 * @covers     \qtype_unichem\local\mode\rate_validator
 * @covers     \qtype_unichem\local\mode\arrhenius_part
 * @covers     \qtype_unichem\local\mode\scatter
 */
final class rate_part_test extends \basic_testcase {
    /** @var array Initial rates of the oxidation of nitrogen monoxide. */
    private const RATES = [
        'reactants' => ['NO', 'O2'], 'ask' => ['orders' => 2, 'constant' => 1], 'experiments' => [
            ['concentrations' => [0.01, 0.01], 'rate' => 0.025], ['concentrations' => [0.02, 0.01], 'rate' => 0.1],
            ['concentrations' => [0.01, 0.02], 'rate' => 0.05],
        ],
    ];

    /** @var array Decay of dinitrogen pentoxide at different temperatures. */
    private const ARRHENIUS = [
        'temperatures' => [298, 308, 318, 328, 338], 'constants' => [3.46e-5, 1.35e-4, 4.98e-4, 1.5e-3, 4.87e-3],
        'at' => 313, 'ask' => ['slope' => 1, 'energy' => 1, 'intercept' => 1, 'constant' => 1],
    ];

    /**
     * Definition with one part.
     *
     * @param string $name Key of the part.
     * @param array $part Entry; null removes a key.
     * @return definition
     */
    private function define(string $name, array $part): definition {
        $part = array_filter($part, static fn(mixed $value): bool => $value !== null);
        return definition::from_json(json_encode(['mode' => 'kinetics', $name => $part]));
    }

    /**
     * Mode with one part.
     *
     * @param string $name Key of the part.
     * @param array $part Entry.
     * @return mode_base
     */
    private function make_mode(string $name, array $part): mode_base {
        $definition = $this->define($name, $part);
        $this->assertSame([], $definition->errors);
        return $definition->make_mode(new settings());
    }

    public function test_starter(): void {
        $mode = kinetics_starter::rate_law()->make_mode(new settings());
        $right = $mode->get_correct_response();
        $this->assertSame(['rl_order1', 'rl_plot', 'rl_constant', 'rl_half_life'], array_keys($right));
        $this->assertSame(['1', 'logarithm'], [$right['rl_order1'], $right['rl_plot']]);
        $this->assertMatchesRegularExpression('~^0\.0034\d+ s\^-1$~', $right['rl_constant']);
        $this->assertEqualsWithDelta(199, (float)$right['rl_half_life'], 1);
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $strict = kinetics_starter::rate_law()->make_mode(new settings(numerictolerance: 0.0));
        $this->assertSame(1.0, $strict->grade($right)->fraction());
        // The unit would give the order away, so students have to know it.
        $constant = $mode->export_task()['parts'][0]['questions'][2];
        $this->assertSame(['', true], [$constant['unit'], $constant['needsunit']]);
        $codes = ['0.0035' => 'missingunit', '0.0035 1/s' => 'correct', '0.21 min^-1' => 'correct', '0.0035 M/s' => 'wrongunit'];
        foreach ($codes as $answer => $code) {
            $this->assertSame($code, $mode->grade(['rl_constant' => $answer])->items['_rl_constant']->code, $answer);
        }
    }

    public function test_answers_can_follow_from_a_wrong_order(): void {
        $mode = kinetics_starter::rate_law()->make_mode(new settings());
        // With the order 2: a line through 1/c with the slope 0.115.
        $answer = ['rl_order1' => '2', 'rl_plot' => 'inverse', 'rl_constant' => '0.115 L/(mol s)', 'rl_half_life' => '87'];
        $codes = array_map(static fn(item_result $item): string => $item->code, $mode->grade($answer)->items);
        $this->assertSame(['incorrect', 'follows', 'follows', 'follows'], array_values($codes));
        foreach (['5', 'x', '1.5'] as $order) {
            $items = $mode->grade(['rl_order1' => $order] + $answer)->items;
            $this->assertSame('wrongunit', $items['_rl_constant']->code);
            $this->assertSame('incorrect', $items['_rl_plot']->code);
        }
    }

    public function test_diagrams(): void {
        $mode = kinetics_starter::rate_law()->make_mode(new settings());
        $task = $mode->export_task()['parts'][0];
        $this->assertSame(['linear', 'logarithm', 'inverse'], array_keys($task['questions'][1]['options']));
        $this->assertCount(3, $task['plots']);
        $this->assertSame([[], 6], [$task['plots'][1]['points'], count($task['plots'][1]['dots'])]);
        $this->assertSame([[0, 0.1], [100, 0.0706]], array_slice($task['rows'], 0, 2));
        $this->assertCount(2, $mode->export_key()[3]['plot']['points']);
        $this->assertStringContainsString('ln', $mode->export_key()[3]['plot']['ylabel']);
    }

    public function test_initial_rates(): void {
        $mode = $this->make_mode('rate_law', self::RATES);
        $right = ['rl_order1' => '2', 'rl_order2' => '1', 'rl_constant' => '25000 M^-2 s^-1'];
        $this->assertSame($right, $mode->get_correct_response());
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame('Order in O2', $mode->export_key()[1]['label']);
        $task = $mode->export_task()['parts'][0];
        $this->assertSame([[], 3, 3], [$task['plots'], count($task['columns']), count($task['rows'])]);
        // Both orders 1: the average of k.
        $own = ['rl_order1' => '1', 'rl_order2' => '1', 'rl_constant' => '315 M^-1 s^-1'];
        $this->assertEqualsWithDelta(1 / 3 + 1 / 3, $mode->grade($own)->fraction(), 1e-6);
        $this->assertSame('follows', $mode->grade($own)->items['_rl_constant']->code);
        $own = ['rl_order1' => '1.5', 'rl_order2' => '1', 'rl_constant' => '5 M^-1 s^-1'];
        $this->assertSame('wrongunit', $mode->grade($own)->items['_rl_constant']->code);
        $units = ['concentration_unit' => 'mol/L', 'time_unit' => 'min'] + self::RATES;
        $this->assertSame('25000 (mol/L)^-2 min^-1', $this->make_mode('rate_law', $units)->get_correct_response()['rl_constant']);
        $answers = ['rl_constant' => '25 mM^-1 M^-1 min^-1'] + $right;
        $this->assertSame(1.0, $this->make_mode('rate_law', $units)->grade($answers)->fraction());
    }

    public function test_rate_definitions(): void {
        $rates = self::RATES['experiments'];
        $series = ['times' => [0, 1, 2, 3], 'concentrations' => [1, 0.5, 0.25, 0.125]];
        $single = ['reactants' => ['A'], 'experiments' => null, 'ask' => null];
        $this->assertSame([], $this->define('rate_law', ['series' => $series] + $single)->errors);
        $wrong = [
            ['x' => 1], ['reactants' => []], ['reactants' => 'NO'], ['reactants' => ['NO', '']], ['reactants' => ['NO']],
            ['reactants' => ['a', 'b', 'c', 'd']], ['concentration_unit' => 'x'], ['concentration_unit' => 'pH'],
            ['concentration_unit' => ''], ['time_unit' => 'M'], ['time_unit' => 5], ['series' => $series], ['experiments' => null],
            ['experiments' => 5], ['experiments' => array_slice($rates, 0, 2)], ['experiments' => [$rates[0], $rates[1], 5]],
            ['experiments' => [$rates[0], $rates[1], ['concentrations' => [1, 1], 'rate' => 0]]],
            ['experiments' => [$rates[0], $rates[1], ['concentrations' => [0.04, 0.01], 'rate' => 0.4]]],
            ['experiments' => [$rates[0], $rates[1], ['concentrations' => [0.01, 0.02], 'rate' => 0.025 * sqrt(2)]]],
            ['ask' => ['half_life' => 1]], ['ask' => ['plot' => 1]], ['tolerance' => 'x'],
            ['series' => ['times' => [0, 1, 1, 3]] + $series] + $single, ['series' => ['times' => [0, 1, 2]] + $series] + $single,
            ['series' => ['x' => 1] + $series] + $single, ['series' => 5] + $single,
            ['series' => ['concentrations' => [1, 0.5, 0.25, 0]] + $series] + $single,
            ['series' => ['concentrations' => [1, 0.99, 0.98, 0.97]] + $series] + $single,
        ];
        foreach ($wrong as $change) {
            $this->assertCount(1, $this->define('rate_law', $change + self::RATES)->errors, json_encode($change));
        }
    }

    public function test_arrhenius(): void {
        $mode = $this->make_mode('arrhenius', self::ARRHENIUS);
        $right = $mode->get_correct_response();
        $this->assertEqualsWithDelta(103.1, (float)$right['ah_energy'], 0.5);
        $this->assertEqualsWithDelta(-12400, (float)$right['ah_slope'], 60);
        $this->assertEqualsWithDelta(31.3, (float)$right['ah_intercept'], 0.3);
        $this->assertEqualsWithDelta(2.6e-4, (float)$right['ah_constant'], 0.1e-4);
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame('correct', $mode->grade(['ah_energy' => '103000 J/mol'])->items['_ah_energy']->code);
        $this->assertSame('follows', $mode->grade(['ah_slope' => '-10000 K', 'ah_energy' => '83.1'])->items['_ah_energy']->code);
        $this->assertSame('incorrect', $mode->grade(['ah_energy' => '83.1'])->items['_ah_energy']->code);
        $this->assertSame('Rate constant at 313 K', $mode->export_key()[3]['label']);
        [[$x, $y]] = $mode->export_key()[3]['plot']['points'];
        $this->assertEqualsWithDelta((float)$right['ah_intercept'] + (float)$right['ah_slope'] * $x / 1000, $y, 0.02);
        $this->assertCount(1, $mode->export_task()['parts'][0]['plots']);
        $celsius = [
            'temperature_unit' => '°C', 'temperatures' => [24.85, 34.85, 44.85, 54.85, 64.85], 'at' => 39.85,
            'show_plot' => false,
        ];
        $mode = $this->make_mode('arrhenius', $celsius + self::ARRHENIUS);
        $this->assertSame($right, $mode->get_correct_response());
        $this->assertSame([], $mode->export_task()['parts'][0]['plots']);
    }

    public function test_arrhenius_definitions(): void {
        $wrong = [
            ['x' => 1], ['temperatures' => [298]], ['temperatures' => [298, 308]], ['temperatures' => [298, 298, 318, 328, 338]],
            ['temperatures' => [-5, 308, 318, 328, 338]], ['constants' => [0, 1, 2, 3, 4]], ['constants' => [5, 4, 3, 2, 1]],
            ['constants' => null], ['constant_unit' => 'x'], ['temperature_unit' => 'F'], ['show_plot' => 1], ['at' => null],
            ['at' => -5], ['ask' => ['x' => 1]],
        ];
        foreach ($wrong as $change) {
            $this->assertCount(1, $this->define('arrhenius', $change + self::ARRHENIUS)->errors, json_encode($change));
        }
    }
}
