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
 * Reads coefficients: whole numbers, fractions such as 1/2 and short decimals such as 0.5.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class coefficient {
    /**
     * Read a coefficient.
     *
     * @param string $text Text.
     * @return int[]|null Numerator and denominator in lowest terms, null if it is not a coefficient.
     */
    public static function parse(string $text): ?array {
        $text = trim($text);
        if (preg_match('~^(\d{1,4})(?:\s*/\s*([1-9]|1[0-2]))?$~D', $text, $match)) {
            $fraction = [(int)$match[1], (int)($match[2] ?? 1)];
        } else if (preg_match('~^(\d{0,4})[.,](\d{1,2})$~D', $text, $match)) {
            $fraction = [(int)$match[1] * 100 + (int)str_pad($match[2], 2, '0'), 100];
        } else {
            return null;
        }
        return balancer::reduce($fraction);
    }

    /**
     * Bring fractions to a common denominator.
     *
     * @param int[][] $fractions Numerators and denominators from {@see coefficient::parse()}.
     * @return array Numerators, and the denominator.
     */
    public static function align(array $fractions): array {
        $common = 1;
        foreach ($fractions as [, $denominator]) {
            // Denominators are small, so this stays below 140,000.
            $common = intdiv($common, balancer::get_divisor([$common, $denominator])) * $denominator;
        }
        $numerators = array_map(static fn(array $fraction): int => $fraction[0] * intdiv($common, $fraction[1]), $fractions);
        return [$numerators, $common];
    }
}
