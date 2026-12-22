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
 * A symmetry operation as a matrix.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class operation {
    /**
     * Constructor.
     *
     * @param float[][] $matrix Rows of the matrix.
     */
    private function __construct(
        /** @var float[][] Rows of the matrix. */
        private readonly array $matrix,
    ) {
    }

    /**
     * A rotation, possibly followed by an inversion.
     *
     * @param float[] $axis Axis of length 1.
     * @param float $angle Angle in degrees.
     * @param bool $isinverted Whether an inversion follows.
     * @return self
     */
    public static function rotation(array $axis, float $angle, bool $isinverted): self {
        [$cos, $sin] = [cos(deg2rad($angle)), sin(deg2rad($angle))];
        [$x, $y, $z] = $axis;
        $cross = [[0, -$z, $y], [$z, 0, -$x], [-$y, $x, 0]];
        $matrix = [];
        foreach ([0, 1, 2] as $row) {
            foreach ([0, 1, 2] as $column) {
                $value = ($row === $column ? $cos : 0) + $sin * $cross[$row][$column]
                    + (1 - $cos) * $axis[$row] * $axis[$column];
                $matrix[$row][$column] = $isinverted ? -$value : $value;
            }
        }
        return new self($matrix);
    }

    /**
     * This operation after another one.
     *
     * @param self $other Operation that comes first.
     * @return self
     */
    public function after(self $other): self {
        $columns = array_map(null, ...$other->matrix);
        return new self(array_map(fn(array $row): array => array_map(
            static fn(array $column): float => self::multiply($row, $column),
            $columns
        ), $this->matrix));
    }

    /**
     * Scalar product.
     *
     * @param float[] $one Vector.
     * @param float[] $other Vector.
     * @return float
     */
    private static function multiply(array $one, array $other): float {
        return $one[0] * $other[0] + $one[1] * $other[1] + $one[2] * $other[2];
    }

    /**
     * Text that is the same for equal operations.
     *
     * @return string
     */
    public function get_key(): string {
        // Adding 0 turns a negative zero into a plain one.
        return implode(' ', array_map(
            static fn(float $value): string => sprintf('%.3F', round($value, 3) + 0.0),
            array_merge(...$this->matrix)
        ));
    }

    /**
     * Where the operation takes the positions of a geometry.
     *
     * @param float[][] $sites Directions of the positions.
     * @return int[] Index of the new position by the index of the old one.
     */
    public function permute(array $sites): array {
        $sites = array_values($sites);
        return array_map(function (array $site) use ($sites): int {
            $moved = array_map(static fn(array $row): float => self::multiply($row, $site), $this->matrix);
            $products = array_map(static fn(array $other): float => self::multiply($moved, $other), $sites);
            return (int)array_search(max($products), $products, true);
        }, $sites);
    }

    /**
     * Whether the operation is a rotation, which a real object can make.
     *
     * @return bool
     */
    public function is_proper(): bool {
        [[$a, $b, $c], [$d, $e, $f], [$g, $h, $i]] = $this->matrix;
        return $a * ($e * $i - $f * $h) - $b * ($d * $i - $f * $g) + $c * ($d * $h - $e * $g) > 0;
    }

    /**
     * Number of times a rotation has to be repeated to get back to the start.
     *
     * @return int 0 for other operations.
     */
    public function get_rotation_order(): int {
        // The trace is 1 + 2 cos(angle).
        return $this->is_proper() ? [3 => 1, 2 => 6, 1 => 4, 0 => 3, -1 => 2][$this->get_trace()] : 0;
    }

    /**
     * Whether the operation is a reflection.
     *
     * @return bool
     */
    public function is_reflection(): bool {
        return !$this->is_proper() && $this->get_trace() === 1;
    }

    /**
     * Whether the operation is an inversion.
     *
     * @return bool
     */
    public function is_inversion(): bool {
        return $this->get_trace() === -3;
    }

    /**
     * Sum of the diagonal, a whole number for all operations used here.
     *
     * @return int
     */
    private function get_trace(): int {
        return (int)round($this->matrix[0][0] + $this->matrix[1][1] + $this->matrix[2][2]);
    }
}
