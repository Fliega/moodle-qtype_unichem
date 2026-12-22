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

namespace qtype_unichem\local\studio;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\local\mode\definition;

#[CoversClass(schema::class)]
#[CoversClass(field::class)]
/**
 * Tests for the description of the visual editor.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\studio\schema
 * @covers     \qtype_unichem\local\studio\field
 */
final class schema_test extends \basic_testcase {
    /**
     * Properties of a value that no field describes.
     *
     * @param array $field Field.
     * @param mixed $value Value of the field.
     * @param string $path Keys that lead to it.
     * @return string[]
     */
    private static function find_unknown(array $field, mixed $value, string $path): array {
        if (!isset($field['fields'])) {
            return [];
        }
        $unknown = [];
        foreach ($field['kind'] === 'group' ? [$value] : $value as $entry) {
            foreach ($entry as $key => $inner) {
                $known = null;
                foreach ($field['fields'] as $one) {
                    $known ??= $one['key'] === $key ? $one : null;
                    foreach ($one['kind'] === 'either' ? $one['fields'] : [] as $choice) {
                        $known ??= $choice['key'] === $key ? $choice : null;
                    }
                }
                $unknown = [...$unknown, ...$known ? self::find_unknown($known, $inner, "$path $key") : ["$path $key"]];
            }
        }
        return $unknown;
    }

    public function test_all_modes_and_parts_are_described(): void {
        $schema = schema::export();
        $this->assertSame(array_keys(definition::get_modes()), array_keys($schema['modes']));
        foreach (definition::get_modes() as $parts) {
            foreach ($parts as $part) {
                $this->assertSame($part, $schema['parts'][$part]['field']['key']);
                $this->assertNotEmpty($schema['parts'][$part]['start']);
            }
        }
    }

    public function test_all_properties_of_the_library_have_a_field(): void {
        $schema = schema::export();
        foreach (library::NAMES as $name) {
            $data = json_decode(library::get($name)->get_definition_json(), true);
            // These are texts or notes and no parts.
            $others = array_flip(['mode', 'reaction_display', 'subtype', 'given_params']);
            foreach (array_diff_key($data, $others) as $part => $value) {
                $this->assertSame([], self::find_unknown($schema['parts'][$part]['field'], $value, "$name: $part"));
            }
        }
    }

    public function test_sites(): void {
        $sites = schema::export()['sites'];
        $this->assertCount(6, $sites['octahedral']);
        $this->assertSame(['value' => 'top', 'text' => 'top'], $sites['octahedral'][0]);
    }
}
