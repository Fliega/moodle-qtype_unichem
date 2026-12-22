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

/**
 * How many bonds an atom can have.
 *
 * A charged atom behaves like the neutral element with the same number of electrons: N+ like C, O- like F, P- like S.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class valence {
    /** @var string The atom has more bonds than it can have. */
    public const EXCEEDED = 'exceeded';

    /** @var string The atom has fewer bonds than usual, as in radicals and carbenes. */
    public const OPEN = 'open';

    /** @var array<int, int[]> Valences of main group elements in rising order. 0 stands for a bare proton. */
    private const VALENCES = [
        0 => [0], 1 => [1], 2 => [0],
        3 => [1], 4 => [2], 5 => [3], 6 => [4], 7 => [3], 8 => [2], 9 => [1], 10 => [0],
        11 => [1], 12 => [2], 13 => [3], 14 => [4], 15 => [3, 5], 16 => [2, 4, 6], 17 => [1, 3, 5, 7], 18 => [0],
        19 => [1], 20 => [2], 31 => [3], 32 => [4], 33 => [3, 5], 34 => [2, 4, 6], 35 => [1, 3, 5, 7], 36 => [0, 2],
        37 => [1], 38 => [2], 49 => [1, 3], 50 => [2, 4], 51 => [3, 5], 52 => [2, 4, 6], 53 => [1, 3, 5, 7],
        54 => [0, 2, 4, 6, 8],
        55 => [1], 56 => [2], 81 => [1, 3], 82 => [2, 4], 83 => [3, 5],
    ];

    /** @var int[] Elements that get hydrogen atoms where bonds are missing in a drawing. */
    private const FILLED_UP = [5, 6, 7, 8, 9, 14, 15, 16, 17, 32, 33, 34, 35, 52, 53];

    /**
     * Valences of an atom.
     *
     * @param int $number Atomic number.
     * @param int $charge Formal charge.
     * @return int[] In rising order; empty if any number of bonds is accepted, as for transition metals.
     */
    public static function get_valences(int $number, int $charge = 0): array {
        return isset(self::VALENCES[$number]) ? self::VALENCES[$number - $charge] ?? [] : [];
    }

    /**
     * Bonds missing to the next valence.
     *
     * @param int[] $valences Valences in rising order.
     * @param int $bonds Sum of the bond orders.
     * @return int 0 if no valence is large enough.
     */
    public static function get_missing(array $valences, int $bonds): int {
        foreach ($valences as $valence) {
            if ($valence >= $bonds) {
                return $valence - $bonds;
            }
        }
        return 0;
    }

    /**
     * Whether missing bonds of an element stand for hydrogen atoms.
     *
     * @param int $number Atomic number.
     * @return bool
     */
    public static function is_filled_up(int $number): bool {
        return in_array($number, self::FILLED_UP, true);
    }

    /**
     * The table for the drawing area in the browser.
     *
     * @return array
     */
    public static function export(): array {
        return ['symbols' => element::get_all_symbols(), 'valences' => (object)self::VALENCES, 'filled' => self::FILLED_UP];
    }

    /**
     * Find atoms with an unusual number of bonds.
     *
     * @param molecule $molecule Molecule.
     * @return array<int, string> {@see valence::EXCEEDED} or {@see valence::OPEN} by the index of the atom.
     */
    public static function check(molecule $molecule): array {
        $problems = [];
        foreach ($molecule->atoms as $index => $atom) {
            $valences = self::get_valences($atom->number, $atom->charge);
            $bonds = $molecule->get_bond_sum($index);
            if (!$valences || in_array($bonds, $valences, true)) {
                continue;
            }
            $problems[$index] = $bonds > max($valences) ? self::EXCEEDED : self::OPEN;
        }
        return $problems;
    }
}
