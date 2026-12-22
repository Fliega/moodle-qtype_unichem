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

namespace qtype_unichem\local\spectrum;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(multiplicity::class)]
/**
 * Tests for the splitting of proton signals.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\spectrum\multiplicity
 */
final class multiplicity_test extends \basic_testcase {
    public function test_codes(): void {
        $codes = [
            't' => 't', 'Quartet' => 'q', 'heptet' => 'sept', 'br s' => 'br s', 'broad' => 'br s', 'br. d' => 'br d',
            'ddt' => 'ddt',
        ];
        foreach ($codes as $text => $code) {
            $this->assertSame($code, multiplicity::parse($text)?->code, $text);
        }
        foreach (['', 'x', 'ds', 'ddddd', "dd\ns"] as $text) {
            $this->assertNull(multiplicity::parse($text), $text);
        }
        $this->assertSame([0, 1, 2, 0], array_map(
            static fn(string $code): int => multiplicity::parse($code)->count_couplings(),
            ['s', 'q', 'dt', 'm']
        ));
    }

    public function test_lines(): void {
        $this->assertSame([[0.0, 1.0]], multiplicity::parse('s')->get_lines([]));
        $quartet = multiplicity::parse('q')->get_lines([8.0]);
        $this->assertSame([-12.0, -4.0, 4.0, 12.0], array_column($quartet, 0));
        $this->assertSame([0.125, 0.375, 0.375, 0.125], array_column($quartet, 1));
        $lines = multiplicity::parse('dd')->get_lines([10.0, 2.0]);
        $this->assertSame([-6.0, -4.0, 4.0, 6.0], array_column($lines, 0));
        // Two equal couplings give a triplet.
        $this->assertCount(3, multiplicity::parse('dd')->get_lines([7.0, 7.0]));
        foreach (['m', 'non', 'dddd'] as $code) {
            $this->assertEqualsWithDelta(1.0, array_sum(array_column(multiplicity::parse($code)->get_lines([]), 1)), 1e-9);
        }
    }
}
