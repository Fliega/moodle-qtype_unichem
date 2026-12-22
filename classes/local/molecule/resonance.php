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
 * Finds the resonance structures of a molecule by moving electrons between neighbours.
 *
 * Atoms of the second period never get more than eight electrons. Structures that only separate charges, such as a carbonyl
 * group with C+ and O-, are not made.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class resonance {
    /** @var int Largest number of structures. */
    private const MAX_FORMS = 100;

    /** @var int[] Elements that take part: B, C, N, O, F, P, S, Cl. */
    private const ELEMENTS = [5, 6, 7, 8, 9, 15, 16, 17];

    /**
     * Constructor.
     *
     * @param molecule $molecule Molecule.
     */
    private function __construct(
        /** @var molecule Molecule. */
        private readonly molecule $molecule,
    ) {
    }

    /**
     * All resonance structures.
     *
     * @param molecule $molecule Molecule.
     * @return molecule[] Starts with the molecule itself.
     * @throws molecule_exception If the molecule is too complex.
     */
    public static function get_forms(molecule $molecule): array {
        $limit = self::count_charges($molecule) + 2;
        $forms = [self::describe($molecule) => $molecule];
        $queue = [$molecule];
        for ($next = 0; $next < count($queue); $next++) {
            foreach ((new self($queue[$next]))->get_moves() as $form) {
                $key = self::describe($form);
                if (isset($forms[$key]) || self::count_charges($form) > $limit) {
                    continue;
                }
                if (count($forms) >= self::MAX_FORMS) {
                    break 2;
                }
                $forms[$key] = $queue[] = $form;
            }
        }
        return $queue;
    }

    /**
     * Number of atoms with a charge.
     *
     * @param molecule $molecule Molecule.
     * @return int
     */
    private static function count_charges(molecule $molecule): int {
        return count(array_filter($molecule->atoms, static fn(atom $atom): bool => $atom->charge !== 0));
    }

    /**
     * Text that is different for each way to place the electrons. The atoms stay in order, so nothing has to be compared.
     *
     * @param molecule $molecule Molecule.
     * @return string
     */
    private static function describe(molecule $molecule): string {
        return implode(',', array_map(static fn(atom $atom): int => $atom->charge, $molecule->atoms)) . '|'
            . implode(',', array_map(static fn(bond $bond): int => $bond->order, $molecule->bonds));
    }

    /**
     * Structures that are one step away.
     *
     * @return molecule[]
     */
    private function get_moves(): array {
        $moves = [];
        foreach ($this->molecule->bonds as $index => $bond) {
            foreach ([[$bond->from, $bond->to], [$bond->to, $bond->from]] as [$atom, $middle]) {
                if (!$this->takes_part($atom) || !$this->takes_part($middle)) {
                    continue;
                }
                array_push($moves, ...$this->move_to_neighbour($index, $atom, $middle));
                if ($bond->order === 3) {
                    continue;
                }
                foreach ($this->molecule->neighbours[$middle] as $end => $other) {
                    if ($end !== $atom && $this->molecule->bonds[$other]->order > 1 && $this->takes_part($end)) {
                        array_push($moves, ...$this->move_double_bond($index, $other, $atom, $end));
                    }
                }
            }
        }
        return $moves;
    }

    /**
     * Whether an atom can take part.
     *
     * @param int $index Atom.
     * @return bool
     */
    private function takes_part(int $index): bool {
        return in_array($this->molecule->atoms[$index]->number, self::ELEMENTS, true);
    }

    /**
     * Whether an atom has room for two more electrons.
     *
     * @param int $index Atom.
     * @return bool
     */
    private function is_open(int $index): bool {
        $electrons = electrons::count_nonbonding($this->molecule, $index);
        return $electrons === 0 && $this->molecule->get_bond_sum($index) === 3;
    }

    /**
     * Move a lone pair into the bond to an open neighbour, or a second bond next to a positive atom back to it.
     *
     * @param int $bond Bond between both.
     * @param int $atom Atom that gives or gets the lone pair.
     * @param int $neighbour Neighbour.
     * @return molecule[]
     */
    private function move_to_neighbour(int $bond, int $atom, int $neighbour): array {
        $isdonor = $this->molecule->atoms[$atom]->number !== 6 && electrons::count_nonbonding($this->molecule, $atom) >= 2;
        if ($isdonor && $this->is_open($neighbour)) {
            return [$this->change([$bond => 1], [$atom => 1, $neighbour => -1])];
        }
        $isonium = $this->molecule->atoms[$atom]->number !== 6 && $this->molecule->atoms[$atom]->charge > 0;
        $iscarbon = $this->molecule->atoms[$neighbour]->number === 6 && $this->molecule->atoms[$neighbour]->charge === 0;
        $isnegative = min(array_map(static fn(atom $atom): int => $atom->charge, $this->molecule->atoms)) < 0;
        return $isonium && $iscarbon && !$isnegative && $this->molecule->bonds[$bond]->order === 2
            ? [$this->change([$bond => -1], [$atom => -1, $neighbour => 1])] : [];
    }

    /**
     * Move a double bond to the next pair of atoms.
     *
     * @param int $near Bond that gets stronger.
     * @param int $far Bond that gets weaker.
     * @param int $atom Atom at the end of the first bond.
     * @param int $end Atom at the end of the second bond.
     * @return molecule[]
     */
    private function move_double_bond(int $near, int $far, int $atom, int $end): array {
        $electrons = electrons::count_nonbonding($this->molecule, $atom);
        $orders = [$near => 1, $far => -1];
        $moves = [];
        if ($electrons >= 2 && $this->molecule->atoms[$atom]->charge <= 0 && $this->molecule->atoms[$end]->charge >= 0) {
            $moves[] = $this->change($orders, [$atom => 1, $end => -1]);
        }
        if ($this->is_open($atom) && $this->molecule->atoms[$end]->charge <= 0) {
            $moves[] = $this->change($orders, [$atom => -1, $end => 1]);
        }
        if ($electrons % 2 === 1) {
            $moves[] = $this->change($orders, []);
        }
        return $moves;
    }

    /**
     * The molecule with other bond orders and charges.
     *
     * @param int[] $orders Changes by bond.
     * @param int[] $charges Changes by atom.
     * @return molecule
     */
    private function change(array $orders, array $charges): molecule {
        [$atoms, $bonds] = [$this->molecule->atoms, $this->molecule->bonds];
        foreach ($charges as $index => $change) {
            $atom = $atoms[$index];
            $atoms[$index] = new atom($atom->number, $atom->charge + $change, $atom->hydrogens, $atom->isotope, $atom->source);
        }
        $touched = [];
        foreach ($orders as $index => $change) {
            $bond = $bonds[$index];
            $bonds[$index] = new bond($bond->from, $bond->to, $bond->order + $change);
            $touched += [$bond->from => true, $bond->to => true];
        }
        return new molecule(
            $atoms,
            $bonds,
            array_diff_key($this->molecule->centres, $touched),
            array_diff_key($this->molecule->geometries, $orders)
        );
    }
}
