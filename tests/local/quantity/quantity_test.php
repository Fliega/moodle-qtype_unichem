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

namespace qtype_unichem\local\quantity;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(quantity::class)]
/**
 * Tests for reading numbers with units.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\quantity\quantity
 */
final class quantity_test extends \basic_testcase {
    public function test_parse(): void {
        $cases = [
            ['0.250 M', 0.25, '0.250', 'M'],
            ['  4.50kJ/mol ', 4.5, '4.50', 'kJ/mol'],
            ['-.5', -0.5, '-.5', ''],
            ['+3.', 3.0, '+3.', ''],
            ['2.1e-3 mol', 0.0021, '2.1', 'mol'],
            ['2.1E3', 2100.0, '2.1', ''],
            ['5 eV', 5.0, '5', 'eV'],
            ['5eV', 5.0, '5', 'eV'],
            ['2.1 x 10^-3 M', 0.0021, '2.1', 'M'],
            ['2.1×10⁻³ mol·L⁻¹', 0.0021, '2.1', 'mol·L-1'],
            ['2.1*10^(-3)', 0.0021, '2.1', ''],
            ["\u{2212}0.00211", -0.00211, '-0.00211', ''],
            ['0,25 M', 0.25, '0.25', 'M'],
            ['0,250', 0.25, '0.250', ''],
            ['12,5 %', 12.5, '12.5', '%'],
            ['5 °C', 5.0, '5', '°C'],
            ['0.0035 1/s', 0.0035, '0.0035', '1/s'],
            ['12 1 / min', 12.0, '12', '1 / min'],
        ];
        foreach ($cases as [$text, $value, $mantissa, $unit]) {
            $quantity = quantity::parse($text);
            $this->assertNotNull($quantity, $text);
            $this->assertEqualsWithDelta($value, $quantity->value, 1e-12, $text);
            $this->assertSame($mantissa, $quantity->mantissa, $text);
            $this->assertSame($unit, $quantity->unit, $text);
        }
    }

    public function test_parse_refuses_what_is_unclear(): void {
        foreach (['', 'abc', 'M 5', '1,000', '1,234.5', '1.2.3', '1 000', '1e999', '--5', str_repeat('1', 101)] as $text) {
            $this->assertNull(quantity::parse($text), $text);
        }
    }

    public function test_significant_figures(): void {
        $cases = [
            ['0.00212', 3, true], ['2.12e-3', 3, true], ['0.0021', 3, false], ['0.002120', 3, false], ['4.50', 3, true],
            ['100', 1, true], ['100', 3, true], ['100', 4, false], ['100.', 3, true], ['100.', 1, false], ['0', 3, true],
            ['1050', 2, false], ['1050', 3, true],
        ];
        foreach ($cases as [$text, $wanted, $expected]) {
            $this->assertSame($expected, quantity::parse($text)->has_significant_figures($wanted), "$text $wanted");
        }
        $this->assertTrue(quantity::parse('0.0021')->has_significant_figures(3, 1));
        $this->assertTrue(quantity::parse('12.68')->has_significant_figures(2, 0, true));
        $this->assertFalse(quantity::parse('2.7')->has_significant_figures(2, 0, true));
        $this->assertFalse(quantity::parse('3')->has_significant_figures(2, 0, true));
    }
}
