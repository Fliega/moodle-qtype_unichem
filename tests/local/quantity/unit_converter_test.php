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

#[CoversClass(unit_converter::class)]
#[CoversClass(unit_parser::class)]
#[CoversClass(unit::class)]
/**
 * Tests for units.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\quantity\unit_converter
 * @covers     \qtype_unichem\local\quantity\unit_parser
 * @covers     \qtype_unichem\local\quantity\unit
 */
final class unit_converter_test extends \basic_testcase {
    public function test_convert(): void {
        $cases = [
            [1500, 'J', 'kJ', 1.5],
            [250, 'mL', 'L', 0.25],
            [250, 'cm3', 'L', 0.25],
            [1, 'dm^3', 'l', 1],
            [2.5, 'mM', 'mol/L', 0.0025],
            [2.5, 'mol·L-1', 'M', 2.5],
            [2.5, 'mol dm-3', 'M', 2.5],
            [1, 'kcal/mol', 'kJ mol^-1', 4.184],
            [8.314, 'J mol-1 K-1', 'J/(mol K)', 8.314],
            [8.314, 'J/mol/K', 'J/mol K', 8.314],
            [8.314, 'kPa L mol^(-1) K^(-1)', 'J/(mol*K)', 8.314],
            [760, 'mmHg', 'atm', 1.0000001],
            [760, 'torr', 'atm', 1],
            [25, '°C', 'K', 298.15],
            [298.15, 'K', 'degC', 25],
            [5, 'min', 's', 300],
            [1, 'h', 'min', 60],
            [3, '1/s', 's-1', 3],
            [2, 'L/(mol s)', 'M-1 s-1', 2],
            [500, 'nm', 'pm', 500000],
            [5, 'µg', 'ng', 5000],
            [5, "\u{03BC}g", 'ug', 5],
            [1, 'V', 'J/C', 1],
            [50, '%', '', 0.5],
            [1, '(mol/L)^2', 'M2', 1],
            [2.68, '', 'pH', 2.68],
        ];
        foreach ($cases as [$value, $from, $to, $expected]) {
            $actual = unit_converter::convert((float)$value, $from, $to);
            $this->assertNotNull($actual, "$from to $to");
            $this->assertEqualsWithDelta($expected, $actual, 1e-6 * abs($expected), "$from to $to");
        }
    }

    public function test_units_that_do_not_fit(): void {
        $cases = [
            ['J', 'M'], ['', 'M'], ['kJ', 'kJ/mol'], ['m', 'M'], ['pOH', 'pH'], ['pH', ''], ['°C', 'J'], ['foo', 'M'],
        ];
        foreach ($cases as [$from, $to]) {
            $this->assertNull(unit_converter::convert(1.0, $from, $to), "$from to $to");
        }
    }

    public function test_unknown_units(): void {
        foreach (['foo', 'kmin', 'mol/', '/', 'J/(mol K', 'mol)', 'mol^', 'm99', 'KJ', '5', '<b>', str_repeat('m ', 40)] as $unit) {
            $this->assertFalse(unit_converter::is_known($unit), $unit);
        }
        foreach (['', 'pH', 'kJ/mol', '%'] as $unit) {
            $this->assertTrue(unit_converter::is_known($unit), $unit);
        }
    }

    public function test_dimensionless(): void {
        foreach (['' => true, 'pKa' => true, '%' => true, 'm/cm' => true, 'M' => false, 'foo' => false] as $unit => $expected) {
            $this->assertSame($expected, unit_converter::is_dimensionless($unit), $unit);
        }
    }
}
