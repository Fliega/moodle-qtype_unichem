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

namespace qtype_unichem\local\molecule;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(lewis_structure::class)]
#[CoversClass(element::class)]
/**
 * Tests for electrons, formal charges and shells.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\lewis_structure
 * @covers     \qtype_unichem\local\molecule\element
 */
final class lewis_structure_test extends \basic_testcase {
    /**
     * Read a structure.
     *
     * @param string $smiles SMILES.
     * @return lewis_structure
     */
    private function read(string $smiles): lewis_structure {
        return lewis_structure::from_molecule(smiles_parser::parse($smiles));
    }

    public function test_electrons_and_shells(): void {
        $cases = [
            // Total, nonbonding electrons by atom, atoms without a full shell.
            'O' => [8, [4], 0],
            'O=C=O' => [16, [4, 0, 4], 0],
            '[O-][N+](=O)[O-]' => [24, [6, 0, 4, 6], 0],
            '[C-]#[O+]' => [10, [2, 2], 0],
            'FB(F)F' => [24, [6, 0, 6, 6], 1],
            '[N]=O' => [11, [3, 4], 1],
            '[NH4+]' => [8, [0], 0],
            '[CH3+]' => [6, [0], 1],
            '[O-]S(=O)(=O)[O-]' => [32, [6, 0, 4, 4, 6], 0],
            'F[Xe]F' => [22, [6, 6, 6], 0],
            '[H][H]' => [2, [0, 0], 0],
        ];
        foreach ($cases as $smiles => [$total, $electrons, $problems]) {
            $structure = $this->read($smiles);
            $this->assertSame($total, $structure->count_electrons(), $smiles);
            $this->assertSame($electrons, $structure->electrons, $smiles);
            $this->assertSame($problems, $structure->count_shell_problems(), $smiles);
            $charges = array_map(static fn(atom $atom): int => $atom->charge, smiles_parser::parse($smiles)->atoms);
            $this->assertSame($charges, $structure->get_charges(), $smiles);
        }
    }

    public function test_equivalent_atoms_do_not_matter(): void {
        $nitrate = smiles_parser::parse('[O-][N+](=O)[O-]');
        $key = $this->read('[O-][N+](=O)[O-]')->get_key();
        $this->assertSame($key, (new lewis_structure($nitrate, [2, 1, 1], [4, 0, 6, 6]))->get_key());
        $this->assertNotSame($key, (new lewis_structure($nitrate, [2, 2, 1], [4, 0, 4, 6]))->get_key());
        // Both ends of cyanate are different, so its resonance structures are too.
        $this->assertNotSame($this->read('[O-]C#N')->get_key(), $this->read('O=C=[N-]')->get_key());
        $this->assertSame($this->read('[O-]C#N')->get_skeleton_key(), $this->read('O=C=[N-]')->get_skeleton_key());
        $this->assertNotSame($this->read('OC#N')->get_skeleton_key(), $this->read('O=C=N')->get_skeleton_key());
    }

    public function test_structures_that_cannot_be_written(): void {
        foreach (['[Fe]' => 'errormoleculemaingroup', '[CH5]' => 'errormoleculeelectrons'] as $smiles => $error) {
            try {
                $this->read($smiles);
                $this->fail($smiles);
            } catch (molecule_exception $e) {
                $this->assertSame($error, $e->errorcode);
            }
        }
    }

    public function test_valence_electrons(): void {
        $cases = [1 => 1, 2 => 2, 3 => 1, 5 => 3, 8 => 6, 10 => 8, 17 => 7, 20 => 2, 21 => null, 30 => null, 31 => 3, 53 => 7,
            57 => null, 82 => 4, 86 => 8, 92 => null];
        foreach ($cases as $number => $electrons) {
            $this->assertSame($electrons, element::get_valence_electrons($number), (string)$number);
        }
    }
}
