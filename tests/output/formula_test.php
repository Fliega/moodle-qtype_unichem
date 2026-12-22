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

namespace qtype_unichem\output;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(formula::class)]
/**
 * Tests for formulas in HTML.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\output\formula
 */
final class formula_test extends \basic_testcase {
    public function test_to_html(): void {
        $minus = "\u{2212}";
        $cases = [
            '2 H2(g) + O2(g) -> 2 H2O(l)' => '2 H<sub>2</sub>(g) + O<sub>2</sub>(g) → 2 H<sub>2</sub>O(l)',
            '2H2O' => '2H<sub>2</sub>O',
            'H3O+(aq)' => 'H<sub>3</sub>O<sup>+</sup>(aq)',
            'CH3COO- <=> x' => "CH<sub>3</sub>COO<sup>$minus</sup> ⇌ x",
            'SO4^2-(aq)' => "SO<sub>4</sub><sup>2$minus</sup>(aq)",
            '[Co(NH3)4Cl2]^+' => '[Co(NH<sub>3</sub>)<sub>4</sub>Cl<sub>2</sub>]<sup>+</sup>',
            'Initial' => 'Initial',
            'top: NH3, left: Cl^-; x,y' => "top: NH<sub>3</sub>, left: Cl<sup>$minus</sup>; x,y",
            '0.250 M' => '0.250 M',
            '-0.5' => '-0.5',
            '<b>x</b>' => '&lt;b&gt;x&lt;/b&gt;',
            'H2<script>' => 'H<sub>2</sub>&lt;script&gt;',
            '' => '',
        ];
        foreach ($cases as $text => $html) {
            $this->assertSame($html, formula::to_html((string)$text), (string)$text);
        }
    }

    public function test_to_unicode(): void {
        $cases = [
            'NH3' => 'NH₃', 'Cl^-' => 'Cl⁻', 'C2O4^2-' => 'C₂O₄²⁻', 'en (a)' => 'en (a)', "gly (b) N'" => "gly (b) N'",
            '[Co(NH3)4Cl2]^+' => '[Co(NH₃)₄Cl₂]⁺', '<b>' => '<b>', 'C12H8N2' => 'C₁₂H₈N₂',
        ];
        foreach ($cases as $text => $expected) {
            $this->assertSame($expected, formula::to_unicode($text));
        }
    }
}
