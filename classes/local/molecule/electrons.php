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
 * Electrons at the atoms of a molecule, and what arrows do to them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class electrons {
    /** @var string An arrow starts at an atom that has no electrons to give. */
    public const NONE = 'noelectrons';

    /** @var string An atom of the first two periods ends up with too many electrons. */
    public const OCTET = 'octet';

    /** @var int Stands for any number of electrons. */
    private const ANY = 1000;

    /**
     * Nonbonding electrons of an atom.
     *
     * @param molecule $molecule Molecule.
     * @param int $index Atom.
     * @return int|null Null for transition metals and the like.
     */
    public static function count_nonbonding(molecule $molecule, int $index): ?int {
        $atom = $molecule->atoms[$index];
        $valence = element::get_valence_electrons($atom->number);
        return $valence === null ? null : max(0, $valence - $atom->charge - $molecule->get_bond_sum($index));
    }

    /**
     * Whether the arrows of a drawing break a rule.
     *
     * @param drawing $drawing Drawing with arrows.
     * @return string|null One of the constants, null if there is no problem.
     * @throws molecule_exception If the structure is not possible.
     */
    public static function check_arrows(drawing $drawing): ?string {
        $molecule = $drawing->to_molecule(false);
        // Hydrogen atoms that are only counted have no other electrons than those of their bond.
        $free = array_fill_keys(array_keys($drawing->atoms), 0);
        $shells = array_fill_keys(array_keys($drawing->atoms), 2);
        $limits = $shells;
        foreach ($molecule->atoms as $index => $atom) {
            $free[$atom->source] = self::count_nonbonding($molecule, $index) ?? self::ANY;
            $shells[$atom->source] = $free[$atom->source] + 2 * $molecule->get_bond_sum($index);
            $limits[$atom->source] = $atom->number <= 2 ? 2 : ($atom->number <= 10 ? 8 : 2 * self::ANY);
        }
        foreach ($drawing->arrows as $arrow) {
            if (count($arrow->source) === 1) {
                $free[$arrow->source[0]] -= $arrow->half ? 1 : 2;
                if ($free[$arrow->source[0]] < 0) {
                    return self::NONE;
                }
            }
            foreach ($arrow->source as $atom) {
                $shells[$atom] -= 2;
            }
            // A lone pair that forms a bond still belongs to its atom.
            $shared = count($arrow->source) === 1 ? $arrow->source : [];
            foreach (array_unique([...$arrow->sink, ...$shared]) as $atom) {
                $shells[$atom] += 2;
            }
        }
        if (array_filter($drawing->arrows, static fn(arrow $arrow): bool => $arrow->half)) {
            return null;
        }
        foreach ($shells as $atom => $size) {
            if ($size > $limits[$atom]) {
                return self::OCTET;
            }
        }
        return null;
    }
}
