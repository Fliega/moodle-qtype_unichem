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
 * Finds delocalised bonds, so that it does not matter which way the double bonds of a ring were drawn.
 *
 * A ring counts if all its atoms can take part and the number of electrons is 4n + 2. Carbonyl groups give no electrons, so
 * pyridone and tropone count. The number of electrons of an atom does not depend on the way the double bonds were drawn.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class aromaticity {
    /** @var int Largest ring that is checked; 18 is enough for porphyrins and annulenes. */
    private const MAX_RING = 18;

    /** @var int[] B, C, N, O, P, S, As, Se. */
    private const ELEMENTS = [5, 6, 7, 8, 15, 16, 33, 34];

    /** @var int[] Elements that pull the electrons out of a double bond: N, O, S, Se. */
    private const WITHDRAWING = [7, 8, 16, 34];

    /** @var array<int, array<int, int>> Neighbours by atom, only atoms and bonds that can take part. */
    private array $neighbours = [];

    /** @var array<int, int> Electrons by atom. */
    private array $electrons = [];

    /** @var array<int, int> Partner by atom that gives its electron from a double bond. */
    private array $partners = [];

    /**
     * Constructor.
     *
     * @param molecule $molecule Molecule.
     * @param int[] $sizes Smallest rings by bond.
     */
    private function __construct(
        /** @var molecule Molecule. */
        private readonly molecule $molecule,
        /** @var array<int, int> Smallest rings by bond. */
        private readonly array $sizes,
    ) {
    }

    /**
     * Types of all bonds.
     *
     * @param molecule $molecule Molecule.
     * @param int[] $sizes Smallest rings by bond, see {@see rings::get_sizes()}.
     * @return array<int, int> Bond orders or {@see bond::AROMATIC} by bond.
     */
    public static function get_bond_types(molecule $molecule, array $sizes): array {
        $types = array_map(static fn(bond $bond): int => $bond->order, $molecule->bonds);
        if (!$sizes) {
            return $types;
        }
        $search = new self($molecule, $sizes);
        $search->find_candidates();
        $search->remove_dead_ends();
        return $search->move_double_bonds($search->mark_rings($types));
    }

    /**
     * Find atoms that can take part.
     */
    private function find_candidates(): void {
        foreach (array_keys($this->molecule->atoms) as $index) {
            $electrons = $this->count_electrons($index);
            if ($electrons !== null) {
                $this->electrons[$index] = $electrons;
                $this->neighbours[$index] = [];
            }
        }
        foreach (array_keys($this->sizes) as $index) {
            $bond = $this->molecule->bonds[$index];
            if (isset($this->electrons[$bond->from], $this->electrons[$bond->to])) {
                $this->neighbours[$bond->from][$bond->to] = $index;
                $this->neighbours[$bond->to][$bond->from] = $index;
            }
        }
    }

    /**
     * Electrons an atom gives to a ring.
     *
     * @param int $index Atom.
     * @return int|null Null if it cannot take part.
     */
    private function count_electrons(int $index): ?int {
        $atom = $this->molecule->atoms[$index];
        $connections = count($this->molecule->neighbours[$index]) + $atom->hydrogens;
        if ($connections > 3 || !in_array($atom->number, self::ELEMENTS, true)) {
            return null;
        }
        $extra = $this->molecule->get_bond_sum($index) - $connections;
        if ($extra === 0) {
            return self::count_unbound_electrons($atom, $connections);
        }
        if ($extra > 1) {
            return null;
        }
        foreach ($this->molecule->neighbours[$index] as $neighbour => $bond) {
            if ($this->molecule->bonds[$bond]->order === 2) {
                break;
            }
        }
        if (isset($this->sizes[$bond])) {
            $this->partners[$index] = $neighbour;
            return 1;
        }
        $other = $this->molecule->atoms[$neighbour]->number;
        return $atom->number === 6 && in_array($other, self::WITHDRAWING, true) ? 0 : null;
    }

    /**
     * Electrons an atom without double bonds gives to a ring.
     *
     * @param atom $atom Atom.
     * @param int $connections Neighbours with hydrogen atoms.
     * @return int|null Null if it cannot take part.
     */
    private static function count_unbound_electrons(atom $atom, int $connections): ?int {
        return match ([$atom->number, $atom->charge, $connections]) {
            [5, 0, 3], [6, 1, 3] => 0,
            [6, -1, 3], [7, 0, 3], [15, 0, 3], [33, 0, 3], [7, -1, 2], [15, -1, 2], [8, 0, 2], [16, 0, 2], [34, 0, 2] => 2,
            default => null,
        };
    }

    /**
     * Remove atoms that are not in a ring of such atoms, and those with a double bond to a removed atom.
     */
    private function remove_dead_ends(): void {
        do {
            $before = count($this->neighbours);
            foreach ($this->neighbours as $index => $bonds) {
                $partner = $this->partners[$index] ?? null;
                if (count($bonds) >= 2 && ($partner === null || isset($this->neighbours[$partner]))) {
                    continue;
                }
                foreach (array_keys($this->neighbours[$index]) as $neighbour) {
                    unset($this->neighbours[$neighbour][$index]);
                }
                unset($this->neighbours[$index]);
            }
        } while (count($this->neighbours) < $before);
    }

    /**
     * Mark the bonds of rings with 4n + 2 electrons.
     *
     * @param int[] $types Bond types.
     * @return int[]
     */
    private function mark_rings(array $types): array {
        foreach ($this->neighbours as $middle => $bonds) {
            foreach (array_keys($bonds) as $start) {
                foreach (array_keys($bonds) as $end) {
                    if ($start >= $end) {
                        continue;
                    }
                    foreach (rings::get_shortest($this->neighbours, $middle, $start, $end, self::MAX_RING) as $ring) {
                        $types = $this->mark_ring($ring, $types);
                    }
                }
            }
        }
        return $types;
    }

    /**
     * Mark the bonds of a ring if it has 4n + 2 electrons.
     *
     * @param int[] $ring Atoms in order.
     * @param int[] $types Bond types.
     * @return int[]
     */
    private function mark_ring(array $ring, array $types): array {
        $electrons = array_sum(array_intersect_key($this->electrons, array_flip($ring)));
        if ($electrons % 4 === 2) {
            foreach ($ring as $place => $atom) {
                $types[$this->neighbours[$atom][$ring[$place + 1] ?? $ring[0]]] = bond::AROMATIC;
            }
        }
        return $types;
    }

    /**
     * Move double bonds between aromatic rings into the rings where possible, as in biphenylene.
     *
     * @param int[] $types Bond types.
     * @return int[]
     */
    private function move_double_bonds(array $types): array {
        $open = [];
        $between = [];
        foreach ($types as $index => $type) {
            $bond = $this->molecule->bonds[$index];
            if ($type === bond::AROMATIC) {
                $open[$bond->from][] = $bond->to;
                $open[$bond->to][] = $bond->from;
            } else if ($type === 2) {
                $between[$index] = $bond;
            }
        }
        $between = array_filter($between, static fn(bond $bond): bool => isset($open[$bond->from], $open[$bond->to]));
        if (!$between) {
            return $types;
        }
        $takespart = fn(int $atom): bool => isset($this->partners[$atom], $open[$this->partners[$atom]]);
        $open = array_filter($open, $takespart, ARRAY_FILTER_USE_KEY);
        $open = array_map(static fn(array $atoms): array => array_filter($atoms, $takespart), $open);
        return matching::find_perfect($open) === null ? $types : array_replace($types, array_fill_keys(array_keys($between), 1));
    }
}
