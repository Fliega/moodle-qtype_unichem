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
 * Finds the canonical form of a molecule.
 *
 * Marks that say nothing are dropped first: a wedge at an atom with two equal neighbours, or a geometry in a small ring.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class canonicalizer {
    /** @var int Double bonds in smaller rings have only one possible geometry. */
    private const MIN_GEOMETRY_RING = 8;

    /** @var int[] Elements that keep their configuration with a lone pair: P, S, As, Se. */
    private const PYRAMIDAL = [15, 16, 33, 34];

    /**
     * Find the canonical form.
     *
     * @param molecule $molecule Molecule.
     * @param bool $stereo Whether stereochemistry counts.
     * @param work_budget $budget Limit for the work, shared by all molecules that belong to one answer.
     * @return canonical_form
     * @throws molecule_exception If the molecule is too complex.
     */
    public static function canonicalise(
        molecule $molecule,
        bool $stereo = true,
        work_budget $budget = new work_budget(),
    ): canonical_form {
        $keys = $smiles = [];
        $count = 0;
        $budget->start();
        foreach ($molecule->get_components() as $component) {
            $sizes = rings::get_sizes($component->neighbours);
            $types = aromaticity::get_bond_types($component, $sizes);
            $component = $stereo ? self::clean_stereo($component, $types, $sizes, $budget) : $component->with_stereo([], []);
            $labelling = labelling::find($component, $types, $budget);
            $keys[] = $labelling->certificate;
            $smiles[] = smiles_writer::write($component, $types, $labelling->ranks);
            $count += count($component->centres) + count($component->geometries);
        }
        sort($keys, SORT_STRING);
        sort($smiles, SORT_STRING);
        return new canonical_form(implode('.', $keys), implode('.', $smiles), $count);
    }

    /**
     * Drop stereochemistry that says nothing.
     *
     * @param molecule $molecule Molecule in one part.
     * @param int[] $types Bond types.
     * @param int[] $sizes Smallest rings by bond.
     * @param work_budget $budget Limit for the work.
     * @return molecule
     */
    private static function clean_stereo(molecule $molecule, array $types, array $sizes, work_budget $budget): molecule {
        $molecule = $molecule->with_stereo(
            array_filter(
                $molecule->centres,
                static fn(int $atom): bool => self::can_be_centre($molecule, $atom),
                ARRAY_FILTER_USE_KEY
            ),
            array_filter(
                $molecule->geometries,
                static fn(int $bond): bool => self::can_have_geometry($molecule, $bond, $types, $sizes),
                ARRAY_FILTER_USE_KEY
            )
        );
        if (!$molecule->centres && !$molecule->geometries) {
            return $molecule;
        }
        $classes = labelling::get_classes($molecule->with_stereo([], []), $types, $budget);
        do {
            // A dropped mark can make the neighbours of another one equal.
            $before = $molecule;
            $molecule = self::drop_empty_centres($molecule, $types, $classes, $budget);
            $molecule = self::drop_empty_geometries($molecule, $types, $classes, $budget);
        } while ($molecule !== $before);
        return $molecule;
    }

    /**
     * Whether an atom can be a stereocentre.
     *
     * @param molecule $molecule Molecule.
     * @param int $index Atom.
     * @return bool
     */
    private static function can_be_centre(molecule $molecule, int $index): bool {
        $atom = $molecule->atoms[$index];
        $neighbours = count($molecule->neighbours[$index]);
        $implicit = count(array_keys($molecule->centres[$index], molecule::IMPLICIT, true));
        if ($atom->hydrogens > 1 || $neighbours < 3 || $neighbours + $implicit !== 4) {
            return false;
        }
        // Amines turn inside out, so only four neighbours fix the configuration of nitrogen.
        return $neighbours + $atom->hydrogens === 4 || in_array($atom->number, self::PYRAMIDAL, true);
    }

    /**
     * Whether a double bond can have a geometry.
     *
     * @param molecule $molecule Molecule.
     * @param int $index Bond.
     * @param int[] $types Bond types.
     * @param int[] $sizes Smallest rings by bond.
     * @return bool
     */
    private static function can_have_geometry(molecule $molecule, int $index, array $types, array $sizes): bool {
        if ($types[$index] !== 2 || ($sizes[$index] ?? self::MIN_GEOMETRY_RING) < self::MIN_GEOMETRY_RING) {
            return false;
        }
        foreach ([$molecule->bonds[$index]->from, $molecule->bonds[$index]->to] as $end) {
            foreach ($molecule->neighbours[$end] as $bond) {
                if ($bond !== $index && in_array($types[$bond], [2, 3], true)) {
                    return false;
                }
            }
            if ($molecule->atoms[$end]->hydrogens > 1 || count($molecule->neighbours[$end]) > 3) {
                return false;
            }
        }
        return true;
    }

    /**
     * Drop stereocentres that look the same in both configurations.
     *
     * @param molecule $molecule Molecule.
     * @param int[] $types Bond types.
     * @param int[] $classes Classes of atoms that differ for sure.
     * @param work_budget $budget Limit for the work.
     * @return molecule The same object if nothing was dropped.
     */
    private static function drop_empty_centres(
        molecule $molecule,
        array $types,
        array $classes,
        work_budget $budget,
    ): molecule {
        foreach ($molecule->centres as $atom => $centre) {
            $values = array_map(static fn(int $neighbour): int => $classes[$neighbour] ?? molecule::IMPLICIT, $centre);
            if (count(array_unique($values)) === 4) {
                continue;
            }
            $other = array_replace($molecule->centres, [$atom => molecule::invert($centre)]);
            $changed = $molecule->with_stereo($other, $molecule->geometries);
            if (self::is_same($molecule, $changed, $types, [$atom], $budget)) {
                $molecule = $molecule->with_stereo(array_diff_key($molecule->centres, [$atom => 0]), $molecule->geometries);
            }
        }
        return $molecule;
    }

    /**
     * Drop geometries that look the same both ways.
     *
     * @param molecule $molecule Molecule.
     * @param int[] $types Bond types.
     * @param int[] $classes Classes of atoms that differ for sure.
     * @param work_budget $budget Limit for the work.
     * @return molecule The same object if nothing was dropped.
     */
    private static function drop_empty_geometries(
        molecule $molecule,
        array $types,
        array $classes,
        work_budget $budget,
    ): molecule {
        foreach ($molecule->geometries as $index => [$first, $second, $same]) {
            $bond = $molecule->bonds[$index];
            $distinct = true;
            foreach ([[$bond->from, $bond->to], [$bond->to, $bond->from]] as [$end, $partner]) {
                $neighbours = array_diff(array_keys($molecule->neighbours[$end]), [$partner]);
                $values = array_map(static fn(int $neighbour): int => $classes[$neighbour], $neighbours);
                $distinct = $distinct && count(array_unique($values)) === count($values);
            }
            if ($distinct) {
                continue;
            }
            $other = array_replace($molecule->geometries, [$index => [$first, $second, !$same]]);
            $changed = $molecule->with_stereo($molecule->centres, $other);
            if (self::is_same($molecule, $changed, $types, [$bond->from, $bond->to], $budget)) {
                $molecule = $molecule->with_stereo($molecule->centres, array_diff_key($molecule->geometries, [$index => 0]));
            }
        }
        return $molecule;
    }

    /**
     * Whether two molecules are the same when some atoms stay in place.
     *
     * @param molecule $first Molecule.
     * @param molecule $second Molecule with the same atoms and bonds.
     * @param int[] $types Bond types.
     * @param int[] $fixed Atoms that stay in place.
     * @param work_budget $budget Limit for the work.
     * @return bool
     */
    private static function is_same(
        molecule $first,
        molecule $second,
        array $types,
        array $fixed,
        work_budget $budget,
    ): bool {
        return labelling::find($first, $types, $budget, $fixed)->certificate
            === labelling::find($second, $types, $budget, $fixed)->certificate;
    }
}
