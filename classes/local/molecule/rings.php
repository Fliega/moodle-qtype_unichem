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
 * Finds rings.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rings {
    /**
     * Size of the smallest ring of each bond.
     *
     * @param int[][] $neighbours Bond index by the indexes of both atoms.
     * @return array<int, int> By bond index; bonds outside rings are left out.
     */
    public static function get_sizes(array $neighbours): array {
        $sizes = [];
        foreach ($neighbours as $from => $bonds) {
            foreach ($bonds as $to => $bond) {
                if ($from < $to) {
                    $open = $neighbours;
                    unset($open[$from][$to], $open[$to][$from]);
                    $distances = self::get_distances($open, $from, $to);
                    if (isset($distances[$to])) {
                        $sizes[$bond] = $distances[$to] + 1;
                    }
                }
            }
        }
        return $sizes;
    }

    /**
     * All shortest rings through two bonds of an atom.
     *
     * @param int[][] $neighbours Bond index by the indexes of both atoms.
     * @param int $middle Atom.
     * @param int $start One neighbour.
     * @param int $end Another neighbour.
     * @param int $limit Largest size of a ring.
     * @return int[][] Atoms of each ring in order.
     */
    public static function get_shortest(array $neighbours, int $middle, int $start, int $end, int $limit): array {
        $distances = self::get_distances($neighbours, $start, $end, $middle);
        if (!isset($distances[$end]) || $distances[$end] + 2 > $limit) {
            return [];
        }
        $paths = [[$middle, $end]];
        for ($distance = $distances[$end] - 1; $distance >= 0; $distance--) {
            $longer = [];
            foreach ($paths as $path) {
                foreach (array_keys($neighbours[end($path)]) as $next) {
                    if (($distances[$next] ?? -1) === $distance) {
                        $longer[] = [...$path, $next];
                    }
                }
            }
            $paths = $longer;
        }
        return $paths;
    }

    /**
     * Distances from an atom, up to the distance of another.
     *
     * @param int[][] $neighbours Bond index by the indexes of both atoms.
     * @param int $start Atom to start from.
     * @param int $end Atom at which to stop.
     * @param int|null $avoid Atom that is not passed.
     * @return array<int, int> Number of bonds by atom.
     */
    private static function get_distances(array $neighbours, int $start, int $end, ?int $avoid = null): array {
        $distances = [$start => 0];
        $queue = [$start];
        for ($next = 0; $next < count($queue) && !isset($distances[$end]); $next++) {
            foreach (array_keys($neighbours[$queue[$next]]) as $atom) {
                if ($atom !== $avoid && !isset($distances[$atom])) {
                    $distances[$atom] = $distances[$queue[$next]] + 1;
                    $queue[] = $atom;
                }
            }
        }
        return $distances;
    }
}
