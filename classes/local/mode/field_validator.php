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

namespace qtype_unichem\local\mode;

use qtype_unichem\local\complex\crystal_field;
use qtype_unichem\local\complex\geometry;
use qtype_unichem\local\molecule\element;

/**
 * Checks a crystal field diagram in the definition.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class field_validator {
    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['name', 'metal', 'oxidation_state', 'geometry', 'spin_state', 'ask', 'feedback'];

    /** @var string[] Geometries whose energy has a splitting to refer to. */
    private const WITH_ENERGY = ['octahedral', 'tetrahedral'];

    /**
     * Check an entry.
     *
     * @param mixed $data Entry.
     * @return string Problem; empty if there is none.
     */
    public static function validate(mixed $data): string {
        if (!is_array($data) || array_diff(array_keys($data), self::KEYS)) {
            return get_string('errortitrationkeys', 'qtype_unichem', implode(', ', self::KEYS));
        }
        if (!part_base::is_ask($data['ask'] ?? ['diagram' => 1], array_keys(field_part::ITEMS))) {
            return get_string('errorlewisask', 'qtype_unichem', implode(', ', array_keys(field_part::ITEMS)));
        }
        if (!part_base::is_text($data['name'] ?? '') || !part_base::is_text($data['feedback'] ?? '')) {
            return get_string('errorlewistext', 'qtype_unichem');
        }
        if (!in_array($data['geometry'] ?? null, crystal_field::get_geometries(), true)) {
            return get_string('errorfieldgeometry', 'qtype_unichem', implode(', ', crystal_field::get_geometries()));
        }
        $ision = complex_validator::is_element($data['metal'] ?? null) && is_int($data['oxidation_state'] ?? null)
            && crystal_field::count_electrons(element::get_number($data['metal']), $data['oxidation_state']) !== null;
        return $ision ? self::validate_questions($data) : get_string('errorfieldmetal', 'qtype_unichem');
    }

    /**
     * Check that the questions have an answer.
     *
     * @param array $data Entry with a valid ion.
     * @return string Problem; empty if there is none.
     */
    private static function validate_questions(array $data): string {
        $field = self::make_field($data);
        $spin = $data['spin_state'] ?? null;
        $asks = $data['ask'] ?? ['diagram' => 1];
        $error = match (true) {
            !in_array($spin, ['high', 'low', null], true), $spin === null && $field->has_spin_states() => 'errorfieldspin',
            isset($asks['spin']) && !$field->has_spin_states() => 'errorfieldnospin',
            isset($asks['diagram']) && $field->electrons === 0 => 'errorfieldempty',
            isset($asks['cfse']) && !in_array($data['geometry'], self::WITH_ENERGY, true) => 'errorfieldenergy',
            default => null,
        };
        return $error === null ? '' : get_string($error, 'qtype_unichem', $field->electrons);
    }

    /**
     * The crystal field of an entry.
     *
     * @param array $data Entry with a valid ion.
     * @return crystal_field
     */
    public static function make_field(array $data): crystal_field {
        $electrons = crystal_field::count_electrons(element::get_number($data['metal']), $data['oxidation_state']);
        return new crystal_field(geometry::from($data['geometry']), $electrons);
    }
}
