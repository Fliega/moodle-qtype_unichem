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
 * Reads the stereochemistry of a structure from its coordinates and its wedged bonds.
 *
 * The x axis points to the right, the y axis up and the z axis to the viewer.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class stereo_reader {
    /** @var float Volumes of four neighbours below this leave the configuration open. */
    private const FLAT = 0.2;

    /**
     * Constructor.
     *
     * @param molecule_builder $builder Atoms and bonds. The configurations are added to it.
     * @param float[][] $positions Coordinates x, y and z by atom.
     * @param int[] $wedges 1 for a wedge and -1 for a dashed bond, by bond. The narrow end is at the first atom.
     * @param bool[] $open Bonds with unknown configuration as keys: wavy bonds and crossed double bonds.
     */
    public function __construct(
        /** @var molecule_builder Atoms and bonds. */
        private readonly molecule_builder $builder,
        /** @var array<int, float[]> Coordinates x, y and z by atom. */
        private readonly array $positions,
        /** @var array<int, int> 1 for a wedge and -1 for a dashed bond, by bond. */
        private readonly array $wedges,
        /** @var array<int, bool> Bonds with unknown configuration as keys. */
        private readonly array $open,
    ) {
    }

    /**
     * Add the configurations to the builder.
     *
     * @return int[] Atoms with wedges that leave the configuration open.
     */
    public function read(): array {
        $unclear = [];
        $spatial = (bool)array_filter(array_column($this->positions, 2));
        foreach (array_keys($this->positions) as $atom) {
            $wedges = $this->get_wedges($atom);
            if (($spatial || $wedges) && !$this->read_centre($atom, $spatial ? null : $wedges) && !$spatial) {
                $unclear[] = $atom;
            }
        }
        foreach ($this->builder->get_bonds() as $index => $bond) {
            if ($bond['order'] === 2 && !isset($this->open[$index])) {
                $this->read_double_bond($index, $bond['from'], $bond['to']);
            }
        }
        return $unclear;
    }

    /**
     * Wedges with their narrow end at an atom.
     *
     * @param int $atom Atom.
     * @return array<int, int> Direction by neighbour.
     */
    private function get_wedges(int $atom): array {
        $wedges = [];
        $bonds = $this->builder->get_bonds();
        foreach ($this->builder->get_neighbours($atom) as $neighbour => $bond) {
            if (isset($this->wedges[$bond]) && $bonds[$bond]['from'] === $atom) {
                $wedges[$neighbour] = $this->wedges[$bond];
            }
        }
        return $wedges;
    }

    /**
     * Read a stereocentre.
     *
     * @param int $atom Atom.
     * @param int[]|null $wedges Direction by neighbour, null to use the coordinates in space.
     * @return bool False if the configuration is not clear.
     */
    private function read_centre(int $atom, ?array $wedges): bool {
        $bonds = $this->builder->get_neighbours($atom);
        if (count($bonds) < 3 || count($bonds) > 4) {
            return true;
        }
        if (array_intersect_key($this->open, array_flip($bonds))) {
            return true;
        }
        $vectors = [];
        foreach (array_keys($bonds) as $neighbour) {
            $vectors[] = $this->get_direction($atom, $neighbour, $wedges === null ? null : $wedges[$neighbour] ?? 0);
        }
        $neighbours = array_keys($bonds);
        if (count($neighbours) === 3) {
            // The hydrogen atom or lone pair points away from the three others.
            $vectors[] = array_map(static fn(float ...$parts): float => -array_sum($parts), ...$vectors);
            $neighbours[] = molecule::IMPLICIT;
        }
        $volume = self::get_volume($vectors);
        if (abs($volume) < self::FLAT) {
            return false;
        }
        $this->builder->set_centre($atom, $volume < 0 ? $neighbours : molecule::invert($neighbours));
        return true;
    }

    /**
     * Direction from an atom to a neighbour.
     *
     * @param int $atom Atom.
     * @param int $neighbour Neighbour.
     * @param int|null $wedge Direction of the wedge, 0 for a plain bond, null to use the coordinates in space.
     * @return float[] Vector with length 1 in the plane or in space.
     */
    private function get_direction(int $atom, int $neighbour, ?int $wedge): array {
        $vector = self::subtract($this->positions[$neighbour], $this->positions[$atom]);
        if ($wedge !== null) {
            $vector[2] = 0.0;
        }
        $length = sqrt(self::multiply($vector, $vector)) ?: 1.0;
        $vector = array_map(static fn(float $part): float => $part / $length, $vector);
        if ($wedge !== null) {
            $vector[2] = (float)$wedge;
        }
        return $vector;
    }

    /**
     * Signed volume of the body with four corners, negative if the last three run counterclockwise seen from the first.
     *
     * @param float[][] $corners Corners.
     * @return float
     */
    private static function get_volume(array $corners): float {
        [$a, $b, $c] = array_map(
            static fn(array $corner): array => self::subtract($corner, $corners[0]),
            array_slice($corners, 1)
        );
        return $a[0] * ($b[1] * $c[2] - $b[2] * $c[1])
            - $a[1] * ($b[0] * $c[2] - $b[2] * $c[0])
            + $a[2] * ($b[0] * $c[1] - $b[1] * $c[0]);
    }

    /**
     * Read the geometry of a double bond.
     *
     * @param int $bond Bond.
     * @param int $from First atom.
     * @param int $to Second atom.
     */
    private function read_double_bond(int $bond, int $from, int $to): void {
        $axis = $this->get_direction($from, $to, null);
        $first = $this->get_substituent($from, $to, $axis);
        $second = $this->get_substituent($to, $from, $axis);
        if ($first && $second) {
            $this->builder->set_geometry($bond, $first[0], $second[0], self::multiply($first[1], $second[1]) > 0);
        }
    }

    /**
     * A neighbour at one end of a double bond that is not in line with it.
     *
     * @param int $atom Atom of the double bond.
     * @param int $partner Other atom of the double bond.
     * @param float[] $axis Direction of the double bond.
     * @return array|null The neighbour and its direction across the bond; null if there is none or it is unknown.
     */
    private function get_substituent(int $atom, int $partner, array $axis): ?array {
        $found = null;
        foreach ($this->builder->get_neighbours($atom) as $neighbour => $bond) {
            if (isset($this->open[$bond])) {
                return null;
            }
            if ($neighbour === $partner) {
                continue;
            }
            $vector = $this->get_direction($atom, $neighbour, null);
            $along = self::multiply($vector, $axis);
            $across = self::subtract($vector, array_map(static fn(float $part): float => $part * $along, $axis));
            if ($found === null && self::multiply($across, $across) > 0.01) {
                $found = [$neighbour, $across];
            }
        }
        return $found;
    }

    /**
     * Difference of two vectors.
     *
     * @param float[] $first Vector.
     * @param float[] $second Vector.
     * @return float[]
     */
    private static function subtract(array $first, array $second): array {
        return [$first[0] - $second[0], $first[1] - $second[1], $first[2] - $second[2]];
    }

    /**
     * Scalar product of two vectors.
     *
     * @param float[] $first Vector.
     * @param float[] $second Vector.
     * @return float
     */
    private static function multiply(array $first, array $second): float {
        return $first[0] * $second[0] + $first[1] * $second[1] + $first[2] * $second[2];
    }
}
