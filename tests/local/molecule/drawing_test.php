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

#[CoversClass(drawing::class)]
#[CoversClass(drawing_maker::class)]
#[CoversClass(layout::class)]
/**
 * Tests for drawings and for finding the places of atoms.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\drawing
 * @covers     \qtype_unichem\local\molecule\drawing_maker
 * @covers     \qtype_unichem\local\molecule\layout
 */
final class drawing_test extends \basic_testcase {
    /**
     * A drawing with a wedge.
     *
     * @param string $stereo Mark of the bond to oxygen.
     * @param int $order Order of the bond to oxygen.
     * @return array
     */
    private static function make_data(string $stereo = '', int $order = 1): array {
        return [
            'atoms' => [
                ['id' => 'a1', 'element' => 'C', 'x' => 0, 'y' => 20],
                ['id' => 'a2', 'element' => 'C', 'x' => 34.6, 'y' => 0],
                ['id' => 'a3', 'element' => 'O', 'x' => 34.6, 'y' => -40],
                ['id' => 'a4', 'element' => 'C', 'x' => 69.3, 'y' => 20],
                ['id' => 'a5', 'element' => 'C', 'x' => 103.9, 'y' => 0],
            ],
            'bonds' => [
                ['from' => 'a1', 'to' => 'a2'], ['from' => 'a2', 'to' => 'a3', 'order' => $order, 'stereo' => $stereo],
                ['from' => 'a2', 'to' => 'a4'], ['from' => 'a4', 'to' => 'a5'],
            ],
        ];
    }

    public function test_molecule_of_a_drawing(): void {
        $expected = [
            [self::make_data(), 'CC(O)CC'], [self::make_data('', 2), 'CC(=O)CC'],
            // Seen with the hydrogen atom behind, O, C2H5 and CH3 run clockwise on the screen: R.
            [self::make_data('wedge'), 'C[C@@H](O)CC'], [self::make_data('dash'), 'C[C@H](O)CC'],
        ];
        foreach ($expected as [$data, $smiles]) {
            $drawing = drawing::from_json(json_encode($data));
            $found = similarity::compare(smiles_parser::parse($smiles), $drawing->to_molecule());
            $this->assertSame(similarity::SAME, $found, $smiles);
            $this->assertEquals($drawing, drawing::from_json($drawing->to_json()));
        }
    }

    public function test_unclear_wedges(): void {
        // Four wedges at one atom say nothing.
        $data = self::make_data();
        $data['atoms'][] = ['id' => 'a6', 'element' => 'F', 'x' => 34.6, 'y' => 40];
        $data['bonds'] = array_map(
            static fn(string $to): array => ['from' => 'a2', 'to' => $to, 'stereo' => 'wedge'],
            ['a1', 'a3', 'a4', 'a6']
        );
        $drawing = drawing::from_data($data);
        $this->assertSame([], $drawing->to_molecule(false)->centres);
        $this->expectException(molecule_exception::class);
        $drawing->to_molecule();
    }

    public function test_unusable_drawings(): void {
        $atom = ['id' => 'a1', 'element' => 'C', 'x' => 0, 'y' => 0];
        $wrong = [
            null, 5, [], ['atoms' => 'C'], ['atoms' => ['a' => $atom]], ['atoms' => [5]], ['atoms' => [$atom, $atom]],
            ['atoms' => [['id' => '1'] + $atom]], ['atoms' => [['id' => "a1\n"] + $atom]],
            ['atoms' => [['element' => 'Q'] + $atom]],
            ['atoms' => [['x' => '0'] + $atom]], ['atoms' => [['y' => 1e9] + $atom]], ['atoms' => [$atom + ['charge' => 10]]],
            ['atoms' => [$atom + ['colour' => 'red']]], ['atoms' => [$atom], 'bonds' => [['from' => 'a1', 'to' => 'a2']]],
        ];
        $bonds = [['order' => 4], ['order' => '1'], ['stereo' => 'either'], ['order' => 2, 'stereo' => 'wedge'], ['weight' => 1]];
        foreach ($bonds as $bond) {
            $data = self::make_data();
            $data['bonds'][0] += $bond;
            $wrong[] = $data;
        }
        foreach ($wrong as $data) {
            try {
                drawing::from_data($data);
                $this->fail('Accepted: ' . json_encode($data));
            } catch (molecule_exception $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        foreach (['', '[', str_repeat(' ', drawing::MAX_SIZE + 1)] as $json) {
            try {
                drawing::from_json($json);
                $this->fail('Accepted text');
            } catch (molecule_exception $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function test_drawings_of_molecules_keep_the_structure(): void {
        $all = [
            'C', 'CC', 'C#CC', 'C=C=C', 'CC(C)(C)C(C)(C)C', '[Na+].[Cl-]', '[NH4+]', '[CH3]', '[AlH3]', '[PH5]', '[PH4]', '[H][H]',
            '[2H]C([2H])([2H])O', 'C/C=C/C', 'C/C=C\C', 'CC=CC', 'F/C=C/C=CF', 'OC(=O)/C=C/C(O)=O', '[O-][N+](=O)c1ccccc1',
            'CC(=O)Oc1ccccc1C(=O)O', 'c1ccc2cc3ccccc3cc2c1', 'C1CCC2(CC1)CCCC2', 'C1CC2CCC1C2', 'C12C3C4C1C5C2C3C45',
            'C1(=CC)C[C@@H](CC[C@@H](C1)C)C', 'C[S@](=O)CC', 'OC[C@H]1O[C@@H](O)[C@H](O)[C@@H](O)[C@@H]1O',
            'C[C@]12CC[C@H]3[C@@H](CCC4=CC(=O)CC[C@]34C)[C@@H]1CC[C@@H]2O',
            'CN1CC[C@]23c4c5ccc(O)c4O[C@H]2[C@@H](O)C=C[C@H]3[C@H]1C5',
        ];
        foreach ($all as $smiles) {
            $molecule = smiles_parser::parse($smiles);
            $drawing = drawing_maker::read($smiles);
            $this->assertSame(
                canonicalizer::canonicalise($molecule)->key,
                canonicalizer::canonicalise(drawing::from_json($drawing->to_json())->to_molecule())->key,
                $smiles
            );
            foreach ($drawing->atoms as $index => $atom) {
                foreach (array_slice($drawing->atoms, $index + 1) as $other) {
                    $distance = hypot($atom['x'] - $other['x'], $atom['y'] - $other['y']);
                    $this->assertGreaterThan(0.5 * drawing::BOND_LENGTH, $distance, $smiles);
                }
            }
        }
    }

    public function test_molecules_that_cannot_be_drawn(): void {
        // The double bond in the ring is trans, but rings are drawn as regular polygons.
        $this->expectException(molecule_exception::class);
        drawing_maker::read('C1CCCCCCC/C=C/1');
    }

    public function test_mol_files_keep_their_places(): void {
        $line = static fn(float $x, float $y, float $z, string $symbol): string =>
            sprintf('%10.4f%10.4f%10.4f %-3s 0  0  0  0  0  0  0  0  0  0  0  0', $x, $y, $z, $symbol);
        $make = static fn(float $z): string => implode("\n", [
            '', '', '', '  4  3  0  0  1  0  0  0  0  0999 V2000', $line(0, 0, 0, 'C'), $line(1.5, 0, 0, 'O'),
            $line(-0.75, 1.3, 0, 'F'), $line(-0.75, -1.3, $z, 'Cl'), '  1  2  1  1', '  1  3  1  0', '  1  4  1  0', 'M  END',
        ]);
        $drawing = drawing_maker::read($make(0));
        $place = static fn(int $atom): array => [$drawing->atoms[$atom]['x'], $drawing->atoms[$atom]['y']];
        $this->assertSame([[0.0, 0.0], [40.0, 0.0], [-20.0, -34.7]], array_map(static fn(array $at): array =>
            array_map(static fn(float $one): float => $one + 0.0, $at), [$place(0), $place(1), $place(2)]));
        $this->assertContains('wedge', array_column($drawing->bonds, 'stereo'));
        $key = canonicalizer::canonicalise(mol_parser::parse($make(0)))->key;
        $this->assertSame($key, canonicalizer::canonicalise($drawing->to_molecule())->key);
        // Coordinates in space cannot be used as they are.
        $spatial = drawing_maker::read($make(1.0));
        $key = canonicalizer::canonicalise(mol_parser::parse($make(1.0)))->key;
        $this->assertSame($key, canonicalizer::canonicalise($spatial->to_molecule())->key);
    }
}
