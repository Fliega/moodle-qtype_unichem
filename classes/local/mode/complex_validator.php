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

use qtype_unichem\local\complex\arrangement;
use qtype_unichem\local\complex\geometry;
use qtype_unichem\local\complex\ligand;
use qtype_unichem\local\molecule\element;
use qtype_unichem\local\molecule\molecule_exception;

/**
 * Checks a complex in the definition and reads its key.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class complex_validator {
    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['name', 'metal', 'geometry', 'choose_geometry', 'ligands', 'positions', 'ask', 'feedback'];

    /** @var int Largest number of ligands to choose from. */
    private const MAX_LIGANDS = 10;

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
        if (!part_base::is_ask($data['ask'] ?? ['structure' => 1], array_keys(complex_part::ITEMS))) {
            return get_string('errorlewisask', 'qtype_unichem', implode(', ', array_keys(complex_part::ITEMS)));
        }
        if (!part_base::is_text($data['name'] ?? '') || !part_base::is_text($data['feedback'] ?? '')) {
            return get_string('errorlewistext', 'qtype_unichem');
        }
        if (!self::is_element($data['metal'] ?? null)) {
            return get_string('errorcomplexmetal', 'qtype_unichem');
        }
        $geometry = geometry::tryFrom(is_string($data['geometry'] ?? null) ? $data['geometry'] : '');
        if ($geometry === null || !is_bool($data['choose_geometry'] ?? false)) {
            return get_string('errorcomplexgeometry', 'qtype_unichem', implode(', ', array_column(geometry::cases(), 'value')));
        }
        return self::validate_ligands($data, $geometry);
    }

    /**
     * Whether a value is the symbol of an element.
     *
     * @param mixed $symbol Value.
     * @return bool
     */
    public static function is_element(mixed $symbol): bool {
        try {
            return is_string($symbol) && element::get_number($symbol) > 0;
        } catch (molecule_exception $e) {
            return false;
        }
    }

    /**
     * Check the ligands and where they are.
     *
     * @param array $data Entry.
     * @param geometry $geometry Geometry.
     * @return string Problem; empty if there is none.
     */
    private static function validate_ligands(array $data, geometry $geometry): string {
        $entries = $data['ligands'] ?? null;
        $ligands = is_array($entries) && array_is_list($entries) ? self::read_ligands($entries) : [];
        $names = array_map(static fn(?ligand $ligand): string => $ligand?->name ?? '', $ligands);
        $isvalid = $ligands && count($ligands) <= self::MAX_LIGANDS && !in_array('', $names, true)
            && count(array_unique($names)) === count($names);
        if (!$isvalid) {
            return get_string('errorcomplexligands', 'qtype_unichem', self::MAX_LIGANDS);
        }
        $positions = $data['positions'] ?? null;
        $sites = $geometry->get_site_names();
        $tokens = self::list_tokens($ligands, count($sites));
        $isfilled = is_array($positions) && count($positions) === count($sites) && !array_diff($sites, array_keys($positions))
            && array_filter($positions, static fn(mixed $token): bool => in_array($token, $tokens, true)) === $positions;
        if (!$isfilled) {
            $texts = ['sites' => implode(', ', $sites), 'ligands' => implode(', ', $tokens)];
            return get_string('errorcomplexpositions', 'qtype_unichem', $texts);
        }
        $key = self::make_key($data);
        if (!$key->has_possible_chelates($ligands)) {
            return get_string('errorcomplexchelate', 'qtype_unichem');
        }
        return isset($data['ask']['isomer']) && $key->get_isomer() === null
            ? get_string('errorcomplexisomer', 'qtype_unichem') : '';
    }

    /**
     * Read the ligands.
     *
     * @param array $entries Entries of the definition.
     * @return array<int, ligand|null> Null for those that are not valid.
     */
    public static function read_ligands(array $entries): array {
        return array_map(static fn(mixed $entry): ?ligand => ligand::from_data($entry), $entries);
    }

    /**
     * Everything that can be put at a position.
     *
     * @param ligand[] $ligands Ligands.
     * @param int $sites Number of positions.
     * @return string[]
     */
    public static function list_tokens(array $ligands, int $sites): array {
        return array_merge(...array_map(static fn(ligand $ligand): array => $ligand->get_tokens($sites), $ligands));
    }

    /**
     * The right complex.
     *
     * @param array $data Entry with valid positions.
     * @return arrangement
     */
    public static function make_key(array $data): arrangement {
        $geometry = geometry::from($data['geometry']);
        $tokens = array_map(static fn(string $site): string => $data['positions'][$site], $geometry->get_site_names());
        return new arrangement($geometry, $tokens);
    }
}
