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
 * How a structure relates to the right one.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum similarity {
    // The same molecule.
    case SAME;

    // The mirror image.
    case ENANTIOMER;

    // The same bonds, but fewer stereocentres and double bonds have a configuration.
    case STEREO_MISSING;

    // The same bonds with another configuration.
    case STEREO_DIFFERENT;

    // The same molecular formula with other bonds.
    case ISOMER;

    // Another molecular formula.
    case DIFFERENT;

    /** @var int Largest number of ways to read the double bonds of an answer. */
    private const MAX_READINGS = 100;

    /**
     * Compare two molecules. Any geometry is right for double bonds that the right molecule leaves open.
     *
     * @param molecule $right Right molecule.
     * @param molecule $answer Molecule to check.
     * @param bool $stereo Whether stereochemistry counts.
     * @param work_budget $budget Limit for the work, shared by all molecules that belong to one answer.
     * @return self
     * @throws molecule_exception If a molecule is too complex.
     */
    public static function compare(
        molecule $right,
        molecule $answer,
        bool $stereo = true,
        work_budget $budget = new work_budget(),
    ): self {
        if ($right->get_formula() !== $answer->get_formula()) {
            return self::DIFFERENT;
        }
        $rightkey = canonicalizer::canonicalise($right, false, $budget)->key;
        if ($rightkey !== canonicalizer::canonicalise($answer, false, $budget)->key) {
            return self::ISOMER;
        }
        if (!$stereo) {
            return self::SAME;
        }
        $rightform = canonicalizer::canonicalise($right, true, $budget);
        $readings = self::get_readings($right, $answer, $budget);
        $forms = array_map(
            static fn(molecule $one): canonical_form => canonicalizer::canonicalise($one, true, $budget),
            $readings
        );
        $keys = array_column($forms, 'key');
        if (in_array($rightform->key, $keys, true)) {
            return self::SAME;
        }
        if (min(array_column($forms, 'stereocount')) < $rightform->stereocount) {
            return self::STEREO_MISSING;
        }
        foreach ($readings as $reading) {
            if (canonicalizer::canonicalise($reading->mirror(), true, $budget)->key === $rightform->key) {
                return self::ENANTIOMER;
            }
        }
        return self::STEREO_DIFFERENT;
    }

    /**
     * The molecule to check, without geometries of double bonds that the right one leaves open.
     *
     * A drawn double bond always shows a geometry, so it cannot be held against the answer. If some double bonds of the
     * right molecule have a geometry and others do not, every choice of them is a reading.
     *
     * @param molecule $right Right molecule.
     * @param molecule $answer Molecule to check, with the same bonds.
     * @param work_budget $budget Limit for the work.
     * @return molecule[] At least one.
     */
    private static function get_readings(molecule $right, molecule $answer, work_budget $budget): array {
        $wanted = count(self::get_geometries($right, $budget));
        $geometries = self::get_geometries($answer, $budget);
        if (count($geometries) <= $wanted) {
            return [$answer];
        }
        $choices = [[]];
        for ($size = 0; $size < $wanted; $size++) {
            $longer = [];
            foreach ($choices as $choice) {
                foreach (array_keys($geometries) as $bond) {
                    if ($bond > (array_key_last($choice) ?? -1) && count($longer) < self::MAX_READINGS) {
                        $longer[] = $choice + [$bond => $geometries[$bond]];
                    }
                }
            }
            $choices = $longer;
        }
        return array_map(static fn(array $choice): molecule => $answer->with_stereo($answer->centres, $choice), $choices);
    }

    /**
     * Geometries of double bonds that make a difference.
     *
     * @param molecule $molecule Molecule.
     * @param work_budget $budget Limit for the work.
     * @return array<int, array> By double bond, in rising order.
     */
    private static function get_geometries(molecule $molecule, work_budget $budget): array {
        $geometries = $molecule->geometries;
        ksort($geometries);
        if (!$geometries) {
            return [];
        }
        $count = static fn(array $some): int =>
            canonicalizer::canonicalise($molecule->with_stereo($molecule->centres, $some), true, $budget)->stereocount;
        $without = $count([]);
        return array_filter(
            $geometries,
            static fn(array $geometry, int $bond): bool => $count([$bond => $geometry]) > $without,
            ARRAY_FILTER_USE_BOTH
        );
    }
}
