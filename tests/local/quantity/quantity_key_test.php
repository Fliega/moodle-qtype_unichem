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

#[CoversClass(quantity_key::class)]
#[CoversClass(outcome::class)]
/**
 * Tests for comparing answers with the key.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\quantity\quantity_key
 * @covers     \qtype_unichem\local\quantity\outcome
 */
final class quantity_key_test extends \basic_testcase {
    public function test_unit_given_by_the_student(): void {
        $key = new quantity_key(0.00212, 'M', false, 0.02, null, 3);
        $cases = [
            '0.00212 M' => outcome::CORRECT,
            '2.12 mM' => outcome::CORRECT,
            '0.00211 mol/L' => outcome::CORRECT,
            '0.0021 M' => outcome::SIGFIGS,
            '0.00220 M' => outcome::INCORRECT,
            '0.00212' => outcome::MISSINGUNIT,
            '0.00212 J' => outcome::WRONGUNIT,
            '0.00212 xyz' => outcome::WRONGUNIT,
            'x' => outcome::UNREADABLE,
            ' ' => outcome::BLANK,
        ];
        foreach ($cases as $answer => $expected) {
            $this->assertSame($expected, $key->check($answer), $answer);
        }
    }

    public function test_unit_shown(): void {
        $key = new quantity_key(-0.00212, 'M', true, 0.02);
        $this->assertSame(outcome::CORRECT, $key->check('-0.0021'));
        $this->assertSame(outcome::CORRECT, $key->check('-2.1 mM'));
        $this->assertSame(outcome::INCORRECT, $key->check('0.00212'));
    }

    public function test_tolerance(): void {
        // The limit itself is inside, although 0.1 cannot be stored exactly.
        $this->assertSame(outcome::CORRECT, (new quantity_key(1.0, '', false, 0.1))->check('1.1'));
        $this->assertSame(outcome::INCORRECT, (new quantity_key(1.0, '', false, 0.1))->check('1.11'));
        $this->assertSame(outcome::CORRECT, (new quantity_key(2.68, 'pH', false, 0.5, 0.02, 2))->check('2.70'));
        $this->assertSame(outcome::INCORRECT, (new quantity_key(2.68, 'pH', false, 0.5, 0.02, 2))->check('2.71'));
        $this->assertSame(outcome::CORRECT, (new quantity_key(0.0, '', false, 0.02))->check('0'));
        $this->assertSame(outcome::INCORRECT, (new quantity_key(0.0, '', false, 0.02))->check('0.001'));
        $this->assertSame(outcome::CORRECT, (new quantity_key(0.0, '', false, 0.02, 0.01))->check('0.001'));
    }

    public function test_nothing_is_close_to_values_that_are_too_large(): void {
        foreach (['777', '-777', '0', '1.7e308'] as $answer) {
            foreach ([INF, -INF, NAN] as $value) {
                $this->assertSame(outcome::INCORRECT, (new quantity_key($value, 'kJ', true, 0.05))->check($answer));
                $this->assertSame(outcome::INCORRECT, (new quantity_key($value, 'kJ', true, 0.0, 5.0))->check($answer));
            }
            $this->assertSame(outcome::INCORRECT, (new quantity_key(5.0, 'kJ', true, 0.0, INF))->check($answer));
        }
        // An answer that becomes too large in the unit of the key.
        $this->assertSame(outcome::INCORRECT, (new quantity_key(5.0, 'J', true, 0.05))->check('1.7e308 kJ'));
        $this->assertSame(outcome::CORRECT, (new quantity_key(1e300, 'kJ', true, 0.05))->check('1.01e300'));
    }
}
