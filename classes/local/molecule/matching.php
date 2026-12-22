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
 * Pairs up as many neighbouring atoms as possible (blossom algorithm of Edmonds), to place double bonds.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class matching {
    /** @var array<int, int|null> Partner by atom. */
    private array $partners;

    /** @var array<int, int|null> Previous atom on the alternating path. */
    private array $previous;

    /** @var array<int, int> Base of the blossom of each atom. */
    private array $bases;

    /** @var int[] Atoms to visit. */
    private array $queue;

    /** @var array<int, bool> Atoms that were put into the queue. */
    private array $queued;

    /**
     * Constructor.
     *
     * @param int[][] $neighbours Neighbours by atom.
     */
    private function __construct(
        /** @var array<int, int[]> Neighbours by atom. */
        private readonly array $neighbours,
    ) {
        $this->partners = array_fill_keys(array_keys($neighbours), null);
    }

    /**
     * Pair up all atoms.
     *
     * @param int[][] $neighbours Neighbours by atom, listed in both directions.
     * @return array<int, int>|null Partner by atom, null if an atom would be left over.
     */
    public static function find_perfect(array $neighbours): ?array {
        $matching = new self($neighbours);
        foreach (array_keys($neighbours) as $atom) {
            if ($matching->partners[$atom] === null && !$matching->extend($atom)) {
                return null;
            }
        }
        return $matching->partners;
    }

    /**
     * Find a partner for an atom, moving other pairs if needed.
     *
     * @param int $root Atom without a partner.
     * @return bool Whether it has a partner now.
     */
    private function extend(int $root): bool {
        $atoms = array_keys($this->neighbours);
        $this->previous = array_fill_keys($atoms, null);
        $this->bases = array_combine($atoms, $atoms);
        $this->queue = [$root];
        $this->queued = [$root => true];
        for ($next = 0; $next < count($this->queue); $next++) {
            $atom = $this->queue[$next];
            foreach ($this->neighbours[$atom] as $neighbour) {
                $free = $this->visit($root, $atom, $neighbour);
                if ($free !== null) {
                    $this->swap_pairs($free);
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Follow a bond.
     *
     * @param int $root Start of the search.
     * @param int $atom Atom.
     * @param int $neighbour Its neighbour.
     * @return int|null The neighbour if it has no partner yet.
     */
    private function visit(int $root, int $atom, int $neighbour): ?int {
        if ($this->bases[$atom] === $this->bases[$neighbour] || $this->partners[$atom] === $neighbour) {
            return null;
        }
        $partner = $this->partners[$neighbour];
        if ($neighbour === $root || ($partner !== null && $this->previous[$partner] !== null)) {
            $this->shrink($atom, $neighbour);
        } else if ($this->previous[$neighbour] === null) {
            $this->previous[$neighbour] = $atom;
            if ($partner === null) {
                return $neighbour;
            }
            $this->enqueue($partner);
        }
        return null;
    }

    /**
     * Put an atom into the queue once.
     *
     * @param int $atom Atom.
     */
    private function enqueue(int $atom): void {
        if (!isset($this->queued[$atom])) {
            $this->queued[$atom] = true;
            $this->queue[] = $atom;
        }
    }

    /**
     * Treat an odd ring as one atom.
     *
     * @param int $first Atom of the ring.
     * @param int $second Its neighbour in the ring.
     */
    private function shrink(int $first, int $second): void {
        $base = $this->find_common_base($first, $second);
        $blossom = $this->mark_path($first, $base, $second) + $this->mark_path($second, $base, $first);
        foreach ($this->bases as $atom => $old) {
            if (isset($blossom[$old])) {
                $this->bases[$atom] = $base;
                $this->enqueue($atom);
            }
        }
    }

    /**
     * Where the paths of two atoms to the root meet.
     *
     * @param int $first Atom.
     * @param int $second Atom.
     * @return int
     */
    private function find_common_base(int $first, int $second): int {
        $passed = [];
        while (true) {
            $first = $this->bases[$first];
            $passed[$first] = true;
            if ($this->partners[$first] === null) {
                break;
            }
            $first = $this->previous[$this->partners[$first]];
        }
        while (!isset($passed[$this->bases[$second]])) {
            $second = $this->previous[$this->partners[$this->bases[$second]]];
        }
        return $this->bases[$second];
    }

    /**
     * Walk from an atom of an odd ring to its base.
     *
     * @param int $atom Atom.
     * @param int $base Base.
     * @param int $child Atom from which the path comes.
     * @return array<int, bool> Bases on the way as keys.
     */
    private function mark_path(int $atom, int $base, int $child): array {
        $marked = [];
        while ($this->bases[$atom] !== $base) {
            $partner = $this->partners[$atom];
            $marked[$this->bases[$atom]] = true;
            $marked[$this->bases[$partner]] = true;
            $this->previous[$atom] = $child;
            $child = $partner;
            $atom = $this->previous[$partner];
        }
        return $marked;
    }

    /**
     * Swap the pairs along the path to an atom.
     *
     * @param int|null $atom Atom at the end of the path.
     */
    private function swap_pairs(?int $atom): void {
        while ($atom !== null) {
            $previous = $this->previous[$atom];
            $next = $this->partners[$previous];
            $this->partners[$atom] = $previous;
            $this->partners[$previous] = $atom;
            $atom = $next;
        }
    }
}
