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

#[CoversClass(canonicalizer::class)]
#[CoversClass(labelling::class)]
#[CoversClass(aromaticity::class)]
#[CoversClass(smiles_writer::class)]
#[CoversClass(similarity::class)]
#[CoversClass(rings::class)]
#[CoversClass(matching::class)]
#[CoversClass(work_budget::class)]
/**
 * Tests for the canonical form of molecules.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\canonicalizer
 * @covers     \qtype_unichem\local\molecule\labelling
 * @covers     \qtype_unichem\local\molecule\aromaticity
 * @covers     \qtype_unichem\local\molecule\smiles_writer
 * @covers     \qtype_unichem\local\molecule\similarity
 * @covers     \qtype_unichem\local\molecule\rings
 * @covers     \qtype_unichem\local\molecule\matching
 * @covers     \qtype_unichem\local\molecule\work_budget
 */
final class canonicalizer_test extends \basic_testcase {
    /** @var string[] Molecules with different kinds of symmetry, rings and stereochemistry. */
    private const MOLECULES = [
        'butan-2-ol' => 'C[C@H](O)CC',
        'neopentane, larger' => 'C(C(C)(C)C)(C(C)(C)C)(C(C)(C)C)C(C)(C)C',
        'cubane' => 'C12C3C4C1C5C2C3C45',
        'adamantane' => 'C1C2CC3CC1CC(C2)C3',
        'naphthalene' => 'c1ccc2ccccc2c1',
        'azulene' => 'c1ccc2cccc2cc1',
        'biphenylene' => 'c1ccc2c(c1)c1ccccc12',
        'porphine' => 'C1=CC2=CC3=CC=C(N3)C=C4C=CC(=N4)C=C5C=CC(=CC1=N2)N5',
        'caffeine' => 'Cn1cnc2c1c(=O)n(C)c(=O)n2C',
        'morphine' => 'CN1CC[C@]23c4c5ccc(O)c4O[C@H]2[C@@H](O)C=C[C@H]3[C@H]1C5',
        'cholesterol' => 'C[C@H](CCCC(C)C)[C@H]1CC[C@@H]2[C@@]1(CC[C@H]3[C@H]2CC=C4[C@@]3(CC[C@@H](C4)O)C)C',
        'glucose' => 'OC[C@H]1O[C@@H](O)[C@H](O)[C@@H](O)[C@@H]1O',
        'inositol' => 'O[C@H]1[C@H](O)[C@@H](O)[C@H](O)[C@H](O)[C@@H]1O',
        'cis-1,4-dimethylcyclohexane' => 'C[C@H]1CC[C@@H](C)CC1',
        'all-trans polyene' => 'C/C=C/C=C/C=C/C(=O)O',
        'mixed diene' => 'C/C=C\\C=C(/C)Cl',
        'oxime' => 'C/C(=N\\O)c1ccccc1',
        'sulfoxide' => 'C[S@](=O)c1ccccc1',
        'cyclooctene' => 'C1CCC/C=C/CC1',
        'salt' => '[Na+].[O-]C(=O)c1ccccc1',
        'deuterated ethanol' => 'C[C@H]([2H])O',
        'imidazolium' => 'C[n+]1ccn(C)c1',
        'cyclopentadienyl anion' => '[cH-]1cccc1',
        'pyridone' => 'O=c1cccc[nH]1',
        'thiophene and furan' => 'c1ccsc1-c1ccco1',
        'crown ether' => 'C1COCCOCCOCCOCCOCCO1',
        'nitrobenzene' => 'O=[N+]([O-])c1ccccc1',
        'propellane' => 'C1CC23CCC2(C1)CC3',
    ];

    /**
     * Canonical SMILES.
     *
     * @param string $smiles SMILES.
     * @return string
     */
    private static function get_smiles(string $smiles): string {
        return canonicalizer::canonicalise(smiles_parser::parse($smiles))->smiles;
    }

    /**
     * Key for comparing.
     *
     * @param string $smiles SMILES.
     * @return string
     */
    private static function get_key(string $smiles): string {
        return canonicalizer::canonicalise(smiles_parser::parse($smiles))->key;
    }

    public function test_order_of_atoms_does_not_matter(): void {
        mt_srand(20261222);
        foreach (self::MOLECULES as $name => $smiles) {
            $molecule = smiles_parser::parse($smiles);
            $form = canonicalizer::canonicalise($molecule);
            for ($round = 0; $round < 8; $round++) {
                $order = array_keys($molecule->atoms);
                for ($place = count($order) - 1; $place > 0; $place--) {
                    $other = mt_rand(0, $place);
                    [$order[$place], $order[$other]] = [$order[$other], $order[$place]];
                }
                $this->assertEquals($form, canonicalizer::canonicalise($molecule->extract($order)), $name);
            }
        }
    }

    public function test_canonical_smiles_can_be_read_back(): void {
        foreach (self::MOLECULES as $name => $smiles) {
            $form = canonicalizer::canonicalise(smiles_parser::parse($smiles));
            $this->assertEquals($form, canonicalizer::canonicalise(smiles_parser::parse($form->smiles)), "$name: $form->smiles");
        }
    }

    public function test_same_molecules(): void {
        $groups = [
            'ethanol' => ['CCO', 'OCC', 'C(O)C', '[CH3][CH2][OH]', '[H]OC([H])([H])C'],
            'ring numbers' => ['C1CCCCC1', 'C%12CCCCC%12', 'C12.C1CCCC2'],
            'toluene' => ['Cc1ccccc1', 'CC1=CC=CC=C1', 'CC1=CC=CC=C1', 'C1(C)=CC=CC=C1', 'c1:c:c:c:c:c1C'],
            'o-xylene' => ['CC1=C(C)C=CC=C1', 'CC1=CC=CC=C1C'],
            'biphenyl' => ['c1ccccc1c1ccccc1', 'c1ccccc1-c1ccccc1', 'C1=CC=CC=C1C1=CC=CC=C1'],
            'biphenylene' => ['C1=CC=C2C(=C1)C1=CC=CC=C12', 'C1=CC2=C3C=CC=CC3=C2C=C1'],
            'methylporphine' => [
                'CC1=C2C=C3C=CC(=N3)C=C3C=CC(=CC4=NC(C=C4)=CC(=C1)N2)N3',
                'CC1=CC2=CC3=NC(C=C3)=CC3=CC=C(N3)C=C3C=CC(=N3)C=C1N2',
            ],
            'pyrrole' => ['c1cc[nH]c1', 'C1=CNC=C1'],
            'pyridone' => ['O=c1cccc[nH]1', 'O=C1C=CC=CN1'],
            'nitromethane' => ['C[N+](=O)[O-]', 'CN(=O)=O', 'C[N+]([O-])=O'],
            'azide' => ['CN=[N+]=[N-]', 'CN=N#N'],
            'pyridine oxide' => ['[O-][n+]1ccccc1', 'O=n1ccccc1'],
            'L-alanine' => [
                'N[C@@H](C)C(=O)O', 'C[C@H](N)C(=O)O', 'OC(=O)[C@@H](N)C', '[H][C@](N)(C)C(O)=O', '[C@H](N)(C)C(=O)O',
            ],
            'ring closure at a centre' => ['C[C@H]1CCCCO1', 'C[C@@H]1OCCCC1', '[C@H]1(C)CCCCO1'],
            'trans' => ['F/C=C/F', 'F\\C=C\\F', 'C(\\F)=C/F', '[H]\\C(F)=C/F', 'F/C([H])=C([H])/F'],
            'slash at a ring number' => ['C/C=C1/CCCC(C)C1', 'C/C=C\\1CCCC(C)C1'],
            'meso' => ['C[C@H](O)[C@H](O)C', 'C[C@@H](O)[C@@H](O)C'],
            'sulfoxide' => ['C[S@](=O)CC', 'CC[S@@](=O)C', 'O=[S@@](C)CC'],
            'equal neighbours' => ['CC(C)O', 'C[C@H](C)O', 'C[C@@H](C)O'],
            'two hydrogen atoms' => ['CCC', 'C[C@H2]C'],
            'slashes at an open double bond' => ['C/C=C/C(/C=C/C)=C(C)C', 'C/C=C/C(\\C=C\\C)=C(C)C'],
            'one mark in a ring' => ['CC1CCC(C)CC1', 'C[C@H]1CCC(C)CC1'],
            'centre between equal centres' => [
                'C[C@H](O)[C@H](O)[C@@H](O)C', 'C[C@H](O)[C@@H](O)[C@@H](O)C', 'C[C@H](O)C(O)[C@@H](O)C',
            ],
            'geometry that says nothing' => ['CC=C(C)C', 'C/C=C(/C)C', 'C/C=C(\\C)C'],
            'small ring' => ['C1CCC=CC1', 'C1CC/C=C\\C1'],
            'amine' => ['CN(CC)C1CC1', 'C[N@](CC)C1CC1'],
            'parts' => ['[Na+].[Cl-]', '[Cl-].[Na+]'],
        ];
        foreach ($groups as $name => $group) {
            foreach ($group as $smiles) {
                $this->assertSame(self::get_key($group[0]), self::get_key($smiles), "$name: $smiles");
                $this->assertSame(self::get_smiles($group[0]), self::get_smiles($smiles), "$name: $smiles");
            }
        }
    }

    public function test_different_molecules(): void {
        $groups = [
            ['CCO', 'COC', 'CC=O', 'CC[O-]', '[13CH3]CO', 'C[13CH2]O', 'CC[O]'],
            // Both have the same neighbourhoods everywhere, so only trying the atoms tells them apart.
            ['C1CCC2CCCCC2C1', 'C1CCC(C1)C1CCCC1'],
            ['C1CC2CCC1CC2', 'C1CC2CCCC2C1', 'C1CCC2CCC2C1'],
            ['C12C3C4C1C5C2C3C45', 'C12C3C1C4C5C2C3C45'],
            ['C1CCCCC1.C1CCCCC1', 'C1CCCCCCCCCCC1'],
            ['N[C@@H](C)C(=O)O', 'N[C@H](C)C(=O)O', 'NC(C)C(=O)O'],
            ['C[C@H](O)[C@@H](O)C', 'C[C@@H](O)[C@H](O)C', 'C[C@H](O)[C@H](O)C', 'C[C@H](O)C(O)C'],
            ['C[C@H](O)[C@H](O)[C@H](O)C', 'C[C@H](O)[C@@H](O)[C@H](O)C', 'C[C@H](O)[C@@H](O)[C@@H](O)C'],
            ['C[C@H]1CC[C@@H](C)CC1', 'C[C@H]1CC[C@H](C)CC1', 'CC1CCC(C)CC1'],
            ['C[C@H]1C[C@@H](C)C[C@@H](C)C1', 'C[C@H]1C[C@@H](C)C[C@H](C)C1'],
            ['F/C=C/F', 'F/C=C\\F', 'FC=CF'],
            ['C/C=C/C=C/C', 'C/C=C/C=C\\C', 'C/C=C\\C=C/C', 'CC=CC=CC'],
            ['C1CCC/C=C/CC1', 'C1CCC/C=C\\CC1'],
            ['c1cnc[nH]1', 'c1cn[nH]c1'],
            // The double bonds of cyclooctatetraene do not move.
            ['CC1=C(C)C=CC=CC=C1', 'CC1=CC=CC=CC=C1C'],
        ];
        foreach ($groups as $group) {
            $this->assertCount(count($group), array_unique(array_map([self::class, 'get_key'], $group)), implode(' ', $group));
            $this->assertCount(count($group), array_unique(array_map([self::class, 'get_smiles'], $group)), implode(' ', $group));
        }
    }

    public function test_aromatic_rings(): void {
        $aromatic = [
            'C1=CC=CC=C1', 'C1=COC=C1', 'C1=CC=C[CH-]1', 'C1=CC=C[CH+]C=C1', '[CH+]1C=C1', 'O=C1C=CC=CC=C1',
            'O=C1C=CNC(=O)N1', 'C1=CC=C2C=CC=C2C=C1', 'C1=CC2=CC=CC=C2N1', 'C1=C[O+]=CC=C1',
        ];
        $others = [
            'C1=CC=CC=CC=C1', 'C1=CCC=C1', 'O=C1C=CC(=O)C=C1', 'C1=CC=C1', 'C=C1C=CC=C1', 'C1=CC=CCC1', 'O=C1C=CC(=O)N1',
            'C1CC=C2C=CC=CC2=C1', 'C1=CCCCC1',
        ];
        foreach ($aromatic as $smiles) {
            $this->assertMatchesRegularExpression('~[cno]~', self::get_smiles($smiles), $smiles);
        }
        foreach ($others as $smiles) {
            $this->assertDoesNotMatchRegularExpression('~[cno]~', self::get_smiles($smiles), $smiles);
        }
    }

    public function test_large_symmetrical_molecules(): void {
        $arm = 'C(C)(C)C';
        $dendrimer = str_repeat("C($arm)($arm)", 12) . 'C';
        $chain = str_repeat('C', molecule::MAX_ATOMS);
        $cyclophane = 'C1' . str_repeat('c2ccc(cc2)C', 12) . '1';
        $fullerene = 'c12c3c4c5c1c1c6c7c2c2c8c3c3c9c4c4c%10c5c5c1c1c6c6c%11c7c2c2c7c8c3c3c8c9c4c4c9c%10c5c5c1c1c6c6c%11c2c2c7c3'
            . 'c3c8c4c4c9c5c1c1c6c2c3c41';
        foreach ([$dendrimer, $chain, $cyclophane, $fullerene] as $smiles) {
            $start = microtime(true);
            $form = canonicalizer::canonicalise(smiles_parser::parse($smiles));
            $this->assertSame($form->key, self::get_key($form->smiles));
            $this->assertLessThan(20, microtime(true) - $start, $smiles);
        }
        $this->assertSame('C60', smiles_parser::parse($fullerene)->get_formula());
    }

    public function test_work_is_limited(): void {
        // Many centres with equal neighbours, each of which needs its own check.
        $smiles = '[C@H]1(C)' . str_repeat('[C@H](C)[C@@H](C)', 60) . '[C@H]1(C)';
        $this->expectException(molecule_exception::class);
        $this->expectExceptionMessage(get_string('errormoleculecomplex', 'qtype_unichem'));
        canonicalizer::canonicalise(smiles_parser::parse($smiles));
    }

    public function test_compare(): void {
        $cases = [
            ['C[C@H](O)CC', 'CC[C@@H](O)C', similarity::SAME],
            ['C[C@H](O)CC', 'C[C@@H](O)CC', similarity::ENANTIOMER],
            ['C[C@H](O)CC', 'CC(O)CC', similarity::STEREO_MISSING],
            ['C[C@H](O)[C@H](O)CC', 'C[C@H](O)[C@@H](O)CC', similarity::STEREO_DIFFERENT],
            ['C[C@H](O)[C@H](O)CC', 'C[C@@H](O)C(O)CC', similarity::STEREO_MISSING],
            ['C/C=C/C', 'C/C=C\\C', similarity::STEREO_DIFFERENT],
            ['CC(O)CC', 'C[C@H](O)CC', similarity::STEREO_DIFFERENT],
            ['CC(O)CC', 'CCCCO', similarity::ISOMER],
            ['CC(O)CC', 'CCCO', similarity::DIFFERENT],
        ];
        foreach ($cases as [$right, $answer, $expected]) {
            $actual = similarity::compare(smiles_parser::parse($right), smiles_parser::parse($answer));
            $this->assertSame($expected, $actual, "$right and $answer");
        }
        $this->assertSame(
            similarity::SAME,
            similarity::compare(smiles_parser::parse('C[C@H](O)CC'), smiles_parser::parse('C[C@@H](O)CC'), false)
        );
    }
}
