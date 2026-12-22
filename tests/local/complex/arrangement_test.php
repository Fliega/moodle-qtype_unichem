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

#[CoversClass(arrangement::class)]
#[CoversClass(geometry::class)]
#[CoversClass(ligand::class)]
#[CoversClass(operation::class)]
#[CoversClass(symmetry::class)]
/**
 * Tests for complexes, their isomers and symmetry.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\complex\arrangement
 * @covers     \qtype_unichem\local\complex\geometry
 * @covers     \qtype_unichem\local\complex\ligand
 * @covers     \qtype_unichem\local\complex\operation
 * @covers     \qtype_unichem\local\complex\symmetry
 */
final class arrangement_test extends \basic_testcase {
    /**
     * Make a complex.
     *
     * @param string $geometry Geometry.
     * @param string $tokens What sits at the positions, with bars between.
     * @return arrangement
     */
    private function make(string $geometry, string $tokens): arrangement {
        return new arrangement(geometry::from($geometry), explode('|', $tokens));
    }

    /**
     * Chelates used in the tests.
     *
     * @return ligand[]
     */
    private function get_chelates(): array {
        return array_map(static fn(string $name, array $donors): ligand => ligand::from_data([
            'name' => $name, 'donors' => $donors,
        ]), ['en', 'gly', 'dien'], [['N', 'N'], ['N', 'O'], ['N', "N'", 'N']]);
    }

    public function test_groups_of_geometries(): void {
        $sizes = [
            'linear' => 16, 'trigonal_planar' => 12, 'tetrahedral' => 24, 'square_planar' => 16, 'trigonal_bipyramidal' => 12,
            'square_pyramidal' => 8, 'octahedral' => 48,
        ];
        $this->assertSame(array_column(geometry::cases(), 'value'), array_keys($sizes));
        foreach ($sizes as $name => $size) {
            $geometry = geometry::from($name);
            $operations = symmetry::get_operations($geometry);
            $this->assertCount($size, $operations, $name);
            foreach ($operations as $operation) {
                $moved = $operation->permute($geometry->get_sites());
                sort($moved);
                $this->assertSame(array_keys($moved), $moved, $name);
            }
        }
    }

    public function test_point_groups_and_isomers(): void {
        // Point group, whether it is chiral, number of stereoisomers and name of the isomer.
        $complexes = [
            ['octahedral', 'a|a|a|a|a|a', 'Oh', false, 1, null],
            ['octahedral', 'b|a|a|a|a|a', 'C4v', false, 1, null],
            ['octahedral', 'b|b|a|a|a|a', 'D4h', false, 2, 'trans'],
            ['octahedral', 'b|a|b|a|a|a', 'C2v', false, 2, 'cis'],
            ['octahedral', 'a|b|a|a|b|b', 'C3v', false, 2, 'fac'],
            ['octahedral', 'a|a|a|b|b|b', 'C2v', false, 2, 'mer'],
            ['octahedral', 'a|a|b|c|b|c', 'D2h', false, 6, null],
            ['octahedral', 'a|b|c|d|e|f', 'C1', true, 30, null],
            ['octahedral', 'en a|en b|en a|en b|en c|en c', 'D3', true, 2, null],
            ['octahedral', 'c|c|en a|en a|en b|en b', 'D2h', false, 3, 'trans'],
            ['octahedral', 'c|en a|en a|c|en b|en b', 'C2', true, 3, 'cis'],
            ['octahedral', "dien a N'|x|dien a N|x|dien a N|x", 'C2v', false, 2, null],
            ['octahedral', "dien a N'|dien b N'|dien a N|dien b N|dien a N|dien b N", 'D2d', false, 4, null],
            ['square_planar', 'a|a|b|b', 'C2v', false, 2, 'cis'],
            ['square_planar', 'a|b|a|b', 'D2h', false, 2, 'trans'],
            ['square_planar', 'a|b|c|d', 'Cs', false, 3, null],
            ['tetrahedral', 'a|a|a|a', 'Td', false, 1, null],
            ['tetrahedral', 'en a|en a|en b|en b', 'D2d', false, 1, null],
            ['tetrahedral', 'a|b|c|d', 'C1', true, 2, null],
            ['trigonal_bipyramidal', 'a|a|b|b|b', 'D3h', false, 3, null],
            ['trigonal_bipyramidal', 'a|b|c|d|e', 'C1', true, 20, null],
            ['square_pyramidal', 'a|b|b|b|b', 'C4v', false, 2, null],
            ['trigonal_planar', 'a|b|c', 'Cs', false, 1, null],
            ['linear', 'a|a', 'Dinfh', false, 1, null],
            ['linear', 'a|b', 'Cinfv', false, 1, null],
        ];
        foreach ($complexes as [$geometry, $tokens, $group, $ischiral, $isomers, $isomer]) {
            $complex = $this->make($geometry, $tokens);
            $this->assertTrue($complex->has_possible_chelates($this->get_chelates()), $tokens);
            $this->assertSame([$group, $ischiral, $isomers, $isomer], [
                $complex->get_point_group(), $complex->is_chiral(), $complex->count_isomers($this->get_chelates()),
                $complex->get_isomer(),
            ], "$geometry $tokens");
            $this->assertContains($group, symmetry::GROUPS);
        }
        $this->assertSame("D\u{221E}h", symmetry::get_label('Dinfh'));
    }

    public function test_comparison(): void {
        $key = $this->make('octahedral', 'en a|en b|en a|en b|en c|en c');
        // The letters of the chelates do not matter.
        $this->assertTrue($key->equals($this->make('octahedral', 'en c|en a|en c|en a|en b|en b')));
        $other = $this->make('octahedral', 'en a|en b|en b|en a|en c|en c');
        $this->assertFalse($key->equals($other) && $key->mirrors($other));
        foreach (symmetry::get_operations($key->geometry) as $operation) {
            $moved = array_combine($operation->permute($key->geometry->get_sites()), $key->tokens);
            ksort($moved);
            $moved = new arrangement($key->geometry, $moved);
            $this->assertSame($operation->is_proper(), $key->equals($moved));
            $this->assertSame(!$operation->is_proper(), $key->mirrors($moved));
        }
        $this->assertFalse($this->make('octahedral', 'b|b|a|a|a|a')->equals($this->make('octahedral', 'b|a|b|a|a|a')));
    }

    public function test_chelates(): void {
        $chelates = $this->get_chelates();
        $impossible = [
            'en a|en a|x|x|x|x', 'en a|x|x|x|x|x', 'en a|x|en a|en a|x|x', "dien a N|dien a N'|dien a N|x|x|x",
            'gly a N|x|gly a N|x|x|x',
        ];
        foreach ($impossible as $tokens) {
            $this->assertFalse($this->make('octahedral', $tokens)->has_possible_chelates($chelates), $tokens);
        }
        $this->assertTrue($this->make('octahedral', 'gly a N|x|gly a O|x|x|x')->has_possible_chelates($chelates));
        $this->assertSame(['en a', 'en b'], $chelates[0]->get_tokens(5));
        $this->assertSame(['gly a N', 'gly a O'], $chelates[1]->get_tokens(3));
        $this->assertSame(["dien a N", "dien a N'"], $chelates[2]->get_tokens(4));
        $this->assertSame([], $chelates[0]->get_tokens(1));
        $this->assertSame('gly (b) N', ligand::describe('gly b N'));
        $wrong = [
            5, null, '', 'a b', '<b>', ['name' => 'en', 'donors' => ['N']], ['donors' => ['N', 'N']],
            ['name' => 'x', 'charge' => 1],
            ['name' => 'en', 'donors' => 'NN'], ['name' => 'en', 'donors' => ['N', 5]], ['name' => 'en', 'donors' => ['N', 'a b']],
            ['name' => 'x', 'donors' => ['N', 'N', 'N', 'N']], ['name' => 'x', 'donors' => []],
        ];
        foreach ($wrong as $data) {
            $this->assertNull(ligand::from_data($data), json_encode($data));
        }
    }

    public function test_pictures_keep_the_handedness(): void {
        // Three directions in the picture must turn the same way as in space.
        $turn = static fn(array $a, array $b, array $c): float => $a[0] * ($b[1] * $c[2] - $b[2] * $c[1])
            - $a[1] * ($b[0] * $c[2] - $b[2] * $c[0]) + $a[2] * ($b[0] * $c[1] - $b[1] * $c[0]);
        foreach ([geometry::OCTAHEDRAL, geometry::TETRAHEDRAL] as $geometry) {
            [$one, $two, $three] = array_slice(array_values($geometry->get_sites()), -3);
            $picture = array_map(
                static fn(array $site): array => [$site[0], -$site[1], $site[2]],
                array_slice($geometry->project(), -3)
            );
            if ($geometry === geometry::OCTAHEDRAL) {
                [$one, $picture[0]] = [[0.0, 0.0, 1.0], [0.0, -$geometry->project()[0][1], $geometry->project()[0][2]]];
            }
            $this->assertEqualsWithDelta($turn($one, $two, $three), $turn(...$picture), 0.01);
        }
    }
}
