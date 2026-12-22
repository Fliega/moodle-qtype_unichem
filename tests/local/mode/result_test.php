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

#[CoversClass(result::class)]
#[CoversClass(item_result::class)]
/**
 * Tests for adding up the parts of an answer.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\result
 * @covers     \qtype_unichem\local\mode\item_result
 */
final class result_test extends \basic_testcase {
    /**
     * Fraction of an answer.
     *
     * @param array $parts Weight, fraction and whether there was an answer, for each part.
     * @param float $penalty Deduction for wrong answers.
     * @return float
     */
    private function fraction(array $parts, float $penalty = 0.0): float {
        $items = [];
        foreach ($parts as $i => [$weight, $fraction, $answered]) {
            $items["p$i"] = new item_result("p$i", '', $weight, $fraction, $answered, '', '');
        }
        return (new result($items, $penalty))->fraction();
    }

    public function test_fraction(): void {
        $this->assertSame(1.0, $this->fraction([[0.1, 1, true], [0.2, 1, true], [0.7, 1, true]]));
        $this->assertSame(0.75, $this->fraction([[3, 1, true], [1, 0, true]]));
        $this->assertSame(0.5, $this->fraction([[3, 1, true], [1, 0, true]], 1.0));
        $this->assertSame(0.75, $this->fraction([[3, 1, true], [1, 0, false]], 1.0));
        $this->assertSame(0.0, $this->fraction([[1, 1, true], [3, 0, true]], 1.0));
        $this->assertSame(0.0, $this->fraction([]));
    }
}
