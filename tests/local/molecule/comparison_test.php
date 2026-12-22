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

#[CoversClass(alignment::class)]
#[CoversClass(comparison::class)]
/**
 * Tests for finding the differences between two drawings.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\alignment
 * @covers     \qtype_unichem\local\molecule\comparison
 */
final class comparison_test extends \basic_testcase {
    /**
     * Compare structures.
     *
     * @param string[] $rights Right structures as SMILES.
     * @param string $answer Structure of the student as SMILES.
     * @param bool $stereo Whether stereochemistry counts.
     * @return comparison
     */
    private function compare(array $rights, string $answer, bool $stereo = true): comparison {
        $draw = static fn(string $smiles): drawing => drawing_maker::make(smiles_parser::parse($smiles));
        return comparison::find(array_map($draw, $rights), $draw($answer), $stereo, false);
    }

    public function test_differences(): void {
        // Atoms and bonds that are wrong, that are missing, and atoms with another configuration.
        $none = [[], []];
        $cases = [
            ['CCO', 'OCC', $none, $none, []],
            ['CC(C)Br', 'CCCBr', [[], [2]], [[], [2]], []],
            ['c1ccccc1O', 'C1=CC=CC=C1O', $none, $none, []],
            ['c1ccccc1O', 'C1=CC=CC=C1N', [[6], []], [[6], []], []],
            ['CC(=O)[O-]', 'CC(=O)O', [[3], []], [[3], []], []],
            ['CC(=O)Oc1ccccc1C(=O)O', 'CC(=O)Oc1ccccc1C=O', $none, [[12], [12]], []],
            ['C[C@@H](O)CC', 'C[C@H](O)CC', $none, $none, [1]],
            ['C[C@@H](O)CC', 'CC(O)CC', $none, $none, [1]],
            ['C/C=C/C', 'C/C=C\C', $none, $none, [1, 2]],
        ];
        foreach ($cases as [$right, $answer, $wrong, $missing, $turned]) {
            $found = $this->compare([$right], $answer);
            $this->assertSame($wrong, [$found->wrong['atoms'], $found->wrong['bonds']], "$right $answer");
            $this->assertSame($missing, [$found->missing['atoms'], $found->missing['bonds']], "$right $answer");
            $this->assertSame($turned, $found->turned, "$right $answer");
            $this->assertFalse($found->is_unrelated());
        }
        $this->assertSame([], $this->compare(['C[C@@H](O)CC'], 'CC(O)CC', false)->turned);
    }

    public function test_closest_structure(): void {
        $found = $this->compare(['c1ccccc1', 'CCO', 'CCCC'], 'CCN');
        $this->assertCount(3, $found->right->atoms);
        $this->assertSame(2, $found->count_differences());
        $this->assertTrue($this->compare(['CO'], 'c1ccncc1')->is_unrelated());
    }

    public function test_arrows(): void {
        $right = drawing_maker::make(smiles_parser::parse('[OH-].CBr'));
        $attack = new arrow(false, [0], [1]);
        $leave = new arrow(false, [1, 2], [2]);
        $answer = $right->with_arrows([$attack, new arrow(false, [2], [1])]);
        $found = comparison::find([$right->with_arrows([$attack, $leave])], $answer, true, true);
        $this->assertSame([1], $found->wrong['arrows']);
        $this->assertSame([1], $found->missing['arrows']);
        $found = comparison::find([$right->with_arrows([$attack, $leave])], $answer, true, false);
        $this->assertSame(0, $found->count_differences());
    }

    public function test_large_molecules_stay_fast(): void {
        $part = str_repeat('CC(O)C(N)', 10);
        $start = microtime(true);
        $this->assertGreaterThan(0, $this->compare(["$part{$part}C"], "{$part}S{$part}C")->count_differences());
        $this->assertLessThan(3, microtime(true) - $start);
    }
}
