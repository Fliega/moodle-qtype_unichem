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
use qtype_unichem\local\mode\definition;
use qtype_unichem\local\mode\settings;

#[CoversClass(template::class)]
#[CoversClass(variant_starter::class)]
/**
 * Tests of definitions with random variants.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\variant\template
 * @covers     \qtype_unichem\local\variant\variant_starter
 */
final class template_test extends \advanced_testcase {
    /**
     * Names of the examples.
     *
     * @return array[]
     */
    public static function starters(): array {
        return array_map(static fn(string $name): array => [$name], array_combine(variant_starter::NAMES, variant_starter::NAMES));
    }

    /**
     * Every variant of an example can be solved, and no two are the same.
     *
     * @dataProvider starters
     * @param string $name Name.
     */
    #[DataProvider('starters')]
    public function test_starters(string $name): void {
        $template = variant_starter::get($name);
        $this->assertSame([], template::find_errors($template->get_definition_json(), $template->get_rules_json()));
        $this->assertGreaterThan(4, $template->count_variants());
        $keys = [];
        for ($number = 1; $number <= $template->count_variants(); $number++) {
            $definition = $template->make($template->draw($number));
            $this->assertStringNotContainsString('{{', $definition->to_json());
            $task = $definition->make_mode(new settings(enforcesigfigs: true));
            $this->assertEqualsWithDelta(1.0, $task->grade($task->get_correct_response())->fraction(), 1e-9);
            $keys[] = $definition->to_json();
        }
        $this->assertSame($keys, array_unique($keys));
    }

    public function test_examples_cover_all_modes(): void {
        $modes = array_map(static fn(string $name): string => variant_starter::get($name)->get_mode(), variant_starter::NAMES);
        sort($modes);
        $this->assertSame(['inorganic', 'kinetics', 'mechanism', 'spectroscopy', 'stoichiometry', 'structure'], $modes);
    }

    public function test_without_rules(): void {
        $template = template::read(definition::starter()->to_json(), ' ');
        $this->assertFalse($template->has_rules());
        $this->assertNull($template->get_rules_json());
        $this->assertSame(1, $template->count_variants());
        $this->assertSame([], $template->draw(3));
        $this->assertSame('', $template->get_text_error('{{x}}'));
        $this->assertSame(definition::starter()->to_json(), $template->make([])->to_json());
    }

    /**
     * Problems of a calculation with one value.
     *
     * @param array $cell Changes to the cell.
     * @param array $rules Rules.
     * @return array
     */
    private static function find_errors(array $cell, array $rules): array {
        $cell += ['cell_id' => 'n', 'label' => 'n', 'expected' => '{{a}}', 'unit' => 'mol'];
        return template::find_errors(
            json_encode(['mode' => 'stoichiometry', 'ice_table_cells' => [$cell]]),
            json_encode($rules)
        );
    }

    public function test_errors(): void {
        $rules = ['parameters' => ['a' => ['values' => [1, 2, 3, 4, 5]], 'u' => ['values' => ['mol', 'xyz']]]];
        $this->assertSame([], self::find_errors([], $rules));
        // The same mistake is not repeated for all variants.
        $this->assertCount(3, self::find_errors(['unit' => '{{u}}'], $rules)['definition']);
        $this->assertStringStartsWith('Variant 1 (a = ', self::find_errors(['unit' => 'xyz'], $rules)['definition'][0]);
        $fields = self::find_errors(['cell_id' => 'n{{a}}'], $rules)['definition'][0];
        $this->assertStringContainsString(get_string('errorvariantfields', 'qtype_unichem'), $fields);
        $unknown = get_string('errorvariantunknown', 'qtype_unichem', 'b');
        $this->assertSame(['procedural' => [$unknown]], self::find_errors(['expected' => '{{b}}'], $rules));
        $this->assertSame(['procedural'], array_keys(self::find_errors([], ['conditions' => ['a > 9']] + $rules)));
        $this->assertSame(['definition'], array_keys(template::find_errors('{', '{')));
    }

    public function test_text_errors(): void {
        $template = variant_starter::get('acid');
        $this->assertSame('', $template->get_text_error('{{acid.formula:formula}} with {{c:3}} M'));
        $this->assertNotSame('', $template->get_text_error('{{acid}}'));
    }

    public function test_versions(): void {
        $template = variant_starter::get('acid');
        $change = static function (callable $change) use ($template): template {
            $rules = json_decode($template->get_rules_json(), true);
            $change($rules);
            return template::read($template->get_definition_json(), json_encode($rules));
        };
        $plain = template::read(definition::starter()->to_json(), null);
        $this->assertNull($plain->find_conflict($plain));
        $this->assertSame('regradevariantsdiffer', $plain->find_conflict($template));
        $this->assertSame('regradevariantsdiffer', $template->find_conflict($plain));
        $corrected = $change(static function (array &$rules): void {
            $rules['parameters']['acid']['values'][0]['ka'] = 1.75e-5;
            $rules['conditions'][] = 'c > 0.2';
        });
        $this->assertNull($corrected->find_conflict($template));
        $renamed = $change(static function (array &$rules): void {
            $rules['parameters']['more'] = ['values' => [1]];
        });
        $this->assertSame('regradevariantsdiffer', $renamed->find_conflict($template));
        $drawn = ['acid' => ['formula' => 'CH3COOH', 'base' => 'CH3COO^-', 'ka' => 1.8e-5], 'c' => 0.1];
        $this->assertSame(1.75e-5, $corrected->refresh($drawn)['acid']['ka']);
        $this->assertSame([], $plain->refresh($drawn));
    }

    public function test_versions_are_compared_only_once(): void {
        $this->resetAfterTest();
        $template = variant_starter::get('acid');
        $rules = json_decode($template->get_rules_json(), true);
        $rules['parameters']['acid']['values'][0]['ka'] = 1.75e-5;
        $corrected = template::read($template->get_definition_json(), json_encode($rules));
        $getkey = new \ReflectionMethod(template::class, 'get_comparison_key');
        $key = $getkey->invoke($corrected, $template);
        $this->assertSame($key, $getkey->invoke($template, $corrected));
        $cache = \core_cache\cache::make('qtype_unichem', 'conflicts');
        $this->assertFalse($cache->get($key));
        $this->assertNull($corrected->find_conflict($template));
        $this->assertSame('none', $cache->get($key));

        // Another result in the cache shows that nothing is calculated again, in either direction.
        $cache->set($key, 'regradefieldsmoved');
        $this->assertSame('regradefieldsmoved', $corrected->find_conflict($template));
        $this->assertSame('regradefieldsmoved', $template->find_conflict($corrected));
        // Another version of the plugin may compare in another way.
        set_config('version', 1, 'qtype_unichem');
        $this->assertNull($template->find_conflict($corrected));
    }
}
