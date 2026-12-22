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

namespace qtype_unichem\local\complex;

/**
 * Arrangement of the positions around a metal centre.
 *
 * Coordinates: x points to the right, y away from the viewer, z up.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum geometry: string {
    /** @var float Angle in degrees from which the viewer looks down. */
    private const TILT = 20.0;

    case LINEAR = 'linear';
    case TRIGONAL_PLANAR = 'trigonal_planar';
    case TETRAHEDRAL = 'tetrahedral';
    case SQUARE_PLANAR = 'square_planar';
    case TRIGONAL_BIPYRAMIDAL = 'trigonal_bipyramidal';
    case SQUARE_PYRAMIDAL = 'square_pyramidal';
    case OCTAHEDRAL = 'octahedral';

    /**
     * Direction at an angle around the vertical axis.
     *
     * @param float $angle Angle in degrees, from the right, anticlockwise as seen from above.
     * @param float $height Height.
     * @return float[]
     */
    private static function around(float $angle, float $height = 0.0): array {
        $radius = sqrt(1 - $height ** 2);
        return [$radius * cos(deg2rad($angle)), $radius * sin(deg2rad($angle)), $height];
    }

    /**
     * Positions with their directions, in the order of their numbers.
     *
     * @return array<string, float[]> Directions of length 1 by the name of the position.
     */
    public function get_sites(): array {
        $axis = ['top' => [0.0, 0.0, 1.0], 'bottom' => [0.0, 0.0, -1.0]];
        $square = [
            'frontleft' => self::around(225), 'frontright' => self::around(315),
            'backright' => self::around(45), 'backleft' => self::around(135),
        ];
        return match ($this) {
            self::LINEAR => ['left' => [-1.0, 0.0, 0.0], 'right' => [1.0, 0.0, 0.0]],
            self::TRIGONAL_PLANAR => [
                'top' => [0.0, 0.0, 1.0], 'lowerleft' => [-sqrt(0.75), 0.0, -0.5], 'lowerright' => [sqrt(0.75), 0.0, -0.5],
            ],
            // Turned a little, so that no bond in the picture is hidden behind the metal.
            self::TETRAHEDRAL => [
                'top' => [0.0, 0.0, 1.0], 'left' => self::around(168, -1 / 3), 'front' => self::around(288, -1 / 3),
                'backright' => self::around(48, -1 / 3),
            ],
            self::SQUARE_PLANAR => $square,
            self::TRIGONAL_BIPYRAMIDAL => $axis + [
                'left' => self::around(180), 'frontright' => self::around(300), 'backright' => self::around(60),
            ],
            self::SQUARE_PYRAMIDAL => ['top' => [0.0, 0.0, 1.0]] + $square,
            self::OCTAHEDRAL => $axis + $square,
        };
    }

    /**
     * Names of the positions, in the order of their numbers.
     *
     * @return string[]
     */
    public function get_site_names(): array {
        return array_keys($this->get_sites());
    }

    /**
     * Places of the positions in a picture.
     *
     * @return float[][] To the right, down, and towards the viewer, for each position.
     */
    public function project(): array {
        [$cos, $sin] = [cos(deg2rad(self::TILT)), sin(deg2rad(self::TILT))];
        return array_map(static fn(array $site): array => [
            // Adding 0 turns a negative zero into a plain one.
            round($site[0], 3) + 0.0,
            round(-$site[2] * $cos - $site[1] * $sin, 3) + 0.0,
            round($site[2] * $sin - $site[1] * $cos, 3) + 0.0,
        ], array_values($this->get_sites()));
    }

    /**
     * Whether two positions are on opposite sides of the metal.
     *
     * @param int $first Index of a position.
     * @param int $second Index of another position.
     * @return bool
     */
    public function are_opposite(int $first, int $second): bool {
        $sites = array_values($this->get_sites());
        $product = array_map(static fn(float $one, float $other): float => $one * $other, $sites[$first], $sites[$second]);
        return array_sum($product) < -0.99;
    }

    /**
     * Rotations that together give all symmetry operations of the positions.
     *
     * @return array[] Each with axis, angle in degrees, and whether an inversion follows.
     */
    public function get_generators(): array {
        [$x, $y, $z] = [[1.0, 0.0, 0.0], [0.0, 1.0, 0.0], [0.0, 0.0, 1.0]];
        $sites = $this->get_sites();
        return match ($this) {
            // The full group has rotations by any angle. Those by 90 degrees are enough to compare complexes.
            self::LINEAR => [[$x, 90, false], [$z, 180, false], [$x, 180, true]],
            self::TRIGONAL_PLANAR => [[$y, 120, false], [$z, 180, false], [$y, 180, true]],
            self::TETRAHEDRAL => [
                [$z, 120, false], [$sites['left'], 120, false], [self::around(78), 180, true],
            ],
            self::SQUARE_PLANAR => [[$z, 90, false], [$x, 180, false], [$z, 180, true]],
            self::TRIGONAL_BIPYRAMIDAL => [[$z, 120, false], [$sites['left'], 180, false], [$z, 180, true]],
            self::SQUARE_PYRAMIDAL => [[$z, 90, false], [$x, 180, true]],
            self::OCTAHEDRAL => [[$z, 90, false], [$sites['frontleft'], 90, false], [$z, 0, true]],
        };
    }

    /**
     * Name for students.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('geometry_' . $this->value, 'qtype_unichem');
    }

    /**
     * Name of a position for students.
     *
     * @param string $site Name of the position.
     * @return string
     */
    public static function get_site_label(string $site): string {
        return get_string('site_' . $site, 'qtype_unichem');
    }
}
