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
use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\drawing_maker;

#[CoversClass(atom_picker::class)]
/**
 * Tests for comparing atoms up to the symmetry of a structure.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\spectrum\atom_picker
 */
final class atom_picker_test extends \basic_testcase {
    /**
     * Atoms of a structure.
     *
     * @param string $smiles Structure.
     * @return atom_picker
     */
    private function make(string $smiles): atom_picker {
        return new atom_picker(drawing_maker::read($smiles));
    }

    public function test_lists_of_atoms(): void {
        $picker = $this->make('CC(=O)Cl');
        foreach (['C2, O3', '2 3', 'o3;c2', "C2\u{2013}O3", 'C2=O3', 'C2,C2,O3,', 'C2/O3'] as $text) {
            $this->assertSame([2, 3], $picker->parse($text), $text);
        }
        $this->assertSame([1, 4], $picker->parse('H1 Cl4'));
        foreach (['', ',', 'C3', 'C0', 'C5', 'C', '2.3', 'CH3', '-', "\xff"] as $text) {
            $this->assertNull($picker->parse($text), $text);
        }
        $this->assertSame('C2, Cl4', $picker->write([2, 4]));
    }

    public function test_atoms_that_count_one_by_one(): void {
        $toluene = $this->make('Cc1ccccc1');
        $this->assertSame(1.0, $toluene->compare_each([3], [7]));
        $this->assertSame(1.0, $toluene->compare_each([3, 7], [3]));
        $this->assertSame(0.0, $toluene->compare_each([3], [4]));
        $this->assertSame(0.5, $toluene->compare_each([3, 4], [7]));
        $this->assertSame(0.2, $toluene->compare_each([1], [1, 2, 3, 4, 5, 6, 7]));
    }

    public function test_atoms_that_count_together(): void {
        $ether = $this->make('CCOCC');
        $this->assertSame($ether->describe([2, 3]), $ether->describe([4, 3]));
        $this->assertSame($ether->describe([1, 2]), $ether->describe([5, 4]));
        // One atom of each kind, but not the same bond.
        $this->assertNotSame($ether->describe([1, 2]), $ether->describe([1, 4]));
        $this->assertNotSame($ether->describe([1, 2]), $ether->describe([1]));
    }

    public function test_stereochemistry(): void {
        // The halves of the meso form are mirror images, those of the other form are turned into each other.
        foreach (['C[C@H](Br)[C@H](Br)C', 'C[C@H](Br)[C@@H](Br)C'] as $smiles) {
            $this->assertSame(1.0, $this->make($smiles)->compare_each([2], [4]), $smiles);
        }
        // The methyl groups of an isopropylidene group differ if the other end has two different groups.
        $this->assertSame(0.0, $this->make('CC=C(/C)Cl')->compare_each([1], [4]));
    }

    public function test_drawn_hydrogen_stands_for_its_neighbour(): void {
        $picker = new atom_picker(drawing::from_data([
            'atoms' => [
                ['id' => 'a', 'element' => 'O', 'x' => 0, 'y' => 0], ['id' => 'b', 'element' => 'H', 'x' => 40, 'y' => 0],
                ['id' => 'c', 'element' => 'C', 'x' => 0, 'y' => 40],
            ],
            'bonds' => [['from' => 'a', 'to' => 'b'], ['from' => 'a', 'to' => 'c']],
        ]));
        $this->assertSame([2], $picker->parse('H2'));
        $this->assertSame(1.0, $picker->compare_each([1], [2]));
        $this->assertSame(0.0, $picker->compare_each([1], [3]));
    }
}
