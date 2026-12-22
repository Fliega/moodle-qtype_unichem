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

namespace qtype_unichem\local\equation;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(reaction::class)]
#[CoversClass(balancer::class)]
#[CoversClass(equation_exception::class)]
/**
 * Tests for reading and balancing equations.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\equation\reaction
 * @covers     \qtype_unichem\local\equation\balancer
 * @covers     \qtype_unichem\local\equation\equation_exception
 */
final class reaction_test extends \basic_testcase {
    public function test_balance(): void {
        $cases = [
            ['H2 + O2 -> H2O', 'none', [2, 1], [2], []],
            ['C2H6(g) + O2(g) => CO2(g) + H2O(l)', 'none', [2, 7], [4, 6], []],
            ['N2 + H2 <=> NH3', 'none', [1, 3], [2], []],
            [
                'K4Fe(CN)6 + KMnO4 + H2SO4 -> KHSO4 + Fe2(SO4)3 + MnSO4 + HNO3 + CO2 + H2O',
                'none', [10, 122, 299], [162, 5, 122, 60, 60, 188], [],
            ],
            ['MnO4^- + Fe^2+ -> Mn^2+ + Fe^3+', 'acidic', [1, 5], [1, 5], ['proton' => 8, 'water' => -4]],
            ['Cr2O7^2- + C2H5OH -> Cr^3+ + CO2', 'acidic', [2, 1], [4, 2], ['proton' => 16, 'water' => -11]],
            ['MnO4^- + I^- -> MnO2 + I2', 'basic', [2, 6], [2, 3], ['hydroxide' => -8, 'water' => 4]],
            ['Cl2 -> Cl^- + ClO3^-', 'basic', [3], [5, 1], ['hydroxide' => 6, 'water' => -3]],
            ['MnO4^- + e^- -> Mn^2+', 'acidic', [1, 5], [1], ['proton' => 8, 'water' => -4]],
            ['Fe^2+ + Ce^4+ -> Fe^3+ + Ce^3+', 'acidic', [1, 1], [1, 1], ['proton' => 0, 'water' => 0]],
            ['MnO4^- + Fe^2+ + H^+ -> Mn^2+ + Fe^3+', 'acidic', [1, 5, 8], [1, 5], ['water' => -4]],
        ];
        foreach ($cases as [$text, $medium, $left, $right, $either]) {
            $this->assertSame(
                ['left' => $left, 'right' => $right, 'either' => $either],
                reaction::parse($text, $medium)->balance(),
                $text
            );
        }
    }

    public function test_equations_without_a_single_solution(): void {
        $wrong = [
            'H2 + O2' => 'arrow',
            'H2 -> H2 -> H2' => 'arrow',
            '-> H2' => 'arrow',
            'H2+O2 -> H2O' => 'formula',
            '2 H2 + O2 -> H2O' => 'coefficient',
            'H2 + O2 -> NaCl' => 'impossible',
            'Fe^2+ -> Fe^3+' => 'impossible',
            'H2 + O2 + H2O ->  H2O2' => 'ambiguous',
            'C + O2 -> CO + CO2' => 'ambiguous',
            'C -> O2 + CO2' => 'impossible',
            implode(' + ', array_fill(0, 21, 'H2')) . ' -> H2' => 'toolarge',
        ];
        foreach ($wrong as $text => $reason) {
            try {
                reaction::parse($text)->balance();
                $this->fail($text);
            } catch (equation_exception $e) {
                $this->assertSame('errorequation' . $reason, $e->errorcode, $text);
            }
        }
    }

    public function test_solutions_of_random_systems(): void {
        mt_srand(3);
        for ($i = 0; $i < 200; $i++) {
            $size = mt_rand(2, 7);
            $solution = balancer::reduce(array_map(static fn(): int => mt_rand(1, 12), range(1, $size)));
            // Each row fixes the last unknown, so that the solution fits.
            $rows = [];
            for ($row = 0; $row < $size + 1; $row++) {
                $values = array_map(static fn(): int => $solution[$size - 1] * mt_rand(-4, 4), range(1, $size - 1));
                $sum = array_sum(array_map(static fn(int $a, int $b): int => $a * $b, $values, array_slice($solution, 0, -1)));
                $rows[] = [...$values, intdiv(-$sum, $solution[$size - 1])];
            }
            try {
                $found = balancer::solve($rows);
            } catch (equation_exception $e) {
                $this->assertSame('errorequationambiguous', $e->errorcode);
                continue;
            }
            $this->assertSame($solution, $found[0] < 0 ? array_map(static fn(int $value): int => -$value, $found) : $found);
        }
    }

    public function test_numbers_that_become_too_large(): void {
        $this->expectException(equation_exception::class);
        $large = PHP_INT_MAX - 1;
        balancer::solve([[$large, 3, 5], [7, $large, 11]]);
    }
}
