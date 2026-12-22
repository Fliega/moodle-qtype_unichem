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

namespace qtype_unichem\local\kinetics;

/**
 * Straight line through points by least squares.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class regression {
    /**
     * Constructor.
     *
     * @param float $slope Slope.
     * @param float $intercept Value at 0.
     * @param float $quality Coefficient of determination, from 0 to 1.
     */
    private function __construct(
        /** @var float Slope. */
        public readonly float $slope,
        /** @var float Value at 0. */
        public readonly float $intercept,
        /** @var float Coefficient of determination. */
        public readonly float $quality,
    ) {
    }

    /**
     * Fit a line.
     *
     * @param float[] $x Positions, at least two different ones.
     * @param float[] $y Values.
     * @return self
     */
    public static function fit(array $x, array $y): self {
        [$x, $y] = [array_values($x), array_values($y)];
        $count = count($x);
        [$meanx, $meany] = [array_sum($x) / $count, array_sum($y) / $count];
        $xx = $xy = $yy = 0.0;
        foreach ($x as $i => $value) {
            $xx += ($value - $meanx) ** 2;
            $xy += ($value - $meanx) * ($y[$i] - $meany);
            $yy += ($y[$i] - $meany) ** 2;
        }
        if ($xx <= 0) {
            throw new \coding_exception('A line needs two different positions.');
        }
        $slope = $xy / $xx;
        return new self($slope, $meany - $slope * $meanx, $yy > 0 ? min(1.0, $xy * $xy / ($xx * $yy)) : 0.0);
    }

    /**
     * Coefficients of a linear function of several variables with a constant, by least squares.
     *
     * @param float[][] $rows Values of the variables for each point.
     * @param float[] $y Values of the function.
     * @return float[]|null Coefficients of the variables, null if the points do not determine them.
     */
    public static function fit_plane(array $rows, array $y): ?array {
        $rows = array_map(static fn(array $row): array => [...array_values($row), 1.0], array_values($rows));
        $y = array_values($y);
        $size = count($rows[0]);
        // Normal equations with the right side as last column.
        $matrix = array_fill(0, $size, array_fill(0, $size + 1, 0.0));
        foreach ($rows as $index => $row) {
            for ($i = 0; $i < $size; $i++) {
                for ($j = 0; $j < $size; $j++) {
                    $matrix[$i][$j] += $row[$i] * $row[$j];
                }
                $matrix[$i][$size] += $row[$i] * $y[$index];
            }
        }
        $solution = self::solve($matrix);
        return $solution === null ? null : array_slice($solution, 0, -1);
    }

    /**
     * Solve linear equations by elimination.
     *
     * @param float[][] $matrix Square matrix with the right side as last column.
     * @return float[]|null Null if there is no single solution.
     */
    private static function solve(array $matrix): ?array {
        $size = count($matrix);
        $scale = max(array_map(static fn(array $row): float => max(array_map('abs', array_slice($row, 0, -1))), $matrix));
        for ($column = 0; $column < $size; $column++) {
            $pivot = $column;
            for ($row = $column + 1; $row < $size; $row++) {
                $pivot = abs($matrix[$row][$column]) > abs($matrix[$pivot][$column]) ? $row : $pivot;
            }
            if (abs($matrix[$pivot][$column]) <= 1e-9 * $scale) {
                return null;
            }
            [$matrix[$column], $matrix[$pivot]] = [$matrix[$pivot], $matrix[$column]];
            for ($row = 0; $row < $size; $row++) {
                $factor = $row === $column ? 0.0 : $matrix[$row][$column] / $matrix[$column][$column];
                foreach ($matrix[$column] as $i => $value) {
                    $matrix[$row][$i] -= $factor * $value;
                }
            }
        }
        return array_map(static fn(int $i): float => $matrix[$i][$size] / $matrix[$i][$i], range(0, $size - 1));
    }
}
