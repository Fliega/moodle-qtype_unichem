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

namespace qtype_unichem\local\equation;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(species::class)]
/**
 * Tests for reading formulas.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\equation\species
 */
final class species_test extends \basic_testcase {
    public function test_formulas(): void {
        $cases = [
            'H2O' => [['H' => 2, 'O' => 1], 0],
            'Fe2(SO4)3' => [['Fe' => 2, 'S' => 3, 'O' => 12], 0],
            '[Cu(NH3)4]^2+(aq)' => [['Cu' => 1, 'N' => 4, 'H' => 12], 2],
            'K4[Fe(CN)6](s)' => [['K' => 4, 'Fe' => 1, 'C' => 6, 'N' => 6], 0],
            'CuSO4.5H2O' => [['Cu' => 1, 'S' => 1, 'O' => 9, 'H' => 10], 0],
            "CuSO4\u{00B7}5H2O" => [['Cu' => 1, 'S' => 1, 'O' => 9, 'H' => 10], 0],
            'MnO4-' => [['Mn' => 1, 'O' => 4], -1],
            "Cr2O7^2\u{2212}" => [['Cr' => 2, 'O' => 7], -2],
            'Na+' => [['Na' => 1], 1],
            'I3^-' => [['I' => 3], -1],
            'CO' => [['C' => 1, 'O' => 1], 0],
            'Co' => [['Co' => 1], 0],
            'e^-' => [[], -1],
        ];
        foreach ($cases as $text => [$atoms, $charge]) {
            $species = species::parse($text);
            $this->assertEquals($atoms, $species->atoms, $text);
            $this->assertSame($charge, $species->charge, $text);
        }
    }

    public function test_unreadable_formulas(): void {
        $wrong = [
            '', 'h2o', 'Xx2', 'H2O)', '(H2O', '(H2O]', '()2', 'H0', 'Fe3+', 'O2-', 'e', 'e^+', '^2+', 'H2 O', 'Fe^3', 'CuSO4.', '2',
            'C9999(C9999)9999', 'Na+Cl', 'A<b>',
        ];
        foreach ($wrong as $text) {
            try {
                species::parse($text);
                $this->fail($text);
            } catch (\moodle_exception $e) {
                $this->assertStringStartsWith('error', $e->errorcode, $text);
            }
        }
    }
}
