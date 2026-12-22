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

#[CoversClass(smiles_parser::class)]
#[CoversClass(mol_parser::class)]
#[CoversClass(stereo_reader::class)]
#[CoversClass(molecule_builder::class)]
#[CoversClass(molecule_exception::class)]
#[CoversClass(molecule::class)]
#[CoversClass(element::class)]
#[CoversClass(valence::class)]
/**
 * Tests for reading molecules.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\smiles_parser
 * @covers     \qtype_unichem\local\molecule\mol_parser
 * @covers     \qtype_unichem\local\molecule\stereo_reader
 * @covers     \qtype_unichem\local\molecule\molecule_builder
 * @covers     \qtype_unichem\local\molecule\molecule_exception
 * @covers     \qtype_unichem\local\molecule\molecule
 * @covers     \qtype_unichem\local\molecule\element
 * @covers     \qtype_unichem\local\molecule\valence
 */
final class parsers_test extends \basic_testcase {
    /**
     * Write a MOL file.
     *
     * @param array[] $atoms Symbol, x, y and optionally z, charge code and valence.
     * @param array[] $bonds First atom, second atom, order and optionally stereo code; atoms count from 1.
     * @param string[] $properties Property lines.
     * @return string
     */
    private static function make_mol(array $atoms, array $bonds, array $properties = []): string {
        $lines = ['', '  test', '', sprintf('%3d%3d  0  0  0  0  0  0  0  0999 V2000', count($atoms), count($bonds))];
        foreach ($atoms as $atom) {
            [$symbol, $x, $y, $z, $charge, $valence] = $atom + [3 => 0, 4 => 0, 5 => 0];
            $lines[] = sprintf('%10.4F%10.4F%10.4F %-3s 0%3d  0  0  0%3d  0  0', $x, $y, $z, $symbol, $charge, $valence);
        }
        foreach ($bonds as $bond) {
            $lines[] = vsprintf('%3d%3d%3d%3d', $bond + [3 => 0]);
        }
        return implode("\n", [...$lines, ...$properties, 'M  END', '']);
    }

    /**
     * Check that a MOL file and SMILES give the same molecule.
     *
     * @param string $smiles SMILES.
     * @param string $mol MOL file.
     */
    private function assert_same_molecule(string $smiles, string $mol): void {
        $this->assertSame(
            canonicalizer::canonicalise(smiles_parser::parse($smiles))->smiles,
            canonicalizer::canonicalise(mol_parser::parse($mol))->smiles
        );
    }

    public function test_formula(): void {
        $cases = [
            'CCO' => 'C2H6O', 'c1ccncc1' => 'C5H5N', 'c1cc[nH]c1' => 'C4H5N', 'O' => 'H2O', '[NH4+]' => 'H4N^+',
            'CS(=O)(=O)O' => 'CH4O3S', 'OP(=O)(O)O' => 'H3O4P', '[O-]S(=O)(=O)[O-]' => 'O4S^2-', '[H][H]' => 'H2',
            'BrCCl' => 'CH2BrCl', '[Fe+2]' => 'Fe^2+', '[Fe++]' => 'Fe^2+', 'CN(=O)=O' => 'CH3NO2', '[H+]' => 'H^+',
            'c1ccc2ccccc2c1' => 'C10H8', '[CH3]' => 'CH3', '[2H]O[2H]' => 'H2O', 'c1cc[se]c1' => 'C4H4Se', 'B' => 'BH3',
            'C[Si](C)(C)C' => 'C4H12Si', 'OCl(=O)(=O)=O' => 'ClHO4', '[CH4:3]' => 'CH4', 'F[P-](F)(F)(F)(F)F' => 'F6P^-',
        ];
        foreach ($cases as $smiles => $formula) {
            $this->assertSame($formula, smiles_parser::parse($smiles)->get_formula(), $smiles);
        }
    }

    public function test_smiles_that_cannot_be_read(): void {
        $cases = [
            '' => 'empty', ' ' => 'empty', 'C(' => 'syntax', 'C)' => 'syntax', '(C)' => 'syntax', 'C(C' => 'syntax',
            'C=' => 'syntax', '=C' => 'syntax', 'C==C' => 'syntax', 'C.' => 'syntax', '.C' => 'syntax', 'C1CC' => 'ring',
            '1CC1' => 'syntax',
            'C11' => 'bond', 'C12CC12' => 'bond', 'CX' => 'syntax', '[Xx]' => 'element', '[C' => 'syntax', '[]' => 'syntax',
            'C*' => 'syntax', 'C$C' => 'syntax', 'CC>>CO' => 'syntax', 'c1ccnc1' => 'aromatic', 'c1cccc1' => 'aromatic',
            'C:C' => 'aromatic', 'F/C(\\Cl)=C/F' => 'stereo', 'CC=[C@]=CC' => 'stereo',
            '[C@SP1](F)(Cl)(Br)I' => 'syntax',
            'C/1CC/1' => 'syntax', "C\nC" => 'syntax', 'é' => 'syntax',
        ];
        $cases[str_repeat('C', molecule::MAX_ATOMS + 1)] = 'toolarge';
        $cases[str_repeat('C', smiles_parser::MAX_LENGTH + 1)] = 'toolong';
        foreach ($cases as $smiles => $reason) {
            try {
                smiles_parser::parse((string)$smiles);
                $this->fail("$smiles was read");
            } catch (molecule_exception $e) {
                $this->assertSame('errormolecule' . $reason, $e->errorcode, (string)$smiles);
                $this->assertStringNotContainsString('[[', $e->getMessage());
            }
        }
    }

    public function test_valences(): void {
        $cases = [
            'CC(C)(C)(C)C' => [1 => valence::EXCEEDED], 'C[CH2]' => [1 => valence::OPEN], 'C[N+](C)(C)C' => [],
            'C[NH3]' => [1 => valence::EXCEEDED], 'C[OH2+]' => [], 'C[O-]' => [], '[O-][Cl+3]([O-])([O-])[O-]' => [],
            'FS(F)(F)(F)(F)F' => [], '[I-](I)I' => [], 'F[B-](F)(F)F' => [], 'FB(F)(F)F' => [1 => valence::EXCEEDED],
            'Cl[Pt](Cl)(N)N' => [], '[Na+].[Cl-]' => [], 'C[CH+]C' => [], 'C[CH2-]' => [], 'C[OH2]' => [1 => valence::EXCEEDED],
            '[AlH4-]' => [], 'C[Mg]Br' => [], 'F[Xe]F' => [],
        ];
        foreach ($cases as $smiles => $expected) {
            $this->assertSame($expected, valence::check(smiles_parser::parse($smiles)), $smiles);
        }
    }

    public function test_wedges(): void {
        // N, COOH and CH3 clockwise with the hydrogen atom behind: (R)-alanine.
        $atoms = [['C', 0, 0], ['N', 0, 1], ['C', 0.87, -0.5], ['C', -0.87, -0.5], ['O', 0.87, -1.5], ['O', 1.73, 0]];
        $rest = [[1, 3, 1], [1, 4, 1], [3, 5, 2], [3, 6, 1]];
        $this->assert_same_molecule('N[C@H](C)C(=O)O', self::make_mol($atoms, [[1, 2, 1, 1], ...$rest]));
        $this->assert_same_molecule('N[C@@H](C)C(=O)O', self::make_mol($atoms, [[1, 2, 1, 6], ...$rest]));
        $this->assert_same_molecule('NC(C)C(=O)O', self::make_mol($atoms, [[1, 2, 1], ...$rest]));
        $this->assert_same_molecule('NC(C)C(=O)O', self::make_mol($atoms, [[1, 2, 1, 4], ...$rest]));
        // The wide end says nothing.
        $this->assert_same_molecule('NC(C)C(=O)O', self::make_mol($atoms, [[2, 1, 1, 1], ...$rest]));
        // The same with the hydrogen atom drawn, on a dashed bond.
        $atoms[] = ['H', 0.3, -0.9];
        $this->assert_same_molecule('N[C@H](C)C(=O)O', self::make_mol($atoms, [[1, 2, 1], ...$rest, [1, 7, 1, 6]]));
    }

    public function test_coordinates_in_space(): void {
        $atoms = [['C', 0, 0, 0], ['F', 0, 0, 1], ['Cl', 1, 0, -0.3], ['Br', -0.5, 0.87, -0.3], ['I', -0.5, -0.87, -0.3]];
        $bonds = [[1, 2, 1], [1, 3, 1], [1, 4, 1], [1, 5, 1]];
        // Seen from fluorine: chlorine, bromine and iodine counterclockwise.
        $this->assert_same_molecule('F[C@](Cl)(Br)I', self::make_mol($atoms, $bonds));
    }

    public function test_wedge_without_clear_meaning(): void {
        $atoms = [['C', 0, 0], ['N', 0, 1], ['F', 1, 0], ['Cl', -1, 0]];
        $this->expectException(molecule_exception::class);
        mol_parser::parse(self::make_mol($atoms, [[1, 2, 1, 1], [1, 3, 1], [1, 4, 1]]));
    }

    public function test_double_bonds(): void {
        $trans = [['C', 0, 0], ['C', 1, 0], ['F', -0.5, 0.87], ['Cl', 1.5, -0.87]];
        $cis = [['C', 0, 0], ['C', 1, 0], ['F', -0.5, 0.87], ['Cl', 1.5, 0.87]];
        $bonds = [[1, 2, 2], [1, 3, 1], [2, 4, 1]];
        $this->assert_same_molecule('F/C=C/Cl', self::make_mol($trans, $bonds));
        $this->assert_same_molecule('F/C=C\\Cl', self::make_mol($cis, $bonds));
        $this->assert_same_molecule('FC=CCl', self::make_mol($cis, [[1, 2, 2, 3], [1, 3, 1], [2, 4, 1]]));
        $this->assert_same_molecule('FC=CCl', self::make_mol($cis, [[1, 2, 2], [1, 3, 1, 4], [2, 4, 1]]));
    }

    public function test_charges_isotopes_and_radicals(): void {
        $this->assert_same_molecule('C[NH3+]', self::make_mol([['C', 0, 0], ['N', 1, 0, 0, 3]], [[1, 2, 1]]));
        // Property lines replace the charges of the atom lines.
        $mol = self::make_mol([['C', 0, 0], ['O', 1, 0, 0, 3]], [[1, 2, 1]], ['M  CHG  1   2  -1', 'M  ISO  1   1  13']);
        $this->assert_same_molecule('[13CH3][O-]', $mol);
        $this->assert_same_molecule('C[CH2]', self::make_mol([['C', 0, 0], ['C', 1, 0]], [[1, 2, 1]], ['M  RAD  1   2   2']));
        $this->assert_same_molecule('[2H]O', self::make_mol([['D', 0, 0], ['O', 1, 0]], [[1, 2, 1]]));
        $this->assert_same_molecule('[Na]', self::make_mol([['Na', 0, 0]], []));
        $this->assert_same_molecule('[C]', self::make_mol([['C', 0, 0, 0, 0, 15]], []));
        $this->assert_same_molecule('[SH4]', self::make_mol([['S', 0, 0, 0, 0, 4]], []));
    }

    public function test_aromatic_mol(): void {
        $atoms = array_map(static fn(int $i): array => ['C', cos($i * M_PI / 3), sin($i * M_PI / 3)], range(0, 5));
        $bonds = array_map(static fn(int $i): array => [$i, $i % 6 + 1, 4], range(1, 6));
        $this->assert_same_molecule('c1ccccc1', self::make_mol($atoms, $bonds));
    }

    public function test_mol_that_cannot_be_read(): void {
        $good = self::make_mol([['C', 0, 0], ['O', 1, 0]], [[1, 2, 1]]);
        $cases = [
            'mol' => ['', 'CCO', str_replace('  1  2  1', '  1  5  1', $good), str_replace('  1  2  1', '  1  2  8', $good),
                str_replace('0.0000', '0.00x0', $good), str_replace('M  END', 'M  CHG  1   9   1', $good)],
            'version' => [str_replace('V2000', 'V3000', $good)],
            'element' => [str_replace(' O ', ' R#', $good)],
            'bond' => [str_replace('  1  2  1', '  1  1  1', $good)],
            'toolong' => [str_repeat(' ', mol_parser::MAX_SIZE + 1)],
        ];
        foreach ($cases as $reason => $texts) {
            foreach ($texts as $text) {
                try {
                    mol_parser::parse($text);
                    $this->fail(substr($text, 0, 300));
                } catch (molecule_exception $e) {
                    $this->assertSame('errormolecule' . $reason, $e->errorcode, substr($text, 0, 300));
                }
            }
        }
    }
}
