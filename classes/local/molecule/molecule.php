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
 * Atoms, bonds and stereochemistry of a structure, possibly with several parts such as the ions of a salt.
 *
 * Bonds have whole orders. Objects do not change; they are made by {@see molecule_builder}.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class molecule {
    /** @var int Largest number of atoms, without hydrogen atoms that are only counted. */
    public const MAX_ATOMS = 250;

    /** @var int Stands for a counted hydrogen atom or a lone pair among the neighbours of a stereocentre. */
    public const IMPLICIT = -1;

    /** @var array<int, array<int, int>> Bond index by the indexes of both atoms. */
    public readonly array $neighbours;

    /**
     * Constructor.
     *
     * @param atom[] $atoms Atoms.
     * @param bond[] $bonds Bonds.
     * @param int[][] $centres Four neighbours by stereocentre. Seen from the first, the others run
     *     counterclockwise.
     * @param array[] $geometries By double bond: a neighbour of its first atom, one of its second atom, and
     *     whether they are on the same side.
     */
    public function __construct(
        /** @var atom[] Atoms. */
        public readonly array $atoms,
        /** @var bond[] Bonds. */
        public readonly array $bonds,
        /** @var array<int, int[]> Four neighbours by stereocentre, counterclockwise seen from the first. */
        public readonly array $centres = [],
        /** @var array<int, array> Neighbours at both ends and whether they are on the same side, by double bond. */
        public readonly array $geometries = [],
    ) {
        $neighbours = array_fill_keys(array_keys($atoms), []);
        foreach ($bonds as $index => $bond) {
            $neighbours[$bond->from][$bond->to] = $index;
            $neighbours[$bond->to][$bond->from] = $index;
        }
        $this->neighbours = $neighbours;
    }

    /**
     * The same atoms and bonds with other stereochemistry.
     *
     * @param int[][] $centres Stereocentres.
     * @param array[] $geometries Double bonds.
     * @return self
     */
    public function with_stereo(array $centres, array $geometries): self {
        return new self($this->atoms, $this->bonds, $centres, $geometries);
    }

    /**
     * The mirror image.
     *
     * @return self
     */
    public function mirror(): self {
        return $this->with_stereo(array_map([self::class, 'invert'], $this->centres), $this->geometries);
    }

    /**
     * The other configuration of a stereocentre.
     *
     * @param int[] $centre Four neighbours.
     * @return int[]
     */
    public static function invert(array $centre): array {
        return [$centre[0], $centre[1], $centre[3], $centre[2]];
    }

    /**
     * Sum of the bond orders of an atom, with its counted hydrogen atoms.
     *
     * @param int $index Atom.
     * @return int
     */
    public function get_bond_sum(int $index): int {
        $sum = $this->atoms[$index]->hydrogens;
        foreach ($this->neighbours[$index] as $bond) {
            $sum += $this->bonds[$bond]->order;
        }
        return $sum;
    }

    /**
     * Parts that are not connected by bonds.
     *
     * @return self[]
     */
    public function get_components(): array {
        $components = [];
        $seen = [];
        foreach (array_keys($this->atoms) as $start) {
            if (isset($seen[$start])) {
                continue;
            }
            $seen[$start] = true;
            $members = [$start];
            for ($next = 0; $next < count($members); $next++) {
                foreach (array_keys($this->neighbours[$members[$next]]) as $neighbour) {
                    if (!isset($seen[$neighbour])) {
                        $seen[$neighbour] = true;
                        $members[] = $neighbour;
                    }
                }
            }
            $components[] = $this->extract($members);
        }
        return $components;
    }

    /**
     * A molecule of some of the atoms. Bonds to other atoms are left out.
     *
     * @param int[] $members Indexes of the atoms in their new order.
     * @return self
     */
    public function extract(array $members): self {
        $places = array_flip($members) + [self::IMPLICIT => self::IMPLICIT];
        $atoms = array_map(fn(int $index): atom => $this->atoms[$index], $members);
        $bonds = $centres = $geometries = [];
        foreach ($this->bonds as $index => $bond) {
            if (!isset($places[$bond->from], $places[$bond->to])) {
                continue;
            }
            if (isset($this->geometries[$index])) {
                [$first, $second, $same] = $this->geometries[$index];
                $geometries[count($bonds)] = [$places[$first], $places[$second], $same];
            }
            $bonds[] = new bond($places[$bond->from], $places[$bond->to], $bond->order);
        }
        foreach ($this->centres as $index => $centre) {
            if (isset($places[$index])) {
                $centres[$places[$index]] = array_map(static fn(int $neighbour): int => $places[$neighbour], $centre);
            }
        }
        return new self($atoms, $bonds, $centres, $geometries);
    }

    /**
     * Molecular formula in the Hill order, with the charge, as in C2H3O2^-.
     *
     * @return string
     */
    public function get_formula(): string {
        $counts = [];
        $charge = 0;
        foreach ($this->atoms as $atom) {
            $symbol = element::get_symbol($atom->number);
            $counts[$symbol] = ($counts[$symbol] ?? 0) + 1;
            if ($atom->hydrogens) {
                $counts['H'] = ($counts['H'] ?? 0) + $atom->hydrogens;
            }
            $charge += $atom->charge;
        }
        ksort($counts);
        if (isset($counts['C'])) {
            $counts = array_intersect_key(['C' => $counts['C'], 'H' => $counts['H'] ?? 0], $counts) + $counts;
        }
        $formula = '';
        foreach ($counts as $symbol => $count) {
            $formula .= $symbol . ($count > 1 ? $count : '');
        }
        if ($charge) {
            $formula .= '^' . (abs($charge) > 1 ? abs($charge) : '') . ($charge > 0 ? '+' : '-');
        }
        return $formula;
    }
}
