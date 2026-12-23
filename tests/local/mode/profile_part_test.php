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

#[CoversClass(profile_part::class)]
#[CoversClass(profile_validator::class)]
#[CoversClass(questions_part::class)]
#[CoversClass(question::class)]
#[CoversClass(kinetics_mode::class)]
#[CoversClass(kinetics_starter::class)]
/**
 * Tests for energy profiles.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\profile_part
 * @covers     \qtype_unichem\local\mode\profile_validator
 * @covers     \qtype_unichem\local\mode\questions_part
 * @covers     \qtype_unichem\local\mode\question
 * @covers     \qtype_unichem\local\mode\kinetics_mode
 * @covers     \qtype_unichem\local\mode\kinetics_starter
 */
final class profile_part_test extends \basic_testcase {
    /**
     * Definition with a changed profile of the starter.
     *
     * @param array $change Changed keys; null removes one.
     * @return definition
     */
    private function define(array $change): definition {
        $data = json_decode(kinetics_starter::profile()->to_json(), true);
        $profile = array_filter($change + $data['profile'], static fn(mixed $value): bool => $value !== null);
        return definition::from_json(json_encode(['profile' => $profile] + $data));
    }

    /**
     * Mode of a changed profile.
     *
     * @param array $change Changed keys.
     * @param settings|null $settings Grading settings.
     * @return mode_base
     */
    private function make_mode(array $change, ?settings $settings = null): mode_base {
        $definition = $this->define($change);
        $this->assertSame([], $definition->errors);
        return $definition->make_mode($settings ?? new settings());
    }

    public function test_starter(): void {
        $mode = $this->make_mode([]);
        $right = [
            'ep_p_ts1' => '145', 'ep_p_intermediate' => '85', 'ep_p_ts2' => '115', 'ep_p_products' => '20', 'ep_barrier' => '95',
        ];
        $this->assertSame($right, $mode->get_correct_response());
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame('', $mode->get_validation_error($right));
        $this->assertSame(
            ['_ep_p_ts1', '_ep_p_intermediate', '_ep_p_ts2', '_ep_p_products', '_ep_barrier', '_ep_order'],
            array_keys($mode->grade([])->items)
        );
        $this->assertSame(0.0, $mode->grade([])->fraction());
        $this->assertNull($mode->summarise([]));
        $this->assertSame('Products < Reactants < Intermediate < TS 2 < TS 1', $mode->export_key()[5]['answer']);
    }

    public function test_partly_right(): void {
        $mode = $this->make_mode([]);
        // The transition states are mixed up, and the barrier fits that.
        $answer = [
            'ep_p_ts1' => '115', 'ep_p_intermediate' => '87 kJ/mol', 'ep_p_ts2' => '145', 'ep_p_products' => '20000 J/mol',
            'ep_barrier' => '95',
        ];
        $items = $mode->grade($answer)->items;
        $this->assertSame(
            ['incorrect', 'correct', 'incorrect', 'correct', 'correct', 'someorder'],
            array_column(array_map(static fn(item_result $item): array => (array)$item, array_values($items)), 'code')
        );
        $this->assertEqualsWithDelta(2 / 3, $items['_ep_order']->fraction, 1e-9);
        // Two of four points with weight 4, the barrier, and two thirds of the order.
        $this->assertEqualsWithDelta((2 + 1 + 2 / 3) / 6, $mode->grade($answer)->fraction(), 1e-6);
        $follows = ['ep_p_ts1' => '170', 'ep_barrier' => '120'] + $answer;
        $this->assertSame('follows', $mode->grade($follows)->items['_ep_barrier']->code);
        $strict = $this->make_mode([], new settings(cascadegrading: false));
        $this->assertSame('incorrect', $strict->grade($follows)->items['_ep_barrier']->code);
        $falling = ['ep_p_ts1' => '10', 'ep_p_intermediate' => '20', 'ep_p_ts2' => '30', 'ep_p_products' => '60'];
        $this->assertSame('energyorder', $mode->grade($falling)->items['_ep_order']->code);
        foreach ([$answer, $follows, $falling] as $response) {
            foreach ($mode->grade($response)->items as $id => $item) {
                $this->assertTrue(!$item->answered || isset($mode->get_outcomes()[$id][$item->code]));
            }
        }
        $this->assertStringContainsString('all fields', $mode->get_validation_error($falling));
        foreach (['x', '5 mol'] as $wrong) {
            $this->assertStringContainsString('Check: TS 1', $mode->get_validation_error(['ep_p_ts1' => $wrong] + $answer));
        }
    }

    public function test_nothing_follows_from_energies_that_are_too_large(): void {
        $points = json_decode(kinetics_starter::profile()->to_json(), true)['profile']['points'];
        $points = array_map(static fn(array $point): array => ['locked' => false] + $point, $points);
        $mode = $this->make_mode([
            'points' => $points, 'ask' => ['points' => 1, 'barrier' => 1, 'reverse_barrier' => 1, 'change' => 1],
        ]);
        $first = 'ep_p_' . $points[0]['point_id'];
        // The sums are too large, only the shown figures are, or the energies are in the unit of the field.
        $cases = [
            ['-1.7e308', '1.7e308', '1.7e308'], ['0', '1.7976931348623157e308', '1.7976931348623157e308'],
            ['-1.7e308 MJ/mol', '1.7e308 MJ/mol', '1.7e308 MJ/mol'],
        ];
        foreach ($cases as [$start, $middle, $end]) {
            $answer = [
                $first => $start, 'ep_p_ts1' => $middle, 'ep_p_products' => $end,
                'ep_barrier' => '777', 'ep_reverse_barrier' => '777', 'ep_change' => '777',
            ] + $mode->get_correct_response();
            $items = $mode->grade($answer)->items;
            foreach (['_ep_barrier', '_ep_reverse_barrier', '_ep_change'] as $id) {
                $this->assertSame('incorrect', $items[$id]->code, "$middle $id");
            }
            // The review can still show the profile.
            $this->assertNotFalse(json_encode($mode->export_comparison($answer)));
        }
    }

    public function test_only_the_order_counts(): void {
        $mode = $this->make_mode(['ask' => ['order' => 1], 'feedback' => 'Compare the transition states.']);
        $answer = ['ep_p_ts1' => '100', 'ep_p_intermediate' => '70', 'ep_p_ts2' => '90', 'ep_p_products' => '5'];
        $this->assertSame(1.0, $mode->grade($answer)->fraction());
        $this->assertSame(['_ep_order'], array_keys($mode->grade($answer)->items));
        $this->assertSame(['_ep_order'], array_keys($mode->get_outcomes()));
        $this->assertSame('Compare the transition states.', $mode->get_feedback()['_ep_order']);
        $this->assertCount(4, $mode->get_expected_data());
    }

    public function test_reading_a_profile(): void {
        $mode = $this->make_mode([
            'ask' => ['rate_step' => 1, 'reverse_barrier' => 1, 'change' => 1, 'intermediates' => 1], 'quantity' => 'gibbs',
        ]);
        $right = ['ep_reverse_barrier' => '125', 'ep_change' => '-30', 'ep_rate_step' => 'ts1', 'ep_intermediates' => '1'];
        $this->assertSame($right, $mode->get_correct_response());
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame('TS 1', $mode->export_key()[2]['answer']);
        $this->assertSame('incorrect', $mode->grade(['ep_rate_step' => 'ts2'])->items['_ep_rate_step']->code);
        $this->assertFalse($mode->grade(['ep_rate_step' => 'products'])->items['_ep_rate_step']->answered);
        $task = $mode->export_task()['parts'][0];
        $this->assertSame(['50', '145', '85', '115', '20'], array_column($task['points'], 'given'));
        $this->assertStringContainsString('Gibbs', $task['plot']['ylabel']);
    }

    public function test_task_does_not_reveal_energies(): void {
        $task = $this->make_mode([])->export_task()['parts'][0];
        $this->assertSame([50.0, null, null, null, null], array_column($task['plot']['stops'], 'energy'));
        $this->assertDoesNotMatchRegularExpression('~145|115|85|95|weight|constraint|tolerance~', json_encode($task));
        // The ends of the axis are round numbers.
        $this->assertSame([0.0, 200.0], $task['plot']['range']);
        $key = $this->make_mode([])->export_key();
        $this->assertSame([50.0, 145.0, 85.0, 115.0, 20.0], array_column($key[5]['plot']['stops'], 'energy'));
    }

    public function test_definitions(): void {
        $points = json_decode(kinetics_starter::profile()->to_json(), true)['profile']['points'];
        $change = static fn(int $index, array $change): array => [
            'points' => array_replace($points, [$index => $change + $points[$index]]),
        ];
        $wrong = [
            ['x' => 1], ['unit' => 'kJ'], ['unit' => 5], ['quantity' => 'x'], ['points' => null], ['points' => [$points[0]]],
            ['points' => array_reverse(array_slice($points, 1))], ['points' => [$points[0], $points[1], $points[3], $points[4]]],
            ['range' => [0, 100]], ['range' => [200, 0]], ['range' => [0]], ['constraints' => 'ts1 > ts2'],
            ['constraints' => ['ts1 > ts3']], ['constraints' => ['ts1 < ts2']], ['constraints' => ['5 < 6']],
            ['constraints' => [5]], ['constraints' => null], ['ask' => ['x' => 1]], ['ask' => []], ['tolerance' => -1],
            ['name' => 5], $change(1, ['energy' => '5']), $change(1, ['energy' => 1e7]), $change(1, ['point_id' => '1']),
            $change(1, ['point_id' => 'TS2']), $change(1, ['locked' => 1]), $change(1, ['x' => 1]), $change(1, ['weight' => -1]),
            $change(1, ['energy' => 115]) + ['constraints' => ['intermediate > reactants']],
            ['points' => array_map(static fn(array $point): array => ['locked' => true] + $point, $points)],
            ['points' => [$points[0], $points[4]], 'constraints' => ['products < reactants']],
        ];
        foreach ($wrong as $data) {
            $this->assertCount(1, $this->define($data)->errors, json_encode($data));
        }
        $this->assertSame([], $this->define(['range' => [0, 160], 'unit' => 'kcal/mol', 'tolerance' => 3])->errors);
        $flat = ['points' => [['energy' => 0] + $points[0], ['energy' => 0] + $points[4]], 'constraints' => null, 'ask' => null];
        $this->assertSame([], $this->define($flat)->errors);
    }

    public function test_numbers_are_written_with_four_figures(): void {
        $expected = [
            [12.3456, '12.35'], [0.0, '0'], [-0.5, '-0.5'], [1.23456e-5, '1.235e-5'], [2e9, '2e9'], [99999.0, '100000'],
            [0.00123456, '0.001235'], [1e-300, '1e-300'],
        ];
        foreach ($expected as [$value, $text]) {
            $this->assertSame($text, question::format($value));
        }
    }
}
