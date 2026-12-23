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
 * Compares the arrows of two drawings of the same structure.
 *
 * Arrows become nodes of the graph that are bound to the atoms at their ends. Equal graphs then mean equal arrows, no matter
 * how the structure is turned and which of several equivalent atoms was used.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class arrow_graph {
    /** @var int[] Numbers of the nodes for arrows with a whole and with half a head; no element has them. */
    private const NODES = [900, 901];

    /** @var int[] Types of the lines from the node of an arrow: from an atom, from a bond, to an atom, to a bond. */
    private const LINES = [11, 12, 13, 14];

    /** @var molecule Structure. Double bonds stay where they were drawn. */
    private readonly molecule $molecule;

    /** @var array<int, int> Atom of the molecule by atom of the drawing, without hydrogen atoms that are only counted. */
    private readonly array $places;

    /** @var array<int, array<int, int>> Bond orders by both atoms of the drawing. */
    private readonly array $orders;

    /**
     * Constructor.
     *
     * @param drawing $drawing Drawing with arrows.
     * @param work_budget $budget Limit for the work, for all drawings that belong to one answer together.
     * @throws molecule_exception If the structure is not possible.
     */
    public function __construct(
        /** @var drawing Drawing with arrows. */
        private readonly drawing $drawing,
        /** @var work_budget Limit for the work. */
        private readonly work_budget $budget = new work_budget(),
    ) {
        $this->molecule = $drawing->to_molecule(false)->with_stereo([], []);
        $this->places = array_flip(array_map(static fn(atom $atom): int => $atom->source, $this->molecule->atoms));
        $orders = array_fill_keys(array_keys($drawing->atoms), []);
        foreach ($drawing->bonds as ['from' => $from, 'to' => $to, 'order' => $order]) {
            $orders[$from][$to] = $orders[$to][$from] = $order;
        }
        $this->orders = $orders;
    }

    /**
     * Number of arrows that both drawings have in common.
     *
     * @param self $other Other drawing.
     * @param bool $heads Whether whole and half heads are different.
     * @return int
     * @throws molecule_exception If the structure is too complex.
     */
    public function count_common(self $other, bool $heads = true): int {
        [$mine, $others] = [$this->get_arrows(), $other->get_arrows()];
        // Arrows without a partner of their own are left out first, which keeps the number of choices small.
        [$minekeys, $otherkeys] = [$this->get_single_keys($mine, $heads), $other->get_single_keys($others, $heads)];
        $mine = array_values(array_intersect_key($mine, array_intersect($minekeys, $otherkeys)));
        $others = array_values(array_intersect_key($others, array_intersect($otherkeys, $minekeys)));
        for ($size = min(count($mine), count($others)); $size > 1; $size--) {
            $wanted = [];
            foreach (self::choose($others, $size) as $choice) {
                $wanted[$other->get_key($choice, $heads)] = true;
            }
            foreach (self::choose($mine, $size) as $choice) {
                if (isset($wanted[$this->get_key($choice, $heads)])) {
                    return $size;
                }
            }
        }
        return $size;
    }

    /**
     * Arrows that another drawing does not have.
     *
     * @param self $other Other drawing.
     * @return int[] Indexes of the arrows of this drawing.
     */
    public function find_unshared(self $other): array {
        $open = array_count_values($other->get_single_keys($other->get_arrows(), true));
        $unshared = [];
        foreach ($this->get_single_keys($this->get_arrows(), true) as $index => $key) {
            if (($open[$key] ?? 0) > 0) {
                $open[$key]--;
            } else {
                $unshared[] = $index;
            }
        }
        return $unshared;
    }

    /**
     * Whether an arrow of this drawing points the wrong way compared with a right one.
     *
     * @param self $right Drawing with the right arrows.
     * @return bool
     * @throws molecule_exception If the structure is too complex.
     */
    public function has_reversed(self $right): bool {
        $known = $right->get_single_keys($right->get_arrows(), true);
        $wrong = array_diff($this->get_single_keys($this->get_arrows(), true), $known);
        $arrows = array_map(static fn(arrow $arrow): arrow => $arrow->reverse(), $this->drawing->arrows);
        $reversed = array_map(fn(arrow $arrow): string => $this->get_key([$this->simplify($arrow, [])], true), $arrows);
        return (bool)array_intersect(array_intersect_key($reversed, $wrong), $known);
    }

    /**
     * Arrows of the drawing, each written in only one way.
     *
     * @return arrow[]
     */
    private function get_arrows(): array {
        return array_map(fn(arrow $arrow): arrow => $this->simplify($arrow, $this->drawing->arrows), $this->drawing->arrows);
    }

    /**
     * Write an arrow in the usual way if there are several with the same meaning.
     *
     * @param arrow $arrow Arrow.
     * @param arrow[] $all All arrows.
     * @return arrow
     */
    private function simplify(arrow $arrow, array $all): arrow {
        if (count($arrow->sink) !== 1) {
            return $arrow;
        }
        [$sink] = $arrow->sink;
        $bound = array_values(array_filter($arrow->source, fn(int $atom): bool => isset($this->orders[$atom][$sink])));
        if (count($arrow->source) === 1) {
            // A lone pair that goes to a neighbour makes the bond between them stronger.
            return $bound ? $arrow->with_sink([$bound[0], $sink]) : $arrow;
        }
        if (in_array($sink, $arrow->source, true)) {
            return $arrow;
        }
        if (count($bound) === 1 && $this->orders[$arrow->source[0]][$arrow->source[1]] > 1) {
            // The same for a double bond next to the atom. A single bond moves its other atom instead, as in a hydride shift.
            return $arrow->with_sink([$bound[0], $sink]);
        }
        if ($arrow->half && !$bound) {
            // The new bond of a radical takes one electron from each side, and both arrows can point to either of them.
            foreach ($all as $other) {
                if ($other->half && $other->source === [$sink] && array_intersect($other->sink, $arrow->source)) {
                    return $arrow->with_sink(array_values(array_intersect($other->sink, $arrow->source)));
                }
            }
        }
        return $arrow;
    }

    /**
     * Keys of the arrows, each by itself.
     *
     * @param arrow[] $arrows Arrows.
     * @param bool $heads Whether whole and half heads are different.
     * @return string[]
     */
    private function get_single_keys(array $arrows, bool $heads): array {
        return array_map(fn(arrow $arrow): string => $this->get_key([$arrow], $heads), $arrows);
    }

    /**
     * Text that is equal for the same structure with the same arrows.
     *
     * @param arrow[] $arrows Arrows.
     * @param bool $heads Whether whole and half heads are different.
     * @return string
     */
    private function get_key(array $arrows, bool $heads): string {
        $atoms = $this->molecule->atoms;
        $bonds = $this->molecule->bonds;
        $places = $this->places;
        foreach ($arrows as $arrow) {
            foreach ([...$arrow->source, ...$arrow->sink] as $atom) {
                if (!isset($places[$atom])) {
                    // A hydrogen atom that is only counted becomes a node of its own.
                    $places[$atom] = count($atoms);
                    $atoms[] = new atom(1);
                    $bonds[] = new bond($places[array_key_first($this->orders[$atom])], $places[$atom], 1);
                }
            }
            $node = count($atoms);
            $atoms[] = new atom(self::NODES[$heads && $arrow->half ? 1 : 0]);
            $lines = [];
            foreach ([$arrow->source, $arrow->sink] as $end => $ends) {
                foreach ($ends as $atom) {
                    $lines[$places[$atom]][] = self::LINES[2 * $end + count($ends) - 1];
                }
            }
            foreach ($lines as $place => $types) {
                // An atom at both ends gets one line with both types.
                $bonds[] = new bond($place, $node, count($types) > 1 ? 20 * $types[0] + $types[1] : $types[0]);
            }
        }
        $keys = [];
        $budget = $this->budget->start();
        foreach ((new molecule($atoms, $bonds))->get_components() as $component) {
            $types = array_map(static fn(bond $bond): int => $bond->order, $component->bonds);
            $keys[] = labelling::find($component, $types, $budget)->certificate;
        }
        sort($keys, SORT_STRING);
        return implode('.', $keys);
    }

    /**
     * All ways to choose some of the arrows.
     *
     * @param arrow[] $arrows Arrows.
     * @param int $size Number to choose.
     * @return \Generator<arrow[]>
     */
    private static function choose(array $arrows, int $size): \Generator {
        for ($mask = 0; $mask < 1 << count($arrows); $mask++) {
            $choice = array_filter($arrows, static fn(int $index): bool => (bool)($mask >> $index & 1), ARRAY_FILTER_USE_KEY);
            if (count($choice) === $size) {
                yield $choice;
            }
        }
    }
}
