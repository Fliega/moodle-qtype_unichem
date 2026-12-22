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

#[CoversClass(coefficient::class)]
/**
 * Tests for reading coefficients.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\equation\coefficient
 */
final class coefficient_test extends \basic_testcase {
    public function test_parse(): void {
        $cases = [
            '2' => [2, 1], ' 10 ' => [10, 1], '0' => [0, 1], '1/2' => [1, 2], '6 / 4' => [3, 2], '0.5' => [1, 2], '2,5' => [5, 2],
            '.25' => [1, 4], '1.0' => [1, 1], '' => null, '-1' => null, '1/0' => null, '1/13' => null, '12345' => null,
            '1.234' => null, 'x' => null, '1e2' => null, "2\n3" => null,
        ];
        foreach ($cases as $text => $expected) {
            $this->assertSame($expected, coefficient::parse((string)$text), (string)$text);
        }
    }

    public function test_align(): void {
        $this->assertSame([[6, 3, 4], 6], coefficient::align([[1, 1], [1, 2], [2, 3]]));
        $this->assertSame([[2, 0], 1], coefficient::align([[2, 1], [0, 1]]));
    }
}
