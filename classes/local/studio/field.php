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

/**
 * Makes the descriptions of fields from which the browser builds the visual editor.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class field {
    /**
     * A field of any kind.
     *
     * @param string $kind Kind, known to the module qtype_unichem/studio_fields.
     * @param string $key Key in the definition.
     * @param array $more Further properties.
     * @return array
     */
    public static function make(string $kind, string $key, array $more = []): array {
        return ['kind' => $kind, 'key' => $key, 'label' => get_string('studio_' . $key, 'qtype_unichem')] + $more;
    }

    /**
     * Fields of the same kind without further properties.
     *
     * @param string $kind Kind.
     * @param string ...$keys Keys in the definition.
     * @return array[]
     */
    public static function all(string $kind, string ...$keys): array {
        return array_map(static fn(string $key): array => self::make($kind, $key), $keys);
    }

    /**
     * Yes or no.
     *
     * @param string $key Key in the definition.
     * @param bool $default Value if the key is missing.
     * @return array
     */
    public static function flag(string $key, bool $default = false): array {
        return self::make('flag', $key, ['default' => $default]);
    }

    /**
     * A choice.
     *
     * @param string $key Key in the definition.
     * @param string[] $options Texts by value.
     * @param string|null $default Value if the key is missing, null to offer an empty choice.
     * @param bool $rules Whether other fields depend on it.
     * @return array
     */
    public static function choice(string $key, array $options, ?string $default = null, bool $rules = false): array {
        $list = array_map(
            static fn(string|int $value, string $text): array => ['value' => (string)$value, 'text' => $text],
            array_keys($options),
            $options
        );
        return self::make('choice', $key, ['options' => $list, 'default' => $default, 'rules' => $rules]);
    }

    /**
     * Fields that belong together.
     *
     * @param string $key Key in the definition.
     * @param array[] $fields Fields.
     * @return array
     */
    public static function group(string $key, array $fields): array {
        return self::make('group', $key, ['fields' => $fields]);
    }

    /**
     * A list of entries.
     *
     * @param string $key Key in the definition.
     * @param array[] $fields Fields of an entry.
     * @param array $start A new entry.
     * @param string[] $summary Keys whose values describe an entry in one line.
     * @param string|null $id Key that must be different in each entry.
     * @return array
     */
    public static function entries(string $key, array $fields, array $start, array $summary, ?string $id = null): array {
        $more = ['fields' => $fields, 'start' => (object)$start, 'summary' => $summary, 'id' => $id];
        return self::make('entries', $key, $more);
    }

    /**
     * What students are asked for, with weights.
     *
     * @param string[] $items Texts by the name of the item.
     * @param string $default Item that is asked for if there is no choice.
     * @return array
     */
    public static function ask(array $items, string $default): array {
        $list = array_map(
            static fn(string $value, string $text): array => ['value' => $value, 'text' => $text],
            array_keys($items),
            $items
        );
        return self::make('ask', 'ask', ['options' => $list, 'default' => $default]);
    }

    /**
     * A field that is only there if another one has a certain value.
     *
     * @param array $field Field.
     * @param string $key Key of the other field, in the same entry or part.
     * @param string $value Its value.
     * @param bool $isabove Whether the other field is in the entry or part around this one.
     * @return array
     */
    public static function when(array $field, string $key, string $value, bool $isabove = false): array {
        return $field + ['when' => ['key' => $key, 'value' => $value, 'above' => $isabove]];
    }
}
