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
 * Reactions that can be applied to any structure, so that a later step of a synthesis can be checked against the student's
 * own intermediate.
 *
 * A reaction is a list of patterns. Each has atoms, bonds between them and changes. An atom is given by its element and
 * conditions: h (smallest and largest number of hydrogen atoms), single (no double or triple bonds) and plain (apart from
 * the atoms of the pattern, only carbon neighbours). All places in a molecule react.
 *
 * The configuration is known only for atoms that keep their neighbours or are substituted with inversion. New stereocentres
 * and double bonds stay open.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reagent {
    /** @var int Largest number of products that are followed when a reaction can go more than one way. */
    private const MAX_PRODUCTS = 12;

    /** @var int Largest number of places that react. */
    private const MAX_STEPS = 20;

    /** @var array Hydroxy group at a carbon atom with single bonds. */
    private const ALCOHOL = ['bonds' => [[0, 1, 1]], 'atoms' => [[6, 'single' => true, 'h' => [1, 3]], [8, 'h' => [1, 1]]]];

    /** @var array Aldehyde or ketone. */
    private const CARBONYL = ['bonds' => [[0, 1, 2]], 'atoms' => [[6, 'plain' => true], [8]]];

    /** @var array Aldehyde. */
    private const ALDEHYDE = ['bonds' => [[0, 1, 2]], 'atoms' => [[6, 'plain' => true, 'h' => [1, 2]], [8]]];

    /** @var array Double bond between carbon atoms. */
    private const ALKENE = ['bonds' => [[0, 1, 2]], 'atoms' => [[6], [6]]];

    /** @var array Triple bond between carbon atoms. */
    private const ALKYNE = ['bonds' => [[0, 1, 3]], 'atoms' => [[6], [6]]];

    /** @var array Nitrile. */
    private const NITRILE = ['bonds' => [[0, 1, 3]], 'atoms' => [[6], [7]]];

    /** @var array Ester or carboxylic acid. */
    private const ACYL = ['bonds' => [[0, 1, 2], [0, 2, 1]], 'atoms' => [[6], [8], [8]]];

    /** @var array Alcohol to aldehyde or ketone. */
    private const OXIDATION = self::ALCOHOL + ['changes' => [['order', 0, 1, 1]]];

    /** @var array Aldehyde or ketone to alcohol. */
    private const REDUCTION = self::CARBONYL + ['changes' => [['order', 0, 1, -1]]];

    /** @var array<string, array[]> Patterns by the name of the reaction. */
    private const REACTIONS = [
        'pcc' => [self::OXIDATION],
        'jones' => [self::OXIDATION, self::ALDEHYDE + ['changes' => [['add', 0, 8, 1]]]],
        'nabh4' => [self::REDUCTION],
        'lialh4' => [
            self::ACYL + ['changes' => [['order', 0, 2, -1]]],
            ['bonds' => [[0, 1, 2], [0, 2, 1]], 'atoms' => [[6], [8], [7]], 'changes' => [['order', 0, 1, -2]]],
            self::NITRILE + ['changes' => [['order', 0, 1, -2]]],
            self::REDUCTION,
        ],
        'memgbr' => [self::CARBONYL + ['changes' => [['order', 0, 1, -1], ['add', 0, 6, 1]]]],
        'h2' => [
            self::ALKENE + ['changes' => [['order', 0, 1, -1]]],
            self::ALKYNE + ['changes' => [['order', 0, 1, -2]]],
        ],
        'lindlar' => [self::ALKYNE + ['changes' => [['order', 0, 1, -1]]]],
        'hydration' => [self::ALKENE + ['more' => true, 'changes' => [['order', 0, 1, -1], ['add', 0, 8, 1]]]],
        'hydroboration' => [self::ALKENE + ['less' => true, 'changes' => [['order', 0, 1, -1], ['add', 0, 8, 1]]]],
        'hcl' => [self::ALKENE + ['more' => true, 'changes' => [['order', 0, 1, -1], ['add', 0, 17, 1]]]],
        'hbr' => [self::ALKENE + ['more' => true, 'changes' => [['order', 0, 1, -1], ['add', 0, 35, 1]]]],
        'hbr_peroxide' => [self::ALKENE + ['less' => true, 'changes' => [['order', 0, 1, -1], ['add', 0, 35, 1]]]],
        'br2' => [self::ALKENE + ['changes' => [['order', 0, 1, -1], ['add', 0, 35, 1], ['add', 1, 35, 1]]]],
        'socl2' => [self::ALCOHOL + ['changes' => [['replace', 0, 17, 1]]]],
        'pbr3' => [self::ALCOHOL + ['changes' => [['replace', 0, 35, 1]]]],
        'naoh' => [
            ['bonds' => [[0, 1, 1]], 'atoms' => [[6, 'single' => true, 'h' => [1, 3]], [[17, 35, 53]]],
                'changes' => [['replace', 0, 8, 1]]],
        ],
        'nacn' => [
            ['bonds' => [[0, 1, 1]], 'atoms' => [[6, 'single' => true, 'h' => [1, 3]], [[17, 35, 53]]],
                'changes' => [['replace', 0, 6, 1], ['add', 2, 7, 3]]],
        ],
        'hydrolysis' => [
            ['bonds' => [[0, 1, 2], [0, 2, 1]], 'atoms' => [[6], [8], [[8, 17], 'h' => [0, 0]]],
                'changes' => [['order', 0, 2, -1], ['add', 0, 8, 1]]],
            self::NITRILE + ['changes' => [['order', 0, 1, -3], ['add', 0, 8, 2], ['add', 0, 8, 1]]],
        ],
        'methanol' => [
            ['bonds' => [[0, 1, 2], [0, 2, 1]], 'atoms' => [[6], [8], [8, 'h' => [1, 1]]], 'changes' => [['add', 2, 6, 1]]],
        ],
    ];

    /** @var atom[] Atoms. */
    private array $atoms;

    /** @var array<int, array<int, int>> Bond orders by both atoms. */
    private array $orders;

    /** @var array<int, int[]> Neighbours by stereocentre. */
    private array $centres;

    /** @var array[] Double bonds with both atoms, the neighbour of each and whether these are on the same side. */
    private array $geometries = [];

    /** @var array<int, true> Atoms at which something happened. */
    private array $changed = [];

    /**
     * Constructor.
     *
     * @param molecule $molecule Molecule.
     */
    private function __construct(molecule $molecule) {
        $this->atoms = $molecule->atoms;
        $this->centres = $molecule->centres;
        $this->orders = array_map(static fn(array $bonds): array =>
            array_map(static fn(int $bond): int => $molecule->bonds[$bond]->order, $bonds), $molecule->neighbours);
        foreach ($molecule->geometries as $index => $geometry) {
            $this->geometries[] = [$molecule->bonds[$index]->from, $molecule->bonds[$index]->to, ...$geometry];
        }
    }

    /**
     * Names of all reactions.
     *
     * @return string[]
     */
    public static function get_names(): array {
        return array_keys(self::REACTIONS);
    }

    /**
     * Apply a reaction.
     *
     * @param string $name Name of the reaction.
     * @param molecule $molecule Starting material.
     * @param work_budget $budget Limit for the work, shared by all molecules that belong to one answer.
     * @return array[] Possible results, each with the product and the canonical keys of the by-products. Empty if nothing
     *     reacts.
     * @throws molecule_exception If the molecule is too complex.
     */
    public static function apply(string $name, molecule $molecule, work_budget $budget = new work_budget()): array {
        $states = [new self($molecule)];
        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $next = [];
            $isdone = true;
            foreach ($states as $state) {
                $after = $state->react(self::REACTIONS[$name]);
                $isdone = $isdone && !$after;
                foreach ($after ?: [$state] as $one) {
                    // The same product can be reached at several places.
                    $next[canonicalizer::canonicalise($one->get_molecule(), true, $budget)->key] ??= $one;
                }
            }
            $states = array_slice(array_values($next), 0, self::MAX_PRODUCTS);
            if ($isdone) {
                break;
            }
        }
        $states = array_filter($states, static fn(self $state): bool => (bool)$state->changed);
        return array_values(array_map(static fn(self $state): array => $state->split($budget), $states));
    }

    /**
     * React at the first place that fits.
     *
     * @param array[] $patterns Patterns in the order they are tried.
     * @return self[] One result, or two if the atoms of a double bond are equally substituted. Empty if nothing fits.
     */
    private function react(array $patterns): array {
        $types = $this->get_types();
        foreach ($patterns as $pattern) {
            foreach ($this->find($pattern, $types) as $match) {
                $matches = [$match];
                [$one, $other] = array_map(fn(int $atom): int => $this->atoms[$atom]->hydrogens, $match);
                if (isset($pattern['more']) || isset($pattern['less'])) {
                    $isother = isset($pattern['more']) ? $one > $other : $one < $other;
                    $turned = array_reverse($match);
                    $matches = $one === $other ? [$match, $turned] : [$isother ? $turned : $match];
                }
                return array_map(fn(array $match): self => $this->change($pattern['changes'], $match), $matches);
            }
        }
        return [];
    }

    /**
     * Types of the bonds, so that aromatic rings do not react.
     *
     * @return array<int, array<int, int>> By both atoms.
     */
    private function get_types(): array {
        $molecule = $this->get_molecule();
        $types = aromaticity::get_bond_types($molecule, rings::get_sizes($molecule->neighbours));
        return array_map(static fn(array $bonds): array =>
            array_map(static fn(int $bond): int => $types[$bond], $bonds), $molecule->neighbours);
    }

    /**
     * Find the places where a pattern fits.
     *
     * @param array $pattern Pattern.
     * @param int[][] $types Bond types by both atoms.
     * @return \Generator<int[]> Atoms in the order of the pattern.
     */
    private function find(array $pattern, array $types): \Generator {
        foreach (array_keys($this->atoms) as $first) {
            $matches = [[$first]];
            // The other atoms of all patterns are neighbours of the first one.
            foreach ($pattern['bonds'] as [, , $type]) {
                $longer = [];
                foreach ($matches as $match) {
                    foreach (array_keys($types[$first], $type, true) as $neighbour) {
                        if (!in_array($neighbour, $match, true)) {
                            $longer[] = [...$match, $neighbour];
                        }
                    }
                }
                $matches = $longer;
            }
            foreach ($matches as $match) {
                $fits = array_map(
                    fn(array $wanted, int $atom): bool => $this->fits($atom, $wanted, $match),
                    $pattern['atoms'],
                    $match
                );
                if (!in_array(false, $fits, true)) {
                    yield $match;
                }
            }
        }
    }

    /**
     * Whether an atom meets the conditions of a pattern.
     *
     * @param int $index Atom.
     * @param array $wanted Conditions.
     * @param int[] $match All atoms of the pattern.
     * @return bool
     */
    private function fits(int $index, array $wanted, array $match): bool {
        $atom = $this->atoms[$index];
        [$min, $max] = $wanted['h'] ?? [0, 4];
        $isright = in_array($atom->number, (array)$wanted[0], true) && !$atom->charge;
        if (!$isright || $atom->hydrogens < $min || $atom->hydrogens > $max) {
            return false;
        }
        if (isset($wanted['single']) && max($this->orders[$index] ?: [1]) > 1) {
            return false;
        }
        $others = array_diff(array_keys($this->orders[$index]), $match);
        $strange = array_filter($others, fn(int $other): bool => $this->atoms[$other]->number !== 6);
        return !isset($wanted['plain']) || !$strange;
    }

    /**
     * Carry out the changes of a pattern.
     *
     * @param array[] $changes Changes.
     * @param int[] $match Atoms of the pattern; new atoms are added at the end.
     * @return self
     */
    private function change(array $changes, array $match): self {
        $product = clone $this;
        $product->changed[$match[0]] = true;
        foreach ($changes as [$kind, $place, $value, $order]) {
            $atom = $match[$place];
            if ($kind === 'order') {
                $product->set_order($atom, $match[$value], $this->orders[$atom][$match[$value]] + $order);
                continue;
            }
            $new = count($product->atoms);
            $match[] = $new;
            $product->atoms[] = new atom($value, 0, valence::get_valences($value)[0]);
            $product->orders[] = [];
            $centre = $product->centres[$atom] ?? null;
            if ($kind === 'replace') {
                $product->set_order($atom, $match[$order], 0);
            }
            $product->set_order($atom, $new, $kind === 'add' ? $order : 1);
            if ($kind === 'replace' && $centre) {
                $turned = array_map(static fn(int $neighbour): int => $neighbour === $match[$order] ? $new : $neighbour, $centre);
                $product->centres[$atom] = molecule::invert($turned);
            }
        }
        return $product;
    }

    /**
     * Change the order of a bond. Hydrogen atoms make up for it.
     *
     * @param int $from Atom.
     * @param int $to Atom.
     * @param int $order Bond order, 0 to remove the bond.
     */
    private function set_order(int $from, int $to, int $order): void {
        $change = $order - ($this->orders[$from][$to] ?? 0);
        foreach ([[$from, $to], [$to, $from]] as [$atom, $other]) {
            $old = $this->atoms[$atom];
            $this->atoms[$atom] = new atom($old->number, $old->charge, $old->hydrogens - $change, $old->isotope, $old->source);
            $this->orders[$atom][$other] = $order;
            if (!$order) {
                unset($this->orders[$atom][$other]);
            }
            unset($this->centres[$atom]);
        }
        $this->geometries = array_filter($this->geometries, static fn(array $geometry): bool =>
            !array_intersect([$from, $to], array_slice($geometry, 0, 2)));
    }

    /**
     * The molecule as it is now.
     *
     * @return molecule
     */
    private function get_molecule(): molecule {
        $bonds = $geometries = [];
        foreach ($this->orders as $from => $orders) {
            foreach ($orders as $to => $order) {
                if ($from < $to) {
                    $bonds[] = new bond($from, $to, $order);
                }
            }
        }
        $molecule = new molecule($this->atoms, $bonds);
        foreach ($this->geometries as [$from, $to, $first, $second, $same]) {
            $index = $molecule->neighbours[$from][$to];
            $geometries[$index] = $from < $to ? [$first, $second, $same] : [$second, $first, $same];
        }
        return $molecule->with_stereo($this->centres, $geometries);
    }

    /**
     * Tell the product from the by-products.
     *
     * @param work_budget $budget Limit for the work.
     * @return array Product, and canonical keys of the by-products.
     */
    private function split(work_budget $budget): array {
        $molecule = $this->get_molecule();
        $main = array_keys($this->changed);
        for ($next = 0; $next < count($main); $next++) {
            array_push($main, ...array_diff(array_keys($molecule->neighbours[$main[$next]]), $main));
        }
        $others = $molecule->extract(array_values(array_diff(array_keys($molecule->atoms), $main)))->get_components();
        return [
            $molecule->extract($main),
            array_map(static fn(molecule $other): string => canonicalizer::canonicalise($other, true, $budget)->key, $others),
        ];
    }
}
