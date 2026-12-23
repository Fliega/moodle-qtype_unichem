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

#[CoversClass(work_budget::class)]
/**
 * Tests for the limit of the work on an answer.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\work_budget
 */
final class work_budget_test extends \basic_testcase {
    /**
     * Spend work until it is too much.
     *
     * @param work_budget $budget Limit.
     * @param bool $isnew Whether each time is for another canonical form.
     * @return int How often it was possible.
     */
    private function spend(work_budget $budget, bool $isnew): int {
        for ($count = 0; $count < 1000; $count++) {
            try {
                ($isnew ? $budget->start() : $budget)->spend(100000);
            } catch (molecule_exception $e) {
                break;
            }
        }
        return $count;
    }

    public function test_limits(): void {
        $this->assertSame(20, $this->spend(new work_budget(), false));
        // Many small structures count together.
        $budget = new work_budget();
        $this->assertSame(60, $this->spend($budget, true));
        $this->assertSame(0, $this->spend($budget, true));
    }

    public function test_the_same_structure_is_only_numbered_once(): void {
        $budget = new work_budget();
        $molecule = smiles_parser::parse('CC(=O)Oc1ccccc1C(=O)O');
        $key = canonicalizer::canonicalise($molecule, true, $budget)->key;
        $this->assertSame($key, canonicalizer::canonicalise(smiles_parser::parse('CC(=O)Oc1ccccc1C(=O)O'))->key);
        // There is no work left, and none is needed.
        $this->spend($budget, true);
        $this->assertSame($key, canonicalizer::canonicalise($molecule, true, $budget)->key);
        $this->expectException(molecule_exception::class);
        canonicalizer::canonicalise(smiles_parser::parse('CCO'), true, $budget);
    }
}
