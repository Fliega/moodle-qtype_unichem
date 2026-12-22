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

#[CoversClass(resonance::class)]
/**
 * Tests for finding resonance structures.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\resonance
 */
final class resonance_test extends \basic_testcase {
    public function test_structures(): void {
        $expected = [
            'CC(=O)[O-]' => ['CC(=O)[O-]'], 'CC=C[CH2+]' => ['CC=C[CH2+]', 'C[CH+]C=C'], 'CC=C[CH2]' => ['CC=C[CH2]', 'C[CH]C=C'],
            'CC(=O)N' => ['CC(=O)N', 'CC([O-])=[NH2+]'], 'CO[CH2+]' => ['CO[CH2+]', 'C[O+]=C'],
            'C[O+]=C' => ['CO[CH2+]', 'C[O+]=C'],
            '[O-]C#N' => ['[O-]C#N', 'O=C=[N-]'], 'CN=[N+]=[N-]' => ['CN=[N+]=[N-]', 'C[N-][N+]#N'],
            'CC(C)=O' => ['CC(C)=O'], 'c1ccccc1' => ['c1ccccc1'], 'CCO' => ['CCO'], '[NH4+]' => ['[NH4+]'],
        ];
        $describe = static fn(molecule $molecule): string => canonicalizer::canonicalise($molecule)->key;
        foreach ($expected as $smiles => $structures) {
            $found = array_values(array_unique(array_map($describe, resonance::get_forms(smiles_parser::parse($smiles)))));
            $wanted = array_map(static fn(string $one): string => $describe(smiles_parser::parse($one)), $structures);
            sort($found);
            sort($wanted);
            $this->assertSame($wanted, $found, $smiles);
        }
    }

    public function test_large_molecules_stay_fast(): void {
        $forms = resonance::get_forms(smiles_parser::parse('Nc1ccc2cc3cc4ccccc4cc3cc2c1'));
        $this->assertLessThanOrEqual(100, count($forms));
        $this->assertGreaterThan(5, count($forms));
    }
}
