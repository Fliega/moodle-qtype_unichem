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
 * Finds the atoms that two similar molecules have in common.
 *
 * The largest common part of two molecules is hard to find in general. This search grows common parts from pairs of atoms with
 * similar surroundings and keeps the best one, which is enough to show students where a structure differs.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class alignment {
    /** @var int Number of bonds up to which the surroundings of atoms are compared. */
    private const RADIUS = 5;

    /** @var int Largest number of pairs from which a common part is grown. */
    private const MAX_SEEDS = 40;

    /** @var int Largest number of pairs of neighbours that are looked at for all common parts together. */
    private const MAX_WORK = 60000;

    /** @var string[][] Surroundings of the atoms of both molecules, by molecule and atom, one text for each radius. */
    private readonly array $surroundings;

    /** @var int[][] Bond types of both molecules. */
    private readonly array $types;

    /** @var int Pairs of neighbours looked at so far. */
    private int $work = 0;

    /**
     * Constructor.
     *
     * @param molecule $right Right molecule.
     * @param molecule $answer Molecule to compare with it.
     */
    public function __construct(
        /** @var molecule Right molecule. */
        public readonly molecule $right,
        /** @var molecule Molecule to compare with it. */
        public readonly molecule $answer,
    ) {
        $types = $surroundings = [];
        foreach ([$answer, $right] as $molecule) {
            $types[] = $own = aromaticity::get_bond_types($molecule, rings::get_sizes($molecule->neighbours));
            $surroundings[] = self::describe($molecule, $own);
        }
        $this->types = $types;
        $this->surroundings = $surroundings;
    }

    /**
     * Describe the surroundings of all atoms.
     *
     * @param molecule $molecule Molecule.
     * @param int[] $types Bond types.
     * @return string[][] By atom, one text for each radius.
     */
    private static function describe(molecule $molecule, array $types): array {
        $current = array_map(static fn(atom $atom): string => "$atom->number $atom->charge $atom->isotope", $molecule->atoms);
        $all = array_map(static fn(string $text): array => [$text], $current);
        for ($radius = 1; $radius <= self::RADIUS; $radius++) {
            $next = [];
            foreach ($current as $atom => $text) {
                $around = [];
                foreach ($molecule->neighbours[$atom] as $neighbour => $bond) {
                    $around[] = $types[$bond] . $current[$neighbour];
                }
                sort($around, SORT_STRING);
                $next[$atom] = md5($text . implode('|', $around));
                $all[$atom][] = $next[$atom];
            }
            $current = $next;
        }
        return $all;
    }

    /**
     * How far the surroundings of two atoms are the same.
     *
     * @param int $atom Atom of the answer.
     * @param int $partner Atom of the right molecule.
     * @return int 0 if even the atoms differ.
     */
    private function get_likeness(int $atom, int $partner): int {
        return count(array_intersect_assoc($this->surroundings[0][$atom], $this->surroundings[1][$partner]));
    }

    /**
     * Whether two bonds are of the same type.
     *
     * @param int $bond Bond of the answer.
     * @param int $partner Bond of the right molecule.
     * @return bool
     */
    public function is_same_bond(int $bond, int $partner): bool {
        return $this->types[0][$bond] === $this->types[1][$partner];
    }

    /**
     * Pair up the atoms.
     *
     * @return array<int, int> Atoms of the right molecule by atom of the answer.
     */
    public function find_pairs(): array {
        $pairs = [];
        do {
            $before = count($pairs);
            $pairs = $this->extend($pairs);
        } while (count($pairs) > $before);
        return $pairs;
    }

    /**
     * Add the best further common part.
     *
     * @param int[] $pairs Pairs so far.
     * @return array<int, int> Pairs with the new ones.
     */
    private function extend(array $pairs): array {
        $seeds = [];
        $taken = array_flip($pairs);
        foreach (array_keys(array_diff_key($this->answer->atoms, $pairs)) as $atom) {
            foreach (array_keys(array_diff_key($this->right->atoms, $taken)) as $partner) {
                $likeness = $this->get_likeness($atom, $partner);
                if ($likeness) {
                    $seeds[] = [$likeness, $atom, $partner];
                }
            }
        }
        usort($seeds, static fn(array $one, array $other): int => $other[0] <=> $one[0]);
        $best = $pairs;
        $bestscore = -INF;
        $wanted = min(count($this->answer->atoms), count($this->right->atoms));
        foreach (array_slice($seeds, 0, self::MAX_SEEDS) as [, $atom, $partner]) {
            $grown = $this->grow($pairs, $atom, $partner);
            $score = $this->rate($grown);
            if ($score > $bestscore) {
                [$best, $bestscore] = [$grown, $score];
            }
            if ($this->work > self::MAX_WORK || $score >= 2 * $wanted + 2 * count($this->right->bonds)) {
                break;
            }
        }
        return $best;
    }

    /**
     * Grow a common part from a pair of atoms.
     *
     * @param int[] $pairs Pairs so far.
     * @param int $atom Atom of the answer.
     * @param int $partner Atom of the right molecule.
     * @return array<int, int> Pairs with the new ones.
     */
    private function grow(array $pairs, int $atom, int $partner): array {
        $pairs[$atom] = $partner;
        $taken = array_flip($pairs);
        $queue = [$atom];
        for ($next = 0; $next < count($queue); $next++) {
            foreach ($this->rank_neighbours($queue[$next], $pairs, $taken) as [, $one, $other]) {
                if (!isset($pairs[$one]) && !isset($taken[$other])) {
                    $pairs[$one] = $other;
                    $taken[$other] = $one;
                    $queue[] = $one;
                }
            }
        }
        return $pairs;
    }

    /**
     * Pairs of neighbours of a pair, the best ones first.
     *
     * @param int $atom Atom of the answer.
     * @param int[] $pairs Pairs so far.
     * @param int[] $taken The same by atom of the right molecule.
     * @return array[] Each with a rating, an atom of the answer and one of the right molecule.
     */
    private function rank_neighbours(int $atom, array $pairs, array $taken): array {
        $partner = $pairs[$atom];
        $ranked = [];
        foreach (array_diff_key($this->answer->neighbours[$atom], $pairs) as $one => $bond) {
            foreach (array_diff_key($this->right->neighbours[$partner], $taken) as $other => $rightbond) {
                $this->work++;
                $issame = $this->answer->atoms[$one]->number === $this->right->atoms[$other]->number;
                $rating = $this->get_likeness($one, $other) + ($issame ? 8 : 0)
                    + ($this->is_same_bond($bond, $rightbond) ? 4 : 0) + 6 * $this->count_shared($one, $other, $pairs);
                $ranked[] = [$rating, $one, $other];
            }
        }
        usort($ranked, static fn(array $one, array $other): int => $other[0] <=> $one[0]);
        return $ranked;
    }

    /**
     * Bonds of two atoms to pairs, minus those that only one of them has.
     *
     * @param int $atom Atom of the answer.
     * @param int $partner Atom of the right molecule.
     * @param int[] $pairs Pairs so far.
     * @return int
     */
    private function count_shared(int $atom, int $partner, array $pairs): int {
        $mine = array_values(array_intersect_key($pairs, $this->answer->neighbours[$atom]));
        $others = array_intersect(array_keys($this->right->neighbours[$partner]), $pairs);
        $shared = count(array_intersect($mine, $others));
        return 3 * $shared - count($mine) - count($others);
    }

    /**
     * Rate pairs by the atoms, bonds and configurations that are the same.
     *
     * @param int[] $pairs Pairs.
     * @return float
     */
    private function rate(array $pairs): float {
        $score = 0.0;
        foreach ($pairs as $atom => $partner) {
            $score += $this->surroundings[0][$atom][0] === $this->surroundings[1][$partner][0] ? 2 : 0;
        }
        foreach ($this->answer->bonds as $index => $bond) {
            $partner = $this->find_bond($bond, $pairs);
            if ($partner !== null) {
                $score += $this->is_same_bond($index, $partner) ? 2 : 1;
            }
        }
        return $score - 0.1 * count($this->find_turned($pairs));
    }

    /**
     * The bond of the right molecule between the partners of two atoms.
     *
     * @param bond $bond Bond of the answer.
     * @param int[] $pairs Pairs.
     * @return int|null Index, null if there is none.
     */
    public function find_bond(bond $bond, array $pairs): ?int {
        return $this->right->neighbours[$pairs[$bond->from] ?? -1][$pairs[$bond->to] ?? -1] ?? null;
    }

    /**
     * Atoms and double bonds of the answer whose configuration is another one than in the right molecule, or missing.
     *
     * @param int[] $pairs Pairs.
     * @return int[] Atoms of the answer. Double bonds are given with both atoms.
     */
    public function find_turned(array $pairs): array {
        $partners = array_flip($pairs);
        $turned = [];
        foreach ($this->right->centres as $partner => $centre) {
            $atom = $partners[$partner] ?? null;
            // The configuration says nothing if other atoms are bound.
            $isknown = !array_diff(array_diff($centre, [molecule::IMPLICIT]), $pairs);
            if ($atom === null || !$isknown || !$this->has_same_neighbours($atom, $partner, $pairs)) {
                continue;
            }
            $own = $this->answer->centres[$atom] ?? null;
            if ($own === null || self::is_odd($centre, array_map(static fn(int $one): int => $pairs[$one] ?? $one, $own))) {
                $turned[] = $atom;
            }
        }
        foreach ($this->answer->geometries as $index => $geometry) {
            $bond = $this->answer->bonds[$index];
            $partner = $this->find_bond($bond, $pairs);
            if ($partner !== null && $this->is_turned_bond($geometry, $index, $partner, $pairs)) {
                array_push($turned, $bond->from, $bond->to);
            }
        }
        return array_values(array_unique($turned));
    }

    /**
     * Whether an atom has the same neighbours in both molecules.
     *
     * @param int $atom Atom of the answer.
     * @param int $partner Atom of the right molecule.
     * @param int[] $pairs Pairs.
     * @return bool
     */
    private function has_same_neighbours(int $atom, int $partner, array $pairs): bool {
        $mine = array_map(
            static fn(int $one): int => $pairs[$one] ?? molecule::IMPLICIT,
            array_keys($this->answer->neighbours[$atom])
        );
        $others = array_keys($this->right->neighbours[$partner]);
        sort($mine);
        sort($others);
        return $mine === $others;
    }

    /**
     * Whether an odd number of swaps leads from one order to another.
     *
     * @param int[] $order Order of four neighbours.
     * @param int[] $other The same neighbours in another order.
     * @return bool
     */
    private static function is_odd(array $order, array $other): bool {
        $places = array_map(static fn(int $one): int|false => array_search($one, $other, true), array_values($order));
        $swaps = 0;
        foreach ($places as $index => $place) {
            foreach (array_slice($places, $index + 1) as $later) {
                $swaps += $later < $place ? 1 : 0;
            }
        }
        return $swaps % 2 === 1;
    }

    /**
     * Whether a double bond has the other geometry.
     *
     * @param array $geometry Geometry in the answer: a neighbour of each end, and whether they are on the same side.
     * @param int $index Bond of the answer.
     * @param int $partner Bond of the right molecule.
     * @param int[] $pairs Pairs.
     * @return bool False if the right molecule leaves it open, or if other atoms are bound.
     */
    private function is_turned_bond(array $geometry, int $index, int $partner, array $pairs): bool {
        [$first, $second, $issame] = $geometry;
        [$rightfirst, $rightsecond, $rightsame] = $this->right->geometries[$partner] ?? [null, null, null];
        $bond = $this->answer->bonds[$index];
        foreach ([$bond->from, $bond->to] as $atom) {
            if ($rightsame === null || !$this->has_same_neighbours($atom, $pairs[$atom], $pairs)) {
                return false;
            }
        }
        if ($this->right->bonds[$partner]->from !== $pairs[$bond->from]) {
            [$rightfirst, $rightsecond] = [$rightsecond, $rightfirst];
        }
        // Each end that is described by its other neighbour turns the description around.
        $isother = ($pairs[$first] !== $rightfirst) !== ($pairs[$second] !== $rightsecond);
        return ($issame !== $isother) !== $rightsame;
    }
}
