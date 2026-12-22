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

namespace qtype_unichem\local\complex;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(crystal_field::class)]
/**
 * Tests for d electrons in crystal fields.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\complex\crystal_field
 */
final class crystal_field_test extends \basic_testcase {
    public function test_number_of_electrons(): void {
        $ions = [
            [22, 4, 0], [24, 3, 3], [25, 2, 5], [26, 2, 6], [27, 3, 6], [28, 0, 10], [29, 2, 9], [30, 2, 10], [42, 0, 6],
            [46, 2, 8], [78, 2, 8], [77, 1, 8], [71, 3, 0], [13, 3, null], [57, 3, null], [21, 4, null], [30, 1, null],
        ];
        foreach ($ions as [$number, $state, $electrons]) {
            $this->assertSame($electrons, crystal_field::count_electrons($number, $state), "$number $state");
        }
    }

    public function test_filling(): void {
        // Geometry, d electrons, then unpaired electrons and energy with high and with low spin.
        $known = [
            ['octahedral', 3, 3, -1.2, 3, -1.2], ['octahedral', 4, 4, -0.6, 2, -1.6], ['octahedral', 5, 5, 0.0, 1, -2.0],
            ['octahedral', 6, 4, -0.4, 0, -2.4], ['octahedral', 7, 3, -0.8, 1, -1.8], ['octahedral', 8, 2, -1.2, 2, -1.2],
            ['octahedral', 10, 0, 0.0, 0, 0.0], ['tetrahedral', 7, 3, -1.2, 3, -1.2], ['tetrahedral', 6, 4, -0.6, 2, -1.6],
            ['square_planar', 8, 2, -1.456, 0, -2.456],
        ];
        foreach ($known as [$geometry, $electrons, $highunpaired, $highenergy, $lowunpaired, $lowenergy]) {
            $field = new crystal_field(geometry::from($geometry), $electrons);
            [$high, $low] = [$field->fill(true), $field->fill(false)];
            $message = "$geometry $electrons";
            $this->assertSame([$electrons, $electrons], [array_sum($high), array_sum($low)], $message);
            $unpaired = [crystal_field::count_unpaired($high), crystal_field::count_unpaired($low)];
            $this->assertSame([$highunpaired, $lowunpaired], $unpaired, $message);
            $this->assertSame([$highenergy, $lowenergy], [$field->get_energy($high), $field->get_energy($low)], $message);
            $this->assertSame($high !== $low, $field->has_spin_states(), $message);
        }
        foreach (crystal_field::get_geometries() as $geometry) {
            $field = new crystal_field(geometry::from($geometry), 10);
            $this->assertEqualsWithDelta(0, $field->get_energy($field->fill(true)), 0.003, $geometry);
        }
        $this->assertEqualsWithDelta(3.873, crystal_field::get_moment(['xy' => 1, 'xz' => 1, 'yz' => 1, 'z2' => 2]), 0.001);
    }
}
