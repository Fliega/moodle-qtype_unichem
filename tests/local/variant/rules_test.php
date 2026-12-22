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

namespace qtype_unichem\local\variant;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use qtype_unichem\local\molecule\canonicalizer;
use qtype_unichem\local\molecule\smiles_parser;

#[CoversClass(rules::class)]
#[CoversClass(parameter::class)]
/**
 * Tests of rules for random variants.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\variant\rules
 * @covers     \qtype_unichem\local\variant\parameter
 */
final class rules_test extends \advanced_testcase {
    /**
     * Read rules.
     *
     * @param array $parameters Parameters.
     * @param array $rest Other entries.
     * @return rules
     */
    private static function read(array $parameters, array $rest = []): rules {
        return rules::from_json(json_encode(['parameters' => $parameters] + $rest));
    }

    /**
     * All variants.
     *
     * @param rules $rules Rules.
     * @return array[]
     */
    private static function draw_all(rules $rules): array {
        return array_map($rules->draw(...), range(1, $rules->count_variants()));
    }

    public function test_few_combinations_are_all_found(): void {
        $rules = self::read(['a' => ['min' => 0.1, 'max' => 0.3, 'step' => 0.1], 'b' => ['values' => ['x', 'y', 'x']]]);
        $variants = array_map(static fn(array $drawn): string => $drawn['a'] . $drawn['b'], self::draw_all($rules));
        sort($variants);
        $this->assertSame(['0.1x', '0.1y', '0.2x', '0.2y', '0.3x', '0.3y'], $variants);
    }

    public function test_variants_never_change(): void {
        // Different values here would change what a variant number means.
        $rules = self::read(['a' => ['min' => 1, 'max' => 5, 'step' => 1]]);
        $this->assertEquals(self::draw_all($rules), self::draw_all(self::read(['a' => ['values' => [1, 2, 3, 4, 5]]])));
        $large = ['a' => ['min' => 0, 'max' => 999, 'step' => 1], 'b' => ['min' => 0, 'max' => 999, 'step' => 1]];
        $first = self::draw_all(self::read($large));
        $this->assertCount(20, $first);
        $this->assertCount(20, array_unique(array_map('json_encode', $first)));
        $this->assertSame($first, self::draw_all(self::read($large)));
        $this->assertSame($first[6], self::read($large)->draw(7));
        $this->assertSame($first[0], self::read($large)->draw(21));
    }

    public function test_conditions(): void {
        $rules = self::read(
            ['a' => ['min' => 1, 'max' => 200, 'step' => 1], 'b' => ['min' => 1, 'max' => 200, 'step' => 1]],
            ['calculated' => ['c' => 'a - b', 'd' => '1 / (a - 3)'], 'conditions' => ['c > 100', 'd < 1'], 'variants' => 50]
        );
        $variants = self::draw_all($rules);
        $this->assertCount(50, $variants);
        foreach ($variants as $drawn) {
            $this->assertGreaterThan(100, $rules->complete($drawn)['c']);
        }
        $rules = self::read(['a' => ['values' => [1, 2]]], ['conditions' => ['a > 2']]);
        $this->assertSame(0, $rules->count_variants());
        $this->expectExceptionMessage(get_string('errorvariantnone', 'qtype_unichem'));
        $rules->draw(1);
    }

    public function test_sets_and_products(): void {
        $rules = self::read(
            ['start' => ['values' => [['name' => 'propene', 'smiles' => 'C=CC', 'mass' => 42.08]]]],
            ['calculated' => [
                'double' => '2*start.mass',
                'alcohol' => ['reaction' => 'hydroboration', 'of' => 'start.smiles'],
                'aldehyde' => ['reaction' => 'pcc', 'of' => 'alcohol'],
            ]]
        );
        $values = $rules->complete($rules->draw(1));
        $this->assertSame('propene', $values['start.name']);
        $this->assertSame(84.16, $values['double']);
        $key = static fn(string $smiles): string => canonicalizer::canonicalise(smiles_parser::parse($smiles))->key;
        $this->assertSame($key('CCCO'), $key($values['alcohol']));
        $this->assertSame($key('CCC=O'), $key($values['aldehyde']));
    }

    public function test_values_of_another_version(): void {
        $old = ['name' => 'acetic acid', 'ka' => 1.7e-5];
        $new = self::read(['acid' => ['values' => [
            ['name' => 'formic acid', 'ka' => 1.8e-4], ['name' => 'acetic acid', 'ka' => 1.8e-5],
        ]]]);
        $this->assertTrue($new->accepts(['acid' => $old]));
        $this->assertSame(['acid' => ['name' => 'acetic acid', 'ka' => 1.8e-5]], $new->refresh(['acid' => $old]));
        $other = ['name' => 'benzoic acid'] + $old;
        $this->assertSame(['acid' => $other], $new->refresh(['acid' => $other]));
        foreach ([[], ['acid' => 'x'], ['acid' => ['name' => 'x']], ['acid' => $old, 'b' => 1]] as $drawn) {
            $this->assertFalse($new->accepts($drawn));
        }
    }

    /**
     * Rules with mistakes.
     *
     * @return array[]
     */
    public static function mistakes(): array {
        $a = ['a' => ['values' => [1, 2]]];
        $text = ['a' => ['values' => ['CCO']]];
        return [
            'not json' => ['{', 'json'],
            'no list' => ['1', 'noparameters'],
            'no parameters' => ['{}', 'noparameters'],
            'too large' => [str_repeat(' ', 50001), 'toolarge'],
            'key' => [['parameters' => $a, 'x' => 1], 'keys'],
            'number' => [['parameters' => $a, 'variants' => 101], 'number'],
            'number as text' => [['parameters' => $a, 'variants' => '5'], 'number'],
            'entries' => [['parameters' => 1], 'entries'],
            'name' => [['parameters' => ['1a' => ['values' => [1]]]], 'name'],
            'empty list' => [['parameters' => ['a' => ['values' => []]]], 'parameter'],
            'mixed list' => [['parameters' => ['a' => ['values' => [1, 'b']]]], 'parameter'],
            'different sets' => [['parameters' => ['a' => ['values' => [['x' => 1], ['y' => 1]]]]], 'parameter'],
            'deep set' => [['parameters' => ['a' => ['values' => [['x' => [1]]]]]], 'parameter'],
            'truth value' => [['parameters' => ['a' => ['values' => [true]]]], 'parameter'],
            'no step' => [['parameters' => ['a' => ['min' => 1, 'max' => 2]]], 'parameter'],
            'step zero' => [['parameters' => ['a' => ['min' => 1, 'max' => 2, 'step' => 0]]], 'parameter'],
            'too many steps' => [['parameters' => ['a' => ['min' => 0, 'max' => 1, 'step' => 1e-9]]], 'parameter'],
            'wrong order' => [['parameters' => ['a' => ['min' => 2, 'max' => 1, 'step' => 1]]], 'parameter'],
            'used name' => [['parameters' => $a, 'calculated' => ['a' => '1']], 'name'],
            'unknown name' => [['parameters' => $a, 'calculated' => ['b' => 'c']], 'unknown'],
            'later name' => [['parameters' => $a, 'calculated' => ['b' => 'c', 'c' => 'a']], 'unknown'],
            'calculation' => [['parameters' => $a, 'calculated' => ['b' => 'a +']], 'expression'],
            'condition' => [['parameters' => $a, 'conditions' => ['a']], 'condition'],
            'reaction' => [['parameters' => $text, 'calculated' => ['b' => ['reaction' => 'magic', 'of' => 'a']]], 'reaction'],
            'number reacts' => [['parameters' => $a, 'calculated' => ['b' => ['reaction' => 'pcc', 'of' => 'a']]], 'notext'],
        ];
    }

    /**
     * Mistakes are explained.
     *
     * @dataProvider mistakes
     * @param array|string $data Rules.
     * @param string $reason Name of the language string without "errorvariant".
     */
    #[DataProvider('mistakes')]
    public function test_mistakes(array|string $data, string $reason): void {
        $start = strtok(get_string("errorvariant$reason", 'qtype_unichem', '#'), '#{');
        try {
            rules::from_json(is_string($data) ? $data : json_encode($data));
            $this->fail('No problem was found');
        } catch (variant_exception $e) {
            if (!str_contains(get_string_manager()->load_component_strings('qtype_unichem', 'en')["errorvariant$reason"], '->')) {
                $this->assertStringStartsWith($start, $e->getMessage());
            }
            $this->assertNotSame('', $e->getMessage());
        }
    }

    public function test_reaction_without_product(): void {
        $rules = self::read(['a' => ['values' => ['CC']]], ['calculated' => ['b' => ['reaction' => 'pcc', 'of' => 'a']]]);
        $a = ['reaction' => 'pcc', 'smiles' => 'CC'];
        $this->expectExceptionMessage(get_string('errorvariantnoproduct', 'qtype_unichem', $a));
        $rules->complete($rules->draw(1));
    }

    public function test_structure_that_cannot_be_read(): void {
        $rules = self::read(['a' => ['values' => ['C(']]], ['calculated' => ['b' => ['reaction' => 'pcc', 'of' => 'a']]]);
        $this->expectException(variant_exception::class);
        $rules->complete($rules->draw(1));
    }
}
