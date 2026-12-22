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

namespace qtype_unichem\local\mode;

use qtype_unichem\local\kinetics\regression;

/**
 * Diagram of measurements as points.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scatter {
    /** @var float Space around the points as a share of their distance. */
    private const SPACE = 0.08;

    /**
     * Data of a diagram.
     *
     * @param string $label Name of the diagram.
     * @param string $xlabel Name of the horizontal axis.
     * @param string $ylabel Name of the vertical axis.
     * @param float[] $x Positions, at least two different ones.
     * @param float[] $y Values.
     * @return array Data for {@see \qtype_unichem\output\plot}.
     */
    public static function export(string $label, string $xlabel, string $ylabel, array $x, array $y): array {
        $round = static fn(float $value): float => (float)sprintf('%.6E', $value);
        return [
            'kind' => 'curve', 'label' => $label, 'xlabel' => $xlabel, 'ylabel' => $ylabel, 'points' => [],
            'axis' => self::get_ends($x), 'range' => self::get_ends($y),
            'dots' => array_map(static fn(float $one, float $other): array => [$round($one), $round($other)], $x, $y),
        ];
    }

    /**
     * Ends of an axis.
     *
     * @param float[] $values Values.
     * @return float[]
     */
    private static function get_ends(array $values): array {
        [$low, $high] = [min($values), max($values)];
        $space = ($high > $low ? $high - $low : max(1.0, abs($high))) * self::SPACE;
        // An axis that starts at 0 does not go on below.
        return [$low == 0 ? 0.0 : $low - $space, $high + $space];
    }

    /**
     * Add a line.
     *
     * @param array $plot Data of a diagram.
     * @param regression $line Line.
     * @return array Data with the line.
     */
    public static function add_line(array $plot, regression $line): array {
        $plot['points'] = array_map(
            static fn(float $x): array => [$x, $line->intercept + $line->slope * $x],
            array_map('floatval', $plot['axis'])
        );
        return $plot;
    }
}
