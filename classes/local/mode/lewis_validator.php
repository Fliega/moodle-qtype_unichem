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

use qtype_unichem\local\molecule\lewis_structure;
use qtype_unichem\local\molecule\smiles_parser;

/**
 * Checks the entry of a Lewis structure in the definition.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lewis_validator {
    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['name', 'structures', 'ask', 'feedback'];

    /** @var int Largest number of accepted structures. */
    private const MAX_STRUCTURES = 10;

    /** @var int Largest number of atoms without counted hydrogen atoms. */
    private const MAX_ATOMS = 30;

    /**
     * Check an entry.
     *
     * @param mixed $data Entry.
     * @return string[] Problems in the language of the user; empty if there are none.
     */
    public static function validate(mixed $data): array {
        if (!is_array($data) || array_diff(array_keys($data), self::KEYS)) {
            return [get_string('errorlewiskeys', 'qtype_unichem', implode(', ', self::KEYS))];
        }
        if (!self::is_ask($data['ask'] ?? ['structure' => 1])) {
            $names = implode(', ', array_keys(lewis_part::ITEMS));
            return [get_string('errorlewisask', 'qtype_unichem', $names)];
        }
        if (!part_base::is_text($data['name'] ?? '') || !part_base::is_text($data['feedback'] ?? '')) {
            return [get_string('errorlewistext', 'qtype_unichem')];
        }
        $structures = $data['structures'] ?? null;
        if (!self::is_list($structures)) {
            return [get_string('errorlewisstructures', 'qtype_unichem', self::MAX_STRUCTURES)];
        }
        return self::validate_structures($structures);
    }

    /**
     * Whether a value says what students are asked for.
     *
     * @param mixed $ask Value.
     * @return bool
     */
    private static function is_ask(mixed $ask): bool {
        if (!is_array($ask) || !$ask || array_diff_key($ask, lewis_part::ITEMS)) {
            return false;
        }
        return count(array_filter($ask, static fn(mixed $weight): bool => part_base::is_weight($weight))) === count($ask);
    }

    /**
     * Whether a value is a list of texts of the right length.
     *
     * @param mixed $structures Value.
     * @return bool
     */
    private static function is_list(mixed $structures): bool {
        return is_array($structures) && $structures && array_is_list($structures)
            && count($structures) <= self::MAX_STRUCTURES
            && array_filter($structures, 'is_string') === $structures;
    }

    /**
     * Check the structures.
     *
     * @param string[] $structures SMILES.
     * @return string[] Problems.
     */
    private static function validate_structures(array $structures): array {
        $first = null;
        foreach ($structures as $smiles) {
            try {
                $molecule = smiles_parser::parse($smiles);
                if (count($molecule->atoms) > self::MAX_ATOMS || count($molecule->get_components()) > 1) {
                    return [get_string('errorlewissize', 'qtype_unichem', self::MAX_ATOMS)];
                }
                $structure = lewis_structure::from_molecule($molecule);
                $skeleton = $structure->get_skeleton_key() . ' ' . $structure->count_electrons();
            } catch (\moodle_exception $e) {
                return [get_string('errorlewissmiles', 'qtype_unichem', ['smiles' => $smiles, 'error' => $e->getMessage()])];
            }
            $first ??= $skeleton;
            if ($skeleton !== $first) {
                return [get_string('errorlewisskeleton', 'qtype_unichem', $smiles)];
            }
        }
        return [];
    }
}
