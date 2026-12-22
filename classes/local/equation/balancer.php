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

namespace qtype_unichem\local\equation;

/**
 * Finds whole numbers that solve a system of equations with zero on the right, without rounding.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class balancer {
    /**
     * The only solution, apart from its multiples.
     *
     * @param int[][] $rows Coefficients of the equations.
     * @return int[] Whole numbers without a common divisor.
     * @throws equation_exception If there is no solution or more than one.
     */
    public static function solve(array $rows): array {
        $rows = array_values($rows);
        $columns = count($rows[0]);
        $pivots = [];
        for ($column = 0; $column < $columns; $column++) {
            $row = self::find_pivot($rows, count($pivots), $column);
            if ($row === null) {
                continue;
            }
            $place = count($pivots);
            [$rows[$place], $rows[$row]] = [$rows[$row], $rows[$place]];
            foreach (array_keys($rows) as $other) {
                if ($other !== $place && $rows[$other][$column] !== 0) {
                    $rows[$other] = self::eliminate($rows[$other], $rows[$place], $column);
                }
            }
            $pivots[] = $column;
        }
        $free = array_values(array_diff(range(0, $columns - 1), $pivots));
        if (count($free) !== 1) {
            throw new equation_exception($free ? 'ambiguous' : 'impossible');
        }
        return self::read_solution($rows, $pivots, $free[0]);
    }

    /**
     * Row that can be used to eliminate a column.
     *
     * @param int[][] $rows Rows.
     * @param int $start First row not used yet.
     * @param int $column Column.
     * @return int|null
     */
    private static function find_pivot(array $rows, int $start, int $column): ?int {
        for ($row = $start; $row < count($rows); $row++) {
            if ($rows[$row][$column] !== 0) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Make a column of a row zero with the help of another row.
     *
     * @param int[] $row Row to change.
     * @param int[] $pivot Other row.
     * @param int $column Column.
     * @return int[] Row without a common divisor.
     */
    private static function eliminate(array $row, array $pivot, int $column): array {
        $divisor = self::get_divisor([$row[$column], $pivot[$column]]);
        $first = intdiv($pivot[$column], $divisor);
        $second = intdiv($row[$column], $divisor);
        return self::reduce(array_map(
            static fn(int $a, int $b): int => self::check(self::check($a * $first) - self::check($b * $second)),
            $row,
            $pivot
        ));
    }

    /**
     * Read the solution from rows that hold one pivot each.
     *
     * @param int[][] $rows Rows.
     * @param int[] $pivots Column of the pivot by row.
     * @param int $free Column without a pivot.
     * @return int[]
     */
    private static function read_solution(array $rows, array $pivots, int $free): array {
        $scale = 1;
        foreach ($pivots as $row => $column) {
            $needed = intdiv($rows[$row][$column], self::get_divisor([$rows[$row][$column], $rows[$row][$free]]));
            $scale = self::check($scale * intdiv(abs($needed), self::get_divisor([$scale, $needed])));
        }
        $solution = [$free => $scale];
        foreach ($pivots as $row => $column) {
            $solution[$column] = intdiv(self::check(-$rows[$row][$free] * $scale), $rows[$row][$column]);
        }
        ksort($solution);
        return self::reduce($solution);
    }

    /**
     * Divide numbers by their greatest common divisor.
     *
     * @param int[] $numbers Numbers.
     * @return int[]
     */
    public static function reduce(array $numbers): array {
        $divisor = self::get_divisor($numbers);
        return $divisor > 1 ? array_map(static fn(int $number): int => intdiv($number, $divisor), $numbers) : $numbers;
    }

    /**
     * Greatest common divisor.
     *
     * @param int[] $numbers Numbers.
     * @return int 0 if all numbers are 0.
     */
    public static function get_divisor(array $numbers): int {
        $divisor = 0;
        foreach ($numbers as $number) {
            $number = abs($number);
            while ($number) {
                [$divisor, $number] = [$number, $divisor % $number];
            }
        }
        return $divisor;
    }

    /**
     * Refuse numbers that became too large for whole numbers.
     *
     * @param int|float $number Result of a calculation.
     * @return int
     */
    private static function check(int|float $number): int {
        if (!is_int($number)) {
            throw new equation_exception('toocomplex');
        }
        return $number;
    }
}
