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
 * Finds places for the atoms of a structure in the plane.
 *
 * Rings become regular polygons and chains zigzag lines. The length of a bond is 1 and the y axis points up.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class layout {
    /** @var float Atoms that are not bound and closer than this overlap. */
    private const TOO_CLOSE = 0.75;

    /** @var int Structures with more atoms are not improved further, to limit the work. */
    private const MAX_IMPROVED = 80;

    /** @var int Steps for moving atoms apart. */
    private const RELAX_STEPS = 150;

    /** @var float Distance that atoms keep if they are not bound. */
    private const ROOM = 1.6;

    /** @var array<int, float[]> Places x and y by atom. */
    private array $places = [];

    /** @var array<int, array<int, int>> Bonds in rings by the indexes of both atoms. */
    private array $ringbonds = [];

    /**
     * Constructor.
     *
     * @param int[][] $neighbours Bond index by the indexes of both atoms.
     * @param bond[] $bonds Bonds.
     */
    private function __construct(
        /** @var array<int, array<int, int>> Bond index by the indexes of both atoms. */
        private readonly array $neighbours,
        /** @var bond[] Bonds. */
        private readonly array $bonds,
    ) {
        $sizes = rings::get_sizes($neighbours);
        foreach ($neighbours as $atom => $list) {
            $this->ringbonds[$atom] = array_filter($list, static fn(int $bond): bool => isset($sizes[$bond]));
        }
    }

    /**
     * Place the atoms.
     *
     * @param int[][] $neighbours Bond index by the indexes of both atoms.
     * @param bond[] $bonds Bonds.
     * @param array[] $geometries Geometry by double bond, see {@see molecule}.
     * @param bool $relaxed Whether atoms that overlap may move out of the regular pattern.
     * @return array<int, float[]> Places x and y by atom.
     */
    public static function place(array $neighbours, array $bonds, array $geometries, bool $relaxed = true): array {
        $layout = new self($neighbours, $bonds);
        $all = [];
        $right = null;
        foreach ($layout->get_parts() as $part) {
            $layout->places = [];
            $layout->place_part($part);
            $layout->turn_double_bonds($geometries);
            $layout->spread();
            if ($relaxed && self::count_overlaps($layout->places)) {
                $before = $layout->places;
                $layout->places = $layout->relax($before);
                // Atoms on top of each other are better than a wrong double bond.
                $layout->places = $layout->find_wrong_bonds($geometries) ? $before : $layout->places;
            }
            $columns = array_column($layout->places, 0);
            $shift = $right === null ? 0.0 : $right + 1.5 - min($columns);
            foreach ($layout->places as $atom => [$x, $y]) {
                $all[$atom] = [$x + $shift, $y];
            }
            $right = max($columns) + $shift;
        }
        ksort($all);
        return $all;
    }

    /**
     * Atoms of each part that is connected by bonds.
     *
     * @return int[][]
     */
    private function get_parts(): array {
        $parts = $seen = [];
        foreach (array_keys($this->neighbours) as $atom) {
            if (!isset($seen[$atom])) {
                $parts[] = $members = self::reach($this->neighbours, $atom);
                $seen += array_flip($members);
            }
        }
        return $parts;
    }

    /**
     * Atoms that can be reached over bonds.
     *
     * @param int[][] $neighbours Bond index by the indexes of both atoms.
     * @param int $start Atom to start from.
     * @param int|null $avoid Atom that is not passed.
     * @return int[]
     */
    private static function reach(array $neighbours, int $start, ?int $avoid = null): array {
        $seen = [$start => true];
        $members = [$start];
        for ($next = 0; $next < count($members); $next++) {
            foreach (array_keys($neighbours[$members[$next]]) as $atom) {
                if ($atom !== $avoid && !isset($seen[$atom])) {
                    $seen[$atom] = true;
                    $members[] = $atom;
                }
            }
        }
        return $members;
    }

    /**
     * Place the atoms of a connected part, starting with its largest ring system or the end of a chain.
     *
     * @param int[] $part Atoms.
     */
    private function place_part(array $part): void {
        $queue = [];
        foreach ($part as $atom) {
            $system = $this->ringbonds[$atom] ? self::reach($this->ringbonds, $atom) : [];
            $queue = count($system) > count($queue) ? $system : $queue;
        }
        if ($queue) {
            $this->places = $this->place_rings($queue);
        } else {
            $ends = array_filter($part, fn(int $atom): bool => count($this->neighbours[$atom]) < 2);
            $queue = [reset($ends)];
            $this->places = [$queue[0] => [0.0, 0.0]];
        }
        for ($next = 0; $next < count($queue); $next++) {
            array_push($queue, ...$this->place_neighbours($queue[$next]));
        }
    }

    /**
     * Place the neighbours of an atom that have no place yet, with the ring systems they belong to.
     *
     * @param int $atom Atom.
     * @return int[] Atoms that were placed.
     */
    private function place_neighbours(int $atom): array {
        $new = array_values(array_filter(
            array_keys($this->neighbours[$atom]),
            fn(int $neighbour): bool => !isset($this->places[$neighbour])
        ));
        $placed = [];
        foreach ($this->get_angles($atom, count($new)) as $index => $angle) {
            $neighbour = $new[$index];
            $place = self::move($this->places[$atom], $angle);
            if (!$this->ringbonds[$neighbour]) {
                $this->places[$neighbour] = $place;
                $placed[] = $neighbour;
                continue;
            }
            $system = self::reach($this->ringbonds, $neighbour);
            $places = $this->place_rings($system);
            $turn = $angle + M_PI - self::get_free_angle($places, $neighbour, array_keys($this->ringbonds[$neighbour]));
            [$centrex, $centrey] = $places[$neighbour];
            foreach ($places as $member => [$x, $y]) {
                [$x, $y] = [$x - $centrex, $y - $centrey];
                $this->places[$member] = [
                    $place[0] + $x * cos($turn) - $y * sin($turn),
                    $place[1] + $x * sin($turn) + $y * cos($turn),
                ];
            }
            array_push($placed, ...$system);
        }
        return $placed;
    }

    /**
     * Directions for new neighbours of an atom.
     *
     * @param int $atom Atom.
     * @param int $count Number of new neighbours.
     * @return float[]
     */
    private function get_angles(int $atom, int $count): array {
        $placed = array_keys(array_intersect_key($this->neighbours[$atom], $this->places));
        if ($count === 0) {
            return [];
        }
        if (!$placed) {
            // A chain starts to the upper right; an atom in the middle has its neighbours all around.
            return array_map(static fn(int $index): float => M_PI / 6 + $index * 2 * M_PI / $count, range(0, $count - 1));
        }
        [$start, $gap] = self::get_gap($this->places, $atom, $placed);
        if (count($placed) === 1 && $count === 1 && !$this->is_straight($atom)) {
            $options = [$start + 2 * M_PI / 3, $start - 2 * M_PI / 3];
            $crowding = array_map(
                fn(float $angle): float => $this->get_crowding(self::move($this->places[$atom], $angle)),
                $options
            );
            return [$crowding[0] <= $crowding[1] + 1e-6 ? $options[0] : $options[1]];
        }
        return array_map(static fn(int $index): float => $start + $gap * $index / ($count + 1), range(1, $count));
    }

    /**
     * Whether both bonds of an atom are in one line, as at triple bonds.
     *
     * @param int $atom Atom.
     * @return bool
     */
    private function is_straight(int $atom): bool {
        $orders = array_map(fn(int $bond): int => $this->bonds[$bond]->order, $this->neighbours[$atom]);
        return in_array(3, $orders, true) || array_sum($orders) === 4;
    }

    /**
     * Largest gap between the bonds of an atom.
     *
     * @param float[][] $places Places by atom.
     * @param int $atom Atom.
     * @param int[] $neighbours Neighbours with a place, at least one.
     * @return float[] Angle at which the gap starts, and its size.
     */
    private static function get_gap(array $places, int $atom, array $neighbours): array {
        $angles = array_map(static fn(int $neighbour): float => atan2(
            $places[$neighbour][1] - $places[$atom][1],
            $places[$neighbour][0] - $places[$atom][0]
        ), $neighbours);
        sort($angles);
        $best = [0.0, 0.0];
        foreach ($angles as $index => $angle) {
            $gap = ($angles[$index + 1] ?? $angles[0] + 2 * M_PI) - $angle;
            $best = $gap > $best[1] + 1e-9 ? [$angle, $gap] : $best;
        }
        return $best;
    }

    /**
     * Middle of the largest gap between the bonds of an atom.
     *
     * @param float[][] $places Places by atom.
     * @param int $atom Atom.
     * @param int[] $neighbours Neighbours with a place, at least one.
     * @return float
     */
    private static function get_free_angle(array $places, int $atom, array $neighbours): float {
        [$start, $gap] = self::get_gap($places, $atom, $neighbours);
        return $start + $gap / 2;
    }

    /**
     * Place at the end of a bond.
     *
     * @param float[] $from Start of the bond.
     * @param float $angle Direction.
     * @param float $length Length.
     * @return float[]
     */
    private static function move(array $from, float $angle, float $length = 1.0): array {
        return [$from[0] + $length * cos($angle), $from[1] + $length * sin($angle)];
    }

    /**
     * How close a place is to the atoms that have one.
     *
     * @param float[] $place Place.
     * @param float[][]|null $places Places of the atoms, null for all placed so far.
     * @return float Larger if it is closer.
     */
    private function get_crowding(array $place, ?array $places = null): float {
        $sum = 0.0;
        foreach ($places ?? $this->places as [$x, $y]) {
            $sum += 1 / (0.01 + ($x - $place[0]) ** 2 + ($y - $place[1]) ** 2);
        }
        return $sum;
    }

    /**
     * Place a ring system.
     *
     * @param int[] $system Atoms.
     * @return array<int, float[]> Places by atom.
     */
    private function place_rings(array $system): array {
        $rings = $this->get_rings($system);
        $places = [];
        while ($rings) {
            // Rings that share a bond come before bridges, and those before rings that share only one atom.
            $best = $bestrank = null;
            foreach ($rings as $index => $ring) {
                $shared = count(array_intersect_key(array_flip($ring), $places));
                $rank = $shared === 2 ? 100 : $shared;
                if ($best === null || $rank > $bestrank) {
                    [$best, $bestrank] = [$index, $rank];
                }
            }
            $places = $this->place_ring($rings[$best], $places);
            unset($rings[$best]);
        }
        return self::count_overlaps($places) ? $this->relax($places) : $places;
    }

    /**
     * Move atoms that overlap apart, as if bonds were springs and atoms pushed each other away.
     *
     * @param float[][] $places Places by atom.
     * @return array<int, float[]> New places; the same if there are too many atoms.
     */
    private function relax(array $places): array {
        if (count($places) > self::MAX_IMPROVED) {
            return $places;
        }
        $atoms = array_keys($places);
        for ($step = 0; $step < self::RELAX_STEPS; $step++) {
            $moves = array_fill_keys($atoms, [0.0, 0.0]);
            foreach ($atoms as $index => $one) {
                foreach (array_slice($atoms, $index + 1) as $other) {
                    [$x, $y] = [$places[$other][0] - $places[$one][0], $places[$other][1] - $places[$one][1]];
                    $distance = max(0.01, hypot($x, $y));
                    $bound = isset($this->neighbours[$one][$other]);
                    if (!$bound && $distance > self::ROOM) {
                        continue;
                    }
                    $pull = ($bound ? 0.25 * ($distance - 1) : 0.08 * ($distance - self::ROOM)) / $distance;
                    $moves[$one] = [$moves[$one][0] + $pull * $x, $moves[$one][1] + $pull * $y];
                    $moves[$other] = [$moves[$other][0] - $pull * $x, $moves[$other][1] - $pull * $y];
                }
            }
            foreach ($moves as $atom => [$x, $y]) {
                $places[$atom] = [$places[$atom][0] + $x, $places[$atom][1] + $y];
            }
        }
        return $places;
    }

    /**
     * Smallest rings that together have all bonds of a ring system, the larger ones first.
     *
     * @param int[] $system Atoms.
     * @return int[][] Atoms of each ring in order.
     */
    private function get_rings(array $system): array {
        $rings = [];
        foreach ($system as $atom) {
            foreach (array_keys($this->ringbonds[$atom]) as $neighbour) {
                if ($atom < $neighbour) {
                    $ring = $this->get_ring($atom, $neighbour);
                    $members = $ring;
                    sort($members);
                    $rings[implode(' ', $members)] ??= $ring;
                }
            }
        }
        usort($rings, static fn(array $one, array $other): int => count($other) <=> count($one));
        return $rings;
    }

    /**
     * The smallest ring with a bond.
     *
     * @param int $from One atom of the bond.
     * @param int $to The other atom.
     * @return int[] Atoms in order.
     */
    private function get_ring(int $from, int $to): array {
        $best = [];
        foreach (array_keys($this->ringbonds[$from]) as $other) {
            if ($other !== $to) {
                $limit = $best ? count($best) - 1 : count($this->neighbours) + 1;
                $best = rings::get_shortest($this->ringbonds, $from, $to, $other, $limit)[0] ?? $best;
            }
        }
        return $best;
    }

    /**
     * Place the atoms of a ring that have no place yet.
     *
     * @param int[] $ring Atoms in order.
     * @param float[][] $places Places so far.
     * @return array<int, float[]> Places with those of the ring.
     */
    private function place_ring(array $ring, array $places): array {
        $size = count($ring);
        $shared = array_keys(array_intersect_key(array_flip($ring), $places) ?: []);
        if (count($shared) < 2) {
            // Give the ring one bond; the others follow from it.
            $first = $shared[0] ?? $ring[0];
            $at = array_search($first, $ring, true);
            $neighbours = array_keys(array_intersect_key($this->ringbonds[$first], $places));
            $angle = $neighbours ? self::get_free_angle($places, $first, $neighbours) - M_PI / 2 + M_PI / $size : 0.0;
            $places[$first] ??= [0.0, 0.0];
            $places[$ring[($at + 1) % $size]] = self::move($places[$first], $angle);
        }
        // Start at an atom that has a place, and close each gap up to the next one.
        while (!isset($places[$ring[0]])) {
            $ring[] = array_shift($ring);
        }
        $ring[] = $ring[0];
        $gap = [];
        $last = $ring[0];
        foreach ($ring as $atom) {
            if (!isset($places[$atom])) {
                $gap[] = $atom;
                continue;
            }
            if ($gap) {
                $places += array_combine($gap, $this->get_arc($places[$last], $places[$atom], count($gap), $places));
            }
            [$gap, $last] = [[], $atom];
        }
        return $places;
    }

    /**
     * Places on an arc between two atoms, on the side with more room.
     *
     * @param float[] $from Start.
     * @param float[] $to End.
     * @param int $count Number of places.
     * @param float[][] $places Places so far.
     * @return float[][]
     */
    private function get_arc(array $from, array $to, int $count, array $places): array {
        $distance = hypot($to[0] - $from[0], $to[1] - $from[1]);
        $direction = atan2($to[1] - $from[1], $to[0] - $from[0]);
        $edges = $count + 1;
        // Each bond turns by the same angle. Larger angles bring the ends closer together.
        [$low, $high] = [0.0, 2 * M_PI / $edges];
        for ($step = 0; $step < 40; $step++) {
            $turn = ($low + $high) / 2;
            [$low, $high] = sin($edges * $turn / 2) / sin($turn / 2) > $distance ? [$turn, $high] : [$low, $turn];
        }
        $length = max(1.0, $distance / $edges);
        $best = [];
        $bestcrowding = INF;
        foreach ([1, -1] as $side) {
            $place = $from;
            $arc = [];
            for ($index = 0; $index < $count; $index++) {
                $place = self::move($place, $direction + $side * $low * ($count / 2 - $index), $length);
                $arc[] = $place;
            }
            $crowding = array_sum(array_map(fn(array $one): float => $this->get_crowding($one, $places), $arc));
            if ($crowding < $bestcrowding - 1e-6) {
                [$best, $bestcrowding] = [$arc, $crowding];
            }
        }
        return $best;
    }

    /**
     * Turn the ends of double bonds that have the wrong geometry.
     *
     * @param array[] $geometries Geometry by double bond.
     */
    private function turn_double_bonds(array $geometries): void {
        foreach ($this->find_wrong_bonds($geometries) as $bond) {
            if (!isset($this->ringbonds[$bond->from][$bond->to])) {
                $this->flip($bond->from, $bond->to);
            }
        }
    }

    /**
     * Double bonds that are placed with the wrong geometry.
     *
     * @param array[] $geometries Geometry by double bond.
     * @return bond[]
     */
    private function find_wrong_bonds(array $geometries): array {
        $wrong = [];
        foreach ($geometries as $index => [$first, $second, $same]) {
            $bond = $this->bonds[$index];
            if (isset($this->places[$bond->from])) {
                $sides = $this->get_side($bond->from, $bond->to, $first) * $this->get_side($bond->from, $bond->to, $second);
                if ($sides > 0 !== $same) {
                    $wrong[] = $bond;
                }
            }
        }
        return $wrong;
    }

    /**
     * Side of a bond on which an atom is.
     *
     * @param int $from First atom of the bond.
     * @param int $to Second atom of the bond.
     * @param int $atom Atom.
     * @return float Positive on the left.
     */
    private function get_side(int $from, int $to, int $atom): float {
        [[$ax, $ay], [$bx, $by], [$x, $y]] = [$this->places[$from], $this->places[$to], $this->places[$atom]];
        return ($bx - $ax) * ($y - $ay) - ($by - $ay) * ($x - $ax);
    }

    /**
     * Mirror everything behind a bond at the line of the bond.
     *
     * @param int $from First atom of the bond.
     * @param int $to Second atom of the bond. The atoms behind it move.
     */
    private function flip(int $from, int $to): void {
        [$ax, $ay] = $this->places[$from];
        $angle = 2 * atan2($this->places[$to][1] - $ay, $this->places[$to][0] - $ax);
        foreach (self::reach($this->neighbours, $to, $from) as $atom) {
            [$x, $y] = [$this->places[$atom][0] - $ax, $this->places[$atom][1] - $ay];
            $this->places[$atom] = [$ax + $x * cos($angle) + $y * sin($angle), $ay + $x * sin($angle) - $y * cos($angle)];
        }
    }

    /**
     * Turn single bonds as long as that separates atoms that overlap.
     */
    private function spread(): void {
        $overlaps = self::count_overlaps($this->places);
        if (!$overlaps || count($this->places) > self::MAX_IMPROVED) {
            return;
        }
        foreach ($this->bonds as $bond) {
            $turns = $bond->order === 1 && isset($this->places[$bond->from]) && !isset($this->ringbonds[$bond->from][$bond->to])
                && count($this->neighbours[$bond->from]) > 1 && count($this->neighbours[$bond->to]) > 1;
            if (!$turns) {
                continue;
            }
            $before = $this->places;
            $this->flip($bond->from, $bond->to);
            $now = self::count_overlaps($this->places);
            if ($now < $overlaps) {
                $overlaps = $now;
            } else {
                $this->places = $before;
            }
            if (!$overlaps) {
                return;
            }
        }
    }

    /**
     * Count pairs of atoms that overlap.
     *
     * @param float[][] $places Places by atom.
     * @return int
     */
    private static function count_overlaps(array $places): int {
        $count = 0;
        $places = array_values($places);
        foreach ($places as $index => [$x, $y]) {
            for ($other = $index + 1; $other < count($places); $other++) {
                $count += hypot($places[$other][0] - $x, $places[$other][1] - $y) < self::TOO_CLOSE ? 1 : 0;
            }
        }
        return $count;
    }
}
