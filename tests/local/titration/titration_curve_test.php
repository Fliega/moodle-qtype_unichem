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

namespace qtype_unichem\local\titration;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(acid_base_curve::class)]
#[CoversClass(redox_curve::class)]
/**
 * Tests for calculated titration curves.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\titration\acid_base_curve
 * @covers     \qtype_unichem\local\titration\redox_curve
 */
final class titration_curve_test extends \basic_testcase {
    public function test_acids(): void {
        $weak = new acid_base_curve(true, [4.76], 0.1, 25.0, 0.1);
        $this->assertSame([25.0, 12.5, 1], [$weak->get_equivalence(1), $weak->get_equivalence(0.5), $weak->count_equivalences()]);
        foreach ([[0.0, 2.88], [12.5, 4.76], [25.0, 8.73], [50.0, 12.52]] as [$volume, $ph]) {
            $this->assertEqualsWithDelta($ph, $weak->get_value($volume), 0.006, "$volume mL");
        }
        $strong = new acid_base_curve(true, [], 0.1, 25.0, 0.1);
        $this->assertEqualsWithDelta(1.0, $strong->get_value(0), 0.001);
        $this->assertEqualsWithDelta(7.0, $strong->get_value(25), 0.001);
        $phosphoric = new acid_base_curve(true, [2.15, 7.20, 12.35], 0.1, 20.0, 0.1);
        $this->assertSame(3, $phosphoric->count_equivalences());
        $this->assertEqualsWithDelta(40.0, $phosphoric->get_equivalence(2), 1e-9);
        $this->assertEqualsWithDelta(30.0, $phosphoric->get_equivalence(1.5), 1e-9);
        $this->assertEqualsWithDelta(7.20, $phosphoric->get_value(30), 0.02);
        $this->assertEqualsWithDelta(9.6, $phosphoric->get_value(40), 0.2);
    }

    public function test_bases(): void {
        $ammonia = new acid_base_curve(false, [9.25], 0.1, 25.0, 0.1);
        foreach ([[0.0, 11.12], [12.5, 9.25], [25.0, 5.28], [50.0, 1.48]] as [$volume, $ph]) {
            $this->assertEqualsWithDelta($ph, $ammonia->get_value($volume), 0.006, "$volume mL");
        }
        $this->assertEqualsWithDelta(13.0, (new acid_base_curve(false, [], 0.1, 25.0, 0.1))->get_value(0), 0.001);
    }

    public function test_redox(): void {
        $cerium = new redox_curve([0.68, 1.44], [1, 1], 0.1, 25.0, 0.1);
        $this->assertSame([25.0, 0.25, 'V'], [$cerium->get_equivalence(1), $cerium->get_first_volume(), $cerium->get_unit()]);
        $this->assertEqualsWithDelta(0.68, $cerium->get_value(12.5), 0.001);
        $this->assertEqualsWithDelta(1.06, $cerium->get_value(25), 0.001);
        $this->assertEqualsWithDelta(1.44, $cerium->get_value(50), 0.001);
        $this->assertSame([0.0, 2.0], $cerium->get_range());
        $permanganate = new redox_curve([0.68, 1.51], [1, 5], 0.1, 25.0, 0.02);
        $this->assertEqualsWithDelta(25.0, $permanganate->get_equivalence(1), 1e-9);
        $this->assertEqualsWithDelta((0.68 + 5 * 1.51) / 6, $permanganate->get_value(25), 0.001);
        // A titrant that reduces the analyte makes the potential fall.
        $reduction = new redox_curve([1.44, 0.68], [1, 1], 0.1, 25.0, 0.1);
        $this->assertEqualsWithDelta(1.44, $reduction->get_value(12.5), 0.001);
        $this->assertEqualsWithDelta(1.06, $reduction->get_value(25), 0.001);
        $this->assertLessThan(0.7, $reduction->get_value(50));
    }
}
