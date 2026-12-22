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

namespace qtype_unichem\local\recording;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(drawing_change::class)]
/**
 * Tests for the description of changes in drawings.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\recording\drawing_change
 */
final class drawing_change_test extends \advanced_testcase {
    /**
     * Drawing as JSON.
     *
     * @param array[] $atoms Element, x and optional charge by id.
     * @param array[] $bonds Bonds with from, to, order and optional stereo.
     * @param array[] $arrows Arrows.
     * @return string
     */
    private static function draw(array $atoms, array $bonds = [], array $arrows = []): string {
        $list = [];
        foreach ($atoms as $id => [$element, $x, $charge]) {
            $list[] = ['id' => $id, 'element' => $element, 'x' => $x, 'y' => 0, 'charge' => $charge];
        }
        return json_encode(['atoms' => $list, 'bonds' => $bonds, 'arrows' => $arrows]);
    }

    public function test_describe(): void {
        $one = self::draw(['a1' => ['C', 0, 0]]);
        $two = self::draw(['a1' => ['C', 0, 0], 'a2' => ['C', 40, 0]], [['from' => 'a1', 'to' => 'a2', 'order' => 1]]);
        $this->assertSame('Added: C1.', drawing_change::describe('', $one));
        $this->assertSame("Added: C2, C1\u{2013}C2.", drawing_change::describe($one, $two));
        $this->assertSame("Removed: C2, C1\u{2013}C2.", drawing_change::describe($two, $one));
        $this->assertSame('No visible change.', drawing_change::describe($two, $two));

        $charged = self::draw(['a1' => ['C', 0, 0], 'a2' => ['O', 40, -1]], [['from' => 'a2', 'to' => 'a1', 'order' => 1]]);
        $this->assertSame("Changed: C2 \u{2192} O2 (-1).", drawing_change::describe($two, $charged));
        $moved = self::draw(['a1' => ['C', 5, 0], 'a2' => ['C', 40, 0]], [['from' => 'a1', 'to' => 'a2', 'order' => 2]]);
        $this->assertSame("Changed: C1\u{2013}C2 \u{2192} C1=C2. Moved: C1.", drawing_change::describe($two, $moved));

        $bond = ['from' => 'a1', 'to' => 'a2', 'order' => 1, 'stereo' => 'wedge'];
        $wedge = self::draw(['a1' => ['C', 0, 0], 'a2' => ['C', 40, 0]], [$bond]);
        $turned = self::draw(['a1' => ['C', 0, 0], 'a2' => ['C', 40, 0]], [['from' => 'a2', 'to' => 'a1'] + $bond]);
        $this->assertStringStartsWith('Changed: ', drawing_change::describe($wedge, $turned));
        $arrow = [['type' => 'full', 'from' => ['a1', 'a2'], 'to' => 'a2']];
        $pushed = self::draw(['a1' => ['C', 0, 0], 'a2' => ['C', 40, 0]], [['from' => 'a1', 'to' => 'a2', 'order' => 1]], $arrow);
        $this->assertSame("Added: C1\u{2013}C2 \u{2192} C2.", drawing_change::describe($two, $pushed));
    }

    public function test_many_parts_and_other_data(): void {
        $atoms = [];
        for ($number = 1; $number <= 12; $number++) {
            $atoms['a' . $number] = ['C', 40 * $number, 0];
        }
        $this->assertStringEndsWith("C8, \u{2026}.", drawing_change::describe('', self::draw($atoms)));
        $this->assertNull(drawing_change::describe('', '{"atoms":7}'));
        $this->assertNull(drawing_change::describe('', '2.68'));
    }
}
