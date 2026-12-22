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

namespace qtype_unichem\local\spectrum;

/**
 * Finds the peaks of a measured spectrum.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class peak_picker {
    /** @var int Largest number of peaks. */
    private const MAX_PEAKS = 20;

    /** @var float Smallest height of a peak as a share of the highest one. */
    private const MIN_SHARE = 0.05;

    /**
     * Find the peaks. In a spectrum of the transmittance they point down.
     *
     * @param float[] $positions Positions.
     * @param float[] $heights Heights in the same order.
     * @param float $distance Distance at which two maxima count as different peaks.
     * @return float[] Positions from the highest to the lowest peak.
     */
    public static function find(array $positions, array $heights, float $distance): array {
        if (!$heights) {
            return [];
        }
        $sorted = $heights;
        sort($sorted);
        $baseline = $sorted[intdiv(count($sorted), 2)];
        $sign = end($sorted) - $baseline >= $baseline - $sorted[0] ? 1 : -1;
        $signal = array_map(static fn(float $height): float => $sign * ($height - $baseline), $heights);
        $limit = self::MIN_SHARE * max($signal);
        $maxima = [];
        foreach ($signal as $index => $height) {
            $before = $signal[$index - 1] ?? -INF;
            if ($height > $limit && $height > $before && $height >= ($signal[$index + 1] ?? -INF)) {
                $maxima[$index] = $height;
            }
        }
        arsort($maxima);
        $peaks = [];
        foreach (array_keys($maxima) as $index) {
            $isnear = array_filter($peaks, static fn(float $peak): bool => abs($peak - $positions[$index]) < $distance);
            if (!$isnear) {
                $peaks[] = $positions[$index];
            }
            if (count($peaks) === self::MAX_PEAKS) {
                break;
            }
        }
        return $peaks;
    }
}
