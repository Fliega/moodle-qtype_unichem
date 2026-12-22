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
 * Bond orders and nonbonding electrons on a given skeleton, with the rules they have to follow.
 *
 * Counted hydrogen atoms always have one single bond.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lewis_structure {
    /**
     * Constructor.
     *
     * @param molecule $skeleton Molecule that gives the atoms, their hydrogen atoms and who is bound to whom.
     * @param int[] $orders Order by bond.
     * @param int[] $electrons Nonbonding electrons by atom.
     */
    public function __construct(
        /** @var molecule Atoms and connections. */
        private readonly molecule $skeleton,
        /** @var int[] Order by bond. */
        public readonly array $orders,
        /** @var int[] Nonbonding electrons by atom. */
        public readonly array $electrons,
    ) {
    }

    /**
     * The Lewis structure of a molecule.
     *
     * @param molecule $molecule Molecule.
     * @return self
     * @throws molecule_exception If an atom is not a main group element or has more bonds than electrons.
     */
    public static function from_molecule(molecule $molecule): self {
        $electrons = [];
        foreach ($molecule->atoms as $index => $atom) {
            $symbol = element::get_symbol($atom->number);
            $valence = element::get_valence_electrons($atom->number);
            if ($valence === null) {
                throw new molecule_exception('maingroup', $symbol);
            }
            $electrons[$index] = $valence - $atom->charge - $molecule->get_bond_sum($index);
            if ($electrons[$index] < 0) {
                throw new molecule_exception('electrons', $symbol);
            }
        }
        return new self($molecule, array_map(static fn(bond $bond): int => $bond->order, $molecule->bonds), $electrons);
    }

    /**
     * Sum of the bond orders of an atom.
     *
     * @param int $atom Atom.
     * @return int
     */
    private function get_bond_sum(int $atom): int {
        $sum = $this->skeleton->atoms[$atom]->hydrogens;
        foreach ($this->skeleton->neighbours[$atom] as $bond) {
            $sum += $this->orders[$bond];
        }
        return $sum;
    }

    /**
     * Valence electrons shown in the structure.
     *
     * @return int
     */
    public function count_electrons(): int {
        $hydrogens = array_sum(array_map(static fn(atom $atom): int => $atom->hydrogens, $this->skeleton->atoms));
        return array_sum($this->electrons) + 2 * (array_sum($this->orders) + $hydrogens);
    }

    /**
     * Formal charge by atom.
     *
     * @return int[]
     */
    public function get_charges(): array {
        $charges = [];
        foreach ($this->skeleton->atoms as $index => $atom) {
            $charges[$index] = element::get_valence_electrons($atom->number) - $this->electrons[$index]
                - $this->get_bond_sum($index);
        }
        return $charges;
    }

    /**
     * Number of atoms without a full shell or with too many electrons. From the third period on, more than eight are fine.
     *
     * @return int
     */
    public function count_shell_problems(): int {
        $problems = 0;
        foreach ($this->skeleton->atoms as $index => $atom) {
            $size = $this->electrons[$index] + 2 * $this->get_bond_sum($index);
            $full = $atom->number <= 2 ? 2 : 8;
            $problems += $size < $full || ($size > $full && $atom->number <= 10) ? 1 : 0;
        }
        return $problems;
    }

    /**
     * Text that is equal for structures that differ only in which of several equivalent atoms is which.
     *
     * @return string
     */
    public function get_key(): string {
        $charges = $this->get_charges();
        $atoms = $bonds = [];
        foreach ($this->skeleton->atoms as $index => $atom) {
            $atoms[] = new atom($atom->number, $charges[$index], $atom->hydrogens, $atom->isotope);
        }
        foreach ($this->skeleton->bonds as $index => $bond) {
            $bonds[] = new bond($bond->from, $bond->to, $this->orders[$index]);
        }
        return canonicalizer::canonicalise(new molecule($atoms, $bonds), false)->key;
    }

    /**
     * Text that is equal for structures with the same skeleton.
     *
     * @return string
     */
    public function get_skeleton_key(): string {
        $atoms = array_map(
            static fn(atom $atom): atom => new atom($atom->number, 0, $atom->hydrogens, $atom->isotope),
            $this->skeleton->atoms
        );
        $bonds = array_map(static fn(bond $bond): bond => new bond($bond->from, $bond->to, 1), $this->skeleton->bonds);
        return canonicalizer::canonicalise(new molecule($atoms, $bonds), false)->key;
    }
}
