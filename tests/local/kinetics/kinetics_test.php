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

namespace qtype_unichem\local\kinetics;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(regression::class)]
#[CoversClass(initial_rates::class)]
#[CoversClass(concentration_series::class)]
#[CoversClass(constraint::class)]
#[CoversClass(energy_profile::class)]
/**
 * Tests for calculations with measured values and energies.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\kinetics\regression
 * @covers     \qtype_unichem\local\kinetics\initial_rates
 * @covers     \qtype_unichem\local\kinetics\concentration_series
 * @covers     \qtype_unichem\local\kinetics\constraint
 * @covers     \qtype_unichem\local\kinetics\energy_profile
 */
final class kinetics_test extends \basic_testcase {
    public function test_regression(): void {
        $line = regression::fit([1, 2, 3, 4], [3.1, 4.9, 7.2, 8.8]);
        $this->assertEqualsWithDelta(1.94, $line->slope, 1e-9);
        $this->assertEqualsWithDelta(1.15, $line->intercept, 1e-9);
        $this->assertEqualsWithDelta(0.9957, $line->quality, 1e-4);
        $this->assertSame(0.0, regression::fit([1, 2], [5, 5])->quality);
        $plane = regression::fit_plane([[1, 1], [2, 1], [1, 3], [4, 2]], [6.0, 8.0, 12.0, 15.0]);
        $this->assertEqualsWithDelta([2.0, 3.0], $plane, 1e-9);
        // The second variable always changes with the first one.
        $this->assertNull(regression::fit_plane([[1, 2], [2, 4], [3, 6]], [1.0, 2.0, 3.0]));
        $this->expectException(\coding_exception::class);
        regression::fit([2, 2], [1, 3]);
    }

    public function test_initial_rates(): void {
        // Oxidation of nitrogen monoxide with measured rates.
        $data = new initial_rates([[0.01, 0.01], [0.02, 0.01], [0.01, 0.02]], [0.0250, 0.1002, 0.0499]);
        $this->assertSame([2.0, 1.0], $data->get_orders());
        $this->assertEqualsWithDelta(25000, $data->get_constant([2.0, 1.0]), 30);
        $half = new initial_rates([[0.1], [0.4]], [0.3, 0.6]);
        $this->assertSame([0.5], $half->get_orders());
        $this->assertSame([0.0], (new initial_rates([[0.1], [0.4]], [0.3, 0.2999]))->get_orders());
        $this->assertNull((new initial_rates([[0.1], [0.4]], [0.3, 0.85]))->get_orders());
        $this->assertNull((new initial_rates([[1, 1], [2, 2], [3, 3]], [1, 2, 3]))->get_orders());
    }

    public function test_series(): void {
        $times = [0.0, 10.0, 20.0, 30.0, 40.0, 60.0];
        $laws = [
            [0.0, 0.01, 50.0, static fn(float $t): float => 1 - 0.01 * $t],
            [1.0, 0.05, log(2) / 0.05, static fn(float $t): float => exp(-0.05 * $t)],
            [2.0, 0.08, 12.5, static fn(float $t): float => 1 / (1 + 0.08 * $t)],
        ];
        foreach ($laws as [$order, $constant, $halflife, $law]) {
            $series = new concentration_series($times, array_map($law, $times));
            $this->assertSame([$order], $series->get_orders());
            $this->assertEqualsWithDelta($constant, $series->get_constant([$order]), 1e-9);
            $this->assertEqualsWithDelta($halflife, $series->get_half_life($order), 1e-6);
            $this->assertNull($series->get_constant([1.5]));
            $this->assertNull($series->get_half_life(3.0));
        }
        // Too little of the reactant has reacted to tell the orders apart.
        $early = [0.0, 0.1, 0.2, 0.3];
        $this->assertNull((new concentration_series($early, array_map($laws[1][3], $early)))->get_orders());
        // A product does not have an order.
        $this->assertNull((new concentration_series($early, [0.1, 0.2, 0.5, 1.4]))->get_orders());
    }

    public function test_constraints(): void {
        $energies = ['ts1' => 145.0, 'ts2' => 115.0, 'r' => 50.0, 'none' => null];
        $expected = [
            'ts1 > ts2' => true, 'ts1.y > ts2.y' => true, 'ts1<ts2' => false, 'ts1 - r = 95' => true, 'ts1 - r = 98' => true,
            'ts1 - r = 101' => false, 'ts1 - ts2 >= 32' => true, 'ts1 - ts2 >= 36' => false, 'r <= 47.5' => true,
            '-r + ts2 + 5 > 69' => true, 'none < r' => false, 'missing < r' => false,
        ];
        foreach ($expected as $text => $ismet) {
            $this->assertSame($ismet, constraint::parse($text)->is_met($energies, 5.0), $text);
        }
        $this->assertSame(['ts1', 'r'], constraint::parse('ts1 - r > r')->get_names());
        $unreadable = [
            '', 'ts1', 'ts1 >', '> ts1', 'ts1 >> ts2', 'ts1 == ts2', 'a > b > c', '2 ts1 > r', 'a * b > c', 'phpinfo() > a',
            'a - - b > c', "a > b\n;", 'a.x > b', str_repeat('a', 200) . ' > b',
        ];
        foreach ($unreadable as $text) {
            $this->assertNull(constraint::parse($text), $text);
        }
    }

    public function test_profile(): void {
        $energies = ['r' => 50.0, 'a' => 145.0, 'i' => 85.0, 'b' => 115.0, 'p' => 20.0];
        $profile = new energy_profile($energies, ['a', 'b']);
        $this->assertSame(['a', 95.0, 125.0, -30.0, 1], [
            $profile->get_highest(), $profile->get_barrier(true), $profile->get_barrier(false), $profile->get_change(),
            $profile->count_intermediates(),
        ]);
        $this->assertNull($profile->get_highest(40.0));
        $open = new energy_profile(['b' => null, 'p' => null] + $energies, ['a', 'b']);
        $this->assertNull($open->get_highest());
        $this->assertNull($open->get_barrier(true));
        $this->assertNull((new energy_profile(['p' => null] + $energies, ['a', 'b']))->get_change());
        $this->assertNull((new energy_profile(['r' => 1.0, 'p' => 2.0], []))->get_barrier(true));
    }
}
