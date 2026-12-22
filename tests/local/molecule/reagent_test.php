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

#[CoversClass(reagent::class)]
/**
 * Tests for reactions that are applied to structures.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\molecule\reagent
 */
final class reagent_test extends \basic_testcase {
    /**
     * Products of a reaction as canonical keys.
     *
     * @param string $name Name of the reaction.
     * @param string $smiles Starting material.
     * @return string[]
     */
    private function get_products(string $name, string $smiles): array {
        return array_map(
            static fn(array $result): string => canonicalizer::canonicalise($result[0])->key,
            reagent::apply($name, smiles_parser::parse($smiles))
        );
    }

    public function test_products(): void {
        $expected = [
            ['pcc', 'OCCC(O)C', ['O=CCC(=O)C']], ['pcc', 'CC(C)(C)O', []], ['pcc', 'Oc1ccccc1', []],
            ['jones', 'OCCC(O)C', ['OC(=O)CC(=O)C']], ['jones', 'CC=O', ['CC(=O)O']], ['jones', 'CC(=O)OC', []],
            ['nabh4', 'CC(=O)CC(=O)OC', ['CC(O)CC(=O)OC']],
            ['lialh4', 'CC(=O)CC(=O)OCC', ['CC(O)CCO']], ['lialh4', 'CC(=O)N(C)C', ['CCN(C)C']], ['lialh4', 'CC#N', ['CCN']],
            ['memgbr', 'CC=O', ['CC(C)O']],
            ['h2', 'C#CCC=Cc1ccccc1', ['CCCCCc1ccccc1']], ['lindlar', 'CC#CC', ['CC=CC']],
            ['hydration', 'C=C(C)C', ['CC(C)(C)O']], ['hydration', 'CC=CCC', ['CC(O)CCC', 'CCC(O)CC']],
            ['hydroboration', 'C=C(C)C', ['OCC(C)C']], ['hcl', 'CC=C', ['CC(Cl)C']], ['hbr', 'CC=C', ['CC(Br)C']],
            ['hbr_peroxide', 'CC=C', ['CCCBr']], ['br2', 'CC=C', ['CC(Br)CBr']],
            ['naoh', 'CC(C)(C)Br', []], ['nacn', 'CCCl', ['CCC#N']], ['socl2', 'C/C=C/CO', ['C/C=C/CCl']],
            ['hydrolysis', 'CC(=O)OCC', ['CC(=O)O']], ['hydrolysis', 'CC#N', ['CC(=O)O']], ['hydrolysis', 'CC(=O)Cl', ['CC(=O)O']],
            ['methanol', 'CC(=O)O', ['CC(=O)OC']],
        ];
        foreach ($expected as [$name, $start, $products]) {
            $keys = array_map(
                static fn(string $smiles): string => canonicalizer::canonicalise(smiles_parser::parse($smiles))->key,
                $products
            );
            $found = $this->get_products($name, $start);
            sort($keys);
            sort($found);
            $this->assertSame($keys, $found, "$name $start");
        }
        $this->assertSame([], array_diff(reagent::get_names(), [...array_column($expected, 0), 'pbr3']));
    }

    public function test_configuration(): void {
        $expected = [
            ['pbr3', 'C[C@@H](O)CC', 'C[C@H](Br)CC'], ['naoh', 'C[C@@H](Br)CC', 'C[C@H](O)CC'],
            // A centre that does not react keeps its configuration, one that loses a bond is gone.
            ['pcc', 'C[C@@H](O)[C@@H](C)CC', 'CC(=O)[C@@H](C)CC'], ['nabh4', 'CC(=O)[C@@H](C)CC', 'CC(O)[C@@H](C)CC'],
        ];
        foreach ($expected as [$name, $start, $product]) {
            $key = canonicalizer::canonicalise(smiles_parser::parse($product))->key;
            $this->assertSame([$key], $this->get_products($name, $start), "$name $start");
        }
    }

    public function test_by_products(): void {
        [[, $others]] = reagent::apply('hydrolysis', smiles_parser::parse('CC(=O)OCC'));
        $this->assertSame([canonicalizer::canonicalise(smiles_parser::parse('CCO'))->key], $others);
    }
}
