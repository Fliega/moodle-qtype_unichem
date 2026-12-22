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

#[CoversClass(arrow_graph::class)]
#[CoversClass(arrow::class)]
#[CoversClass(electrons::class)]
#[CoversClass(drawing::class)]
/**
 * Tests for reading and comparing curved arrows.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\arrow_graph
 * @covers     \qtype_unichem\local\molecule\arrow
 * @covers     \qtype_unichem\local\molecule\electrons
 * @covers     \qtype_unichem\local\molecule\drawing
 */
final class arrow_graph_test extends \basic_testcase {
    /**
     * Drawing with arrows.
     *
     * @param string $smiles Structure. The ids of its atoms are a1, a2 and so on.
     * @param array ...$arrows Arrows with source, sink and optionally the type.
     * @return drawing
     */
    private function draw(string $smiles, array ...$arrows): drawing {
        $data = drawing_maker::read($smiles)->to_data();
        foreach ($arrows as $arrow) {
            $data['arrows'][] = ['type' => $arrow[2] ?? 'full', 'from' => $arrow[0], 'to' => $arrow[1]];
        }
        return drawing::from_data($data);
    }

    /**
     * Number of arrows that two drawings have in common.
     *
     * @param drawing $one Drawing.
     * @param drawing $other Drawing.
     * @param bool $heads Whether whole and half heads are different.
     * @return int
     */
    private function count_common(drawing $one, drawing $other, bool $heads = true): int {
        return (new arrow_graph($one))->count_common(new arrow_graph($other), $heads);
    }

    public function test_substitution(): void {
        $right = $this->draw('[OH-].C[C@@H](Br)CC', ['a1', 'a3'], [['a3', 'a4'], 'a4']);
        $this->assertSame("O1 \u{2192} C3, C3\u{2013}Br4 \u{2192} Br4", $right->describe_arrows());
        $this->assertSame(2, $this->count_common($right, $right));
        // The same with other numbers.
        $this->assertSame(2, $this->count_common($this->draw('CCC(C)Br.[OH-]', [['a5', 'a3'], 'a5'], ['a6', 'a3']), $right));
        $this->assertSame(1, $this->count_common($this->draw('[OH-].CC(Br)CC', ['a1', 'a3'], ['a1', 'a2']), $right));
        $this->assertSame(0, $this->count_common($this->draw('[OH-].CC(Br)CC'), $right));
        $this->assertSame(0, $this->count_common($this->draw('[SH-].CC(Br)CC', ['a1', 'a3']), $right));
        $half = $this->draw('[OH-].CC(Br)CC', ['a1', 'a3', 'half'], [['a3', 'a4'], 'a4']);
        $this->assertSame([1, 2], [$this->count_common($half, $right), $this->count_common($half, $right, false)]);
    }

    public function test_arrows_must_belong_together(): void {
        // Each arrow by itself has a partner, but not both at the same carbon atom.
        $right = $this->draw('BrCCCCBr', [['a1', 'a2'], 'a1'], [['a5', 'a6'], ['a4', 'a5']]);
        $wrong = $this->draw('BrCCCCBr', [['a1', 'a2'], 'a1'], [['a1', 'a2'], ['a2', 'a3']]);
        $this->assertSame(1, $this->count_common($wrong, $right));
        $mirrored = $this->draw('BrCCCCBr', [['a5', 'a6'], 'a6'], [['a1', 'a2'], ['a2', 'a3']]);
        $this->assertSame(2, $this->count_common($mirrored, $right));
    }

    public function test_equal_meanings(): void {
        // A lone pair that forms a double bond can point to the bond or to the neighbour.
        $right = $this->draw('CC(=O)[O-]', ['a4', ['a2', 'a4']], [['a2', 'a3'], 'a3']);
        $this->assertSame(2, $this->count_common($this->draw('CC(=O)[O-]', ['a4', 'a2'], [['a2', 'a3'], 'a3']), $right));
        $allyl = [$this->draw('C=C[CH2+]', [['a1', 'a2'], 'a3']), $this->draw('C=C[CH2+]', [['a1', 'a2'], ['a2', 'a3']])];
        $this->assertSame(1, $this->count_common(...$allyl));
        // A single bond that points to the next atom is a shift, not a new double bond.
        $shift = [$this->draw('CC(C)(C)[CH2+]', [['a1', 'a2'], 'a5']), $this->draw('CC(C)(C)[CH2+]', [['a1', 'a2'], ['a2', 'a5']])];
        $this->assertSame(0, $this->count_common(...$shift));
        $radical = fn(string $sink): drawing =>
            $this->draw('[Cl].CBr', ['a1', 'a2', 'half'], [['a2', 'a3'], $sink, 'half'], [['a2', 'a3'], 'a3', 'half']);
        $this->assertSame(3, $this->count_common($radical('a1'), $radical('a2')));
    }

    public function test_hydrogen_atoms(): void {
        $data = [
            'atoms' => [
                ['id' => 'o', 'element' => 'O', 'x' => 0, 'y' => 0, 'charge' => -1],
                ['id' => 'h', 'element' => 'H', 'x' => 40, 'y' => 0],
                ['id' => 'c', 'element' => 'C', 'x' => 80, 'y' => 0], ['id' => 'd', 'element' => 'C', 'x' => 120, 'y' => 0],
                ['id' => 'b', 'element' => 'Br', 'x' => 160, 'y' => 0],
            ],
            'bonds' => [['from' => 'h', 'to' => 'c'], ['from' => 'c', 'to' => 'd'], ['from' => 'd', 'to' => 'b']],
            'arrows' => [
                ['from' => 'o', 'to' => 'h'], ['from' => ['c', 'h'], 'to' => ['c', 'd']], ['from' => ['d', 'b'], 'to' => 'b'],
            ],
        ];
        $right = drawing::from_data($data);
        $this->assertNull(electrons::check_arrows($right));
        $this->assertSame(3, $this->count_common($right, drawing::from_json($right->to_json())));
        $data['arrows'][0]['to'] = 'c';
        $this->assertSame(2, $this->count_common(drawing::from_data($data), $right));
        $data['arrows'] = [['from' => 'h', 'to' => 'o']];
        $wrong = drawing::from_data($data);
        $this->assertSame(electrons::NONE, electrons::check_arrows($wrong));
        $this->assertTrue((new arrow_graph($wrong))->has_reversed(new arrow_graph($right)));
        $this->assertFalse((new arrow_graph($right))->has_reversed(new arrow_graph($right)));
    }

    public function test_electrons(): void {
        $this->assertSame(electrons::OCTET, electrons::check_arrows($this->draw('[OH-].CBr', ['a1', 'a2'])));
        $this->assertSame(electrons::NONE, electrons::check_arrows($this->draw('[NH4+].CBr', ['a1', 'a2'])));
        $this->assertSame(electrons::NONE, electrons::check_arrows($this->draw('[OH-].CBr', ['a2', 'a1', 'half'])));
        foreach ([[['a1', 'a2'], [['a2', 'a3'], 'a3']], [['a1', 'a2', 'half']], [[['a2', 'a3'], 'a3']]] as $arrows) {
            $this->assertNull(electrons::check_arrows($this->draw('[OH-].CBr', ...$arrows)));
        }
        // Hydride takes one lone pair only, and metals are not checked.
        $this->assertSame(electrons::NONE, electrons::check_arrows($this->draw('[H-].CBr', ['a1', 'a2'], ['a1', 'a3'])));
        $this->assertNull(electrons::check_arrows($this->draw('[Fe].CBr', ['a1', 'a3'])));
    }

    public function test_unusable_arrows(): void {
        $wrong = [
            5, [['from' => 'a1']], [['from' => 'a1', 'to' => 'a9']], [['from' => 'a1', 'to' => 'a1']],
            [['from' => 'a1', 'to' => []]],
            [['from' => ['a1', 'a3'], 'to' => 'a1']], [['from' => 'a1', 'to' => 'a2', 'type' => 'big']],
            [['from' => 'a1', 'to' => 'a2', 'x' => 1]], [['from' => ['a1', 'a2', 'a3'], 'to' => 'a1']],
            [['from' => [[]], 'to' => 'a1']],
            array_fill(0, arrow::MAX_ARROWS + 1, ['from' => 'a1', 'to' => 'a2']),
        ];
        foreach ($wrong as $arrows) {
            try {
                drawing::from_data(['arrows' => $arrows] + drawing_maker::read('CCO')->to_data());
                $this->fail(json_encode($arrows));
            } catch (molecule_exception $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }
}
