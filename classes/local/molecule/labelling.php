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
 * Numbers the atoms of a molecule in a way that depends on its structure only.
 *
 * Atoms are sorted into classes by their surroundings until nothing changes. Where equal atoms remain, each is tried as the
 * first of its class, and the numbering with the smallest description wins. Symmetries that are found on the way save trying
 * atoms that give the same result (McKay).
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class labelling {
    /** @var int Neighbours of an atom that do not count as extra work. */
    private const NEIGHBOURS = 8;

    /** @var string Description of the molecule in the final numbering. */
    public string $certificate = '';

    /** @var array<int, int> Number by atom. */
    public array $ranks = [];

    /** @var int[] Atoms that were tried on the way to the best numbering. */
    private array $path = [];

    /** @var int Work of looking at all atoms once. */
    private readonly int $work;

    /** @var array[] First numbering that was found: certificate, ranks and path. */
    private array $first = [];

    /** @var array<int, int[]> Symmetries: image by atom. */
    private array $symmetries = [];

    /** @var string[] Properties by atom. */
    private array $properties = [];

    /** @var array<int, array> Geometries by both atoms of their double bond: neighbour here and there, and same side. */
    private array $ends = [];

    /**
     * Constructor.
     *
     * @param molecule $molecule Molecule in one part.
     * @param int[] $types Bond types.
     * @param work_budget $budget Limit for the work.
     * @param int[] $fixed Atoms that differ from all others.
     */
    private function __construct(
        /** @var molecule Molecule in one part. */
        private readonly molecule $molecule,
        /** @var int[] Bond types. */
        private readonly array $types,
        /** @var work_budget Limit for the work. */
        private readonly work_budget $budget,
        array $fixed = [],
    ) {
        // Up to eight neighbours are part of the work for an atom. Only impossible structures have more of them throughout.
        $atoms = count($molecule->atoms);
        $this->work = $atoms + max(0, 2 * count($molecule->bonds) - self::NEIGHBOURS * $atoms);
        $places = array_flip(array_values($fixed));
        foreach ($molecule->atoms as $index => $atom) {
            $this->properties[$index] = implode(',', [
                $atom->number, $atom->isotope, $atom->charge, $atom->hydrogens, $places[$index] ?? '',
            ]);
        }
        foreach ($molecule->geometries as $index => [$first, $second, $same]) {
            $bond = $molecule->bonds[$index];
            $this->ends[$bond->from] = [$bond->to, $first, $second, $same];
            $this->ends[$bond->to] = [$bond->from, $second, $first, $same];
        }
    }

    /**
     * Number the atoms.
     *
     * @param molecule $molecule Molecule in one part.
     * @param int[] $types Bond types.
     * @param work_budget $budget Limit for the work.
     * @param int[] $fixed Atoms that differ from all others.
     * @return self
     * @throws molecule_exception If it takes too long.
     */
    public static function find(molecule $molecule, array $types, work_budget $budget, array $fixed = []): self {
        $labelling = new self($molecule, $types, $budget, $fixed);
        $key = hash('sha256', json_encode([
            $labelling->properties, array_map(static fn(bond $bond): array => [$bond->from, $bond->to], $molecule->bonds), $types,
            $molecule->centres, $labelling->ends,
        ], JSON_THROW_ON_ERROR));
        return $budget->remember($key, static function () use ($labelling): self {
            $labelling->search(self::rank($labelling->properties), []);
            return $labelling;
        });
    }

    /**
     * Sort the atoms into classes. Atoms in different classes differ for sure.
     *
     * @param molecule $molecule Molecule in one part.
     * @param int[] $types Bond types.
     * @param work_budget $budget Limit for the work.
     * @return array<int, int> Class by atom.
     */
    public static function get_classes(molecule $molecule, array $types, work_budget $budget): array {
        $labelling = new self($molecule, $types, $budget);
        return $labelling->refine(self::rank($labelling->properties));
    }

    /**
     * Number texts by their order. Equal texts get the same number.
     *
     * @param string[] $texts Texts.
     * @return int[]
     */
    private static function rank(array $texts): array {
        $order = array_values(array_unique($texts));
        sort($order, SORT_STRING);
        $order = array_flip($order);
        return array_map(static fn(string $text): int => $order[$text], $texts);
    }

    /**
     * Split classes until all atoms of a class have the same surroundings.
     *
     * @param int[] $classes Class by atom.
     * @return int[]
     */
    private function refine(array $classes): array {
        $count = count(array_unique($classes));
        do {
            $before = $count;
            $this->budget->spend($this->work);
            $texts = [];
            foreach ($this->molecule->neighbours as $index => $bonds) {
                $around = [];
                foreach ($bonds as $neighbour => $bond) {
                    $around[] = 1000 * $classes[$neighbour] + $this->types[$bond];
                }
                sort($around);
                $texts[$index] = sprintf('%03d|', $classes[$index]) . implode(',', $around)
                    . $this->describe_stereo($index, $classes);
            }
            $classes = self::rank($texts);
            $count = max($classes) + 1;
        } while ($count > $before && $count < count($classes));
        return $classes;
    }

    /**
     * Describe the configuration at an atom relative to the classes of its neighbours.
     *
     * @param int $index Atom.
     * @param int[] $classes Class by atom.
     * @return string
     */
    private function describe_stereo(int $index, array $classes): string {
        $text = '';
        if (isset($this->molecule->centres[$index])) {
            $values = array_map(
                static fn(int $neighbour): int => $classes[$neighbour] ?? molecule::IMPLICIT,
                $this->molecule->centres[$index]
            );
            $text .= count(array_unique($values)) < 4 ? '?' : (self::is_even($values) ? '@' : '@@');
        }
        if (isset($this->ends[$index])) {
            [$partner, $here, $there, $same] = $this->ends[$index];
            $changes = $this->compare_neighbours($index, $partner, $here, $classes)
                * $this->compare_neighbours($partner, $index, $there, $classes);
            $text .= $changes === 0 ? '?' : ($same === $changes > 0 ? 'Z' : 'E');
        }
        return $text;
    }

    /**
     * Whether sorting takes an even number of swaps.
     *
     * @param int[] $values Different values.
     * @return bool
     */
    public static function is_even(array $values): bool {
        $values = array_values($values);
        $even = true;
        foreach ($values as $place => $value) {
            foreach (array_slice($values, $place + 1) as $later) {
                $even = $later < $value ? !$even : $even;
            }
        }
        return $even;
    }

    /**
     * Compare a neighbour at one end of a double bond with the other one.
     *
     * @param int $atom Atom of the double bond.
     * @param int $partner Other atom of the double bond.
     * @param int $neighbour Neighbour.
     * @param int[] $classes Class by atom.
     * @return int 1 if it comes first or is the only one, -1 if it comes second, 0 if both are equal.
     */
    private function compare_neighbours(int $atom, int $partner, int $neighbour, array $classes): int {
        foreach (array_keys($this->molecule->neighbours[$atom]) as $other) {
            if ($other !== $partner && $other !== $neighbour) {
                return $classes[$other] <=> $classes[$neighbour];
            }
        }
        return 1;
    }

    /**
     * Try all ways to number the atoms of the remaining classes.
     *
     * @param int[] $classes Class by atom.
     * @param int[] $path Atoms chosen so far.
     * @return int Length of the path at which to go on.
     */
    private function search(array $classes, array $path): int {
        $classes = $this->refine($classes);
        $depth = count($path);
        $members = self::get_first_class($classes);
        if (!$members) {
            return $this->finish($classes, $path);
        }
        if ($this->are_twins($members)) {
            $members = array_slice($members, 0, 1);
        }
        $tried = [];
        foreach ($members as $atom) {
            if ($tried && $this->is_covered($atom, $tried, $path)) {
                continue;
            }
            $tried[] = $atom;
            $chosen = array_map(static fn(int $class): int => 2 * $class + 1, $classes);
            $chosen[$atom]--;
            $back = $this->search(self::rank_numbers($chosen), [...$path, $atom]);
            if ($back < $depth) {
                return $back;
            }
        }
        return $depth;
    }

    /**
     * Close the gaps between class numbers.
     *
     * @param int[] $classes Class by atom.
     * @return int[]
     */
    private static function rank_numbers(array $classes): array {
        $order = array_unique($classes);
        sort($order);
        $order = array_flip($order);
        return array_map(static fn(int $class): int => $order[$class], $classes);
    }

    /**
     * Atoms of the first class with more than one.
     *
     * @param int[] $classes Class by atom.
     * @return int[] Empty if there is none.
     */
    private static function get_first_class(array $classes): array {
        $repeated = array_filter(array_count_values($classes), static fn(int $count): bool => $count > 1);
        return $repeated ? array_keys($classes, min(array_keys($repeated)), true) : [];
    }

    /**
     * Whether atoms are ends at the same neighbour, like the fluorine atoms of CF3, so that any order will do.
     *
     * @param int[] $members Atoms of a class.
     * @return bool
     */
    private function are_twins(array $members): bool {
        $centre = null;
        foreach ($members as $atom) {
            $bonds = $this->molecule->neighbours[$atom];
            $neighbour = array_key_first($bonds);
            if (count($bonds) !== 1 || $neighbour !== ($centre ?? $neighbour)) {
                return false;
            }
            $centre = $neighbour;
        }
        return !isset($this->molecule->centres[$centre]) && !isset($this->ends[$centre]);
    }

    /**
     * Whether a known symmetry that keeps the path turns an atom into one that was tried.
     *
     * @param int $atom Atom.
     * @param int[] $tried Atoms that were tried.
     * @param int[] $path Atoms chosen so far.
     * @return bool
     */
    private function is_covered(int $atom, array $tried, array $path): bool {
        $usable = [];
        foreach ($this->symmetries as $symmetry) {
            foreach ($path as $chosen) {
                if ($symmetry[$chosen] !== $chosen) {
                    continue 2;
                }
            }
            $usable[] = $symmetry;
        }
        $orbit = [$atom => true];
        $queue = [$atom];
        for ($next = 0; $next < count($queue); $next++) {
            foreach ($usable as $symmetry) {
                $image = $symmetry[$queue[$next]];
                if (!isset($orbit[$image])) {
                    $orbit[$image] = true;
                    $queue[] = $image;
                }
            }
        }
        return (bool)array_intersect_key($orbit, array_flip($tried));
    }

    /**
     * Compare a complete numbering with the best one.
     *
     * @param int[] $ranks Number by atom.
     * @param int[] $path Atoms chosen on the way.
     * @return int Length of the path at which to go on.
     */
    private function finish(array $ranks, array $path): int {
        $certificate = $this->describe($ranks);
        if (!$this->first) {
            $this->first = [$certificate, $ranks, $path];
        }
        foreach ([$this->first, [$this->certificate, $this->ranks, $this->path]] as [$known, $knownranks, $knownpath]) {
            if ($known === $certificate && $knownpath !== $path) {
                // The same description means that the numberings differ by a symmetry.
                $atoms = array_flip($ranks);
                $this->symmetries[] = array_map(static fn(int $rank): int => $atoms[$rank], $knownranks);
                $same = 0;
                while ($knownpath[$same] === $path[$same]) {
                    $same++;
                }
                return $same;
            }
        }
        if ($this->certificate === '' || strcmp($certificate, $this->certificate) < 0) {
            [$this->certificate, $this->ranks, $this->path] = [$certificate, $ranks, $path];
        }
        return count($path);
    }

    /**
     * Describe the molecule with a complete numbering.
     *
     * @param int[] $ranks Number by atom.
     * @return string
     */
    private function describe(array $ranks): string {
        $parts = [];
        foreach ($ranks as $index => $rank) {
            $bonds = [];
            foreach ($this->molecule->neighbours[$index] as $neighbour => $bond) {
                if ($ranks[$neighbour] < $rank) {
                    $bonds[$ranks[$neighbour]] = $ranks[$neighbour] . ':' . $this->types[$bond];
                }
            }
            ksort($bonds);
            $parts[$rank] = $this->properties[$index] . '(' . implode(',', $bonds) . ')'
                . $this->describe_stereo($index, $ranks);
        }
        ksort($parts);
        return implode(';', $parts);
    }
}
