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

use qtype_unichem\local\titration\acid_base_curve;
use qtype_unichem\local\titration\redox_curve;
use qtype_unichem\local\titration\titration_curve;

/**
 * Checks a titration in the definition and makes its curve.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class titration_validator {
    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['type', 'name', 'analyte', 'titrant', 'max_volume_ml', 'show_curve', 'tolerance', 'points'];

    /** @var int Largest number of points. */
    private const MAX_POINTS = 10;

    /** @var int Largest number of steps in which an acid loses protons. */
    private const MAX_CONSTANTS = 4;

    /**
     * Check an entry.
     *
     * @param mixed $data Entry.
     * @return string Problem; empty if there is none.
     */
    public static function validate(mixed $data): string {
        if (!is_array($data) || array_diff(array_keys($data), self::KEYS)) {
            return get_string('errortitrationkeys', 'qtype_unichem', implode(', ', self::KEYS));
        }
        $isacidbase = ($data['type'] ?? null) === 'acid_base';
        if (!$isacidbase && ($data['type'] ?? null) !== 'redox') {
            return get_string('errortitrationtype', 'qtype_unichem');
        }
        $solutions = [$data['analyte'] ?? null, $data['titrant'] ?? null];
        if (!($isacidbase ? self::is_acid_base(...$solutions) : self::is_redox(...$solutions))) {
            return get_string($isacidbase ? 'errortitrationacidbase' : 'errortitrationredox', 'qtype_unichem');
        }
        $curve = self::make_curve($data);
        $max = $data['max_volume_ml'] ?? null;
        $tolerance = $data['tolerance'] ?? [];
        $valid = self::is_number($max, 0.01, 100000) && is_bool($data['show_curve'] ?? true)
            && part_base::is_text($data['name'] ?? '')
            && is_array($tolerance) && !array_diff(array_keys($tolerance), ['volume_ml', 'value'])
            && !array_filter($tolerance, static fn(mixed $value): bool => !part_base::is_weight($value));
        if (!$valid) {
            return get_string('errortitrationvalues', 'qtype_unichem');
        }
        return self::validate_points($data['points'] ?? null, $curve, (float)$max);
    }

    /**
     * Check the points that students find.
     *
     * @param mixed $points Entry.
     * @param titration_curve $curve Curve.
     * @param float $max Largest volume of the axis.
     * @return string Problem; empty if there is none.
     */
    private static function validate_points(mixed $points, titration_curve $curve, float $max): string {
        if (!is_array($points) || !$points || !array_is_list($points) || count($points) > self::MAX_POINTS) {
            return get_string('errorpoints', 'qtype_unichem', self::MAX_POINTS);
        }
        $ids = [];
        foreach ($points as $index => $point) {
            $error = titration_point::validate($point, $curve, $max);
            if ($error !== '') {
                $name = is_array($point) && is_string($point['point_id'] ?? null) ? $point['point_id'] : (string)($index + 1);
                return get_string($error, 'qtype_unichem', $name);
            }
            $ids[] = strtolower($point['point_id']);
        }
        return count($ids) === count(array_unique($ids)) ? '' : get_string('errorpointduplicate', 'qtype_unichem');
    }

    /**
     * Whether a value is a number in a range.
     *
     * @param mixed $value Value.
     * @param float $min Smallest value.
     * @param float $max Largest value.
     * @return bool
     */
    private static function is_number(mixed $value, float $min, float $max): bool {
        return (is_int($value) || is_float($value)) && $value >= $min && $value <= $max;
    }

    /**
     * Whether solutions have concentrations, and the analyte a volume.
     *
     * @param mixed $analyte Entry of the analyte.
     * @param mixed $titrant Entry of the titrant.
     * @param string[] $own Other keys of the analyte.
     * @param string[] $shared Other keys of both.
     * @return bool
     */
    private static function are_solutions(mixed $analyte, mixed $titrant, array $own, array $shared): bool {
        return is_array($analyte) && is_array($titrant)
            && !array_diff(array_keys($analyte), ['concentration', 'volume_ml'], $own, $shared)
            && !array_diff(array_keys($titrant), ['concentration'], $shared)
            && self::is_number($analyte['concentration'] ?? null, 1e-6, 20)
            && self::is_number($titrant['concentration'] ?? null, 1e-6, 20)
            && self::is_number($analyte['volume_ml'] ?? null, 0.01, 100000);
    }

    /**
     * Whether the solutions fit an acid-base titration.
     *
     * @param mixed $analyte Entry of the analyte.
     * @param mixed $titrant Entry of the titrant.
     * @return bool
     */
    private static function is_acid_base(mixed $analyte, mixed $titrant): bool {
        if (!self::are_solutions($analyte, $titrant, ['kind', 'pka'], [])) {
            return false;
        }
        $constants = $analyte['pka'] ?? [];
        if (!is_array($constants) || !array_is_list($constants) || count($constants) > self::MAX_CONSTANTS) {
            return false;
        }
        $sorted = $constants;
        sort($sorted);
        return in_array($analyte['kind'] ?? null, ['acid', 'base'], true) && $sorted === $constants
            && !array_filter($constants, static fn(mixed $value): bool => !self::is_number($value, -5, 20));
    }

    /**
     * Whether the solutions fit a redox titration.
     *
     * @param mixed $analyte Entry of the analyte.
     * @param mixed $titrant Entry of the titrant.
     * @return bool
     */
    private static function is_redox(mixed $analyte, mixed $titrant): bool {
        if (!self::are_solutions($analyte, $titrant, [], ['e0', 'electrons'])) {
            return false;
        }
        foreach ([$analyte, $titrant] as $solution) {
            $electrons = $solution['electrons'] ?? null;
            if (!self::is_number($solution['e0'] ?? null, -5, 5) || !is_int($electrons) || $electrons < 1 || $electrons > 20) {
                return false;
            }
        }
        return abs($analyte['e0'] - $titrant['e0']) >= 0.05;
    }

    /**
     * The curve of a titration.
     *
     * @param array $data Entry with valid solutions.
     * @return titration_curve
     */
    public static function make_curve(array $data): titration_curve {
        ['analyte' => $analyte, 'titrant' => $titrant] = $data;
        $amounts = [(float)$analyte['concentration'], (float)$analyte['volume_ml'], (float)$titrant['concentration']];
        if ($data['type'] === 'redox') {
            return new redox_curve(
                [(float)$analyte['e0'], (float)$titrant['e0']],
                [$analyte['electrons'], $titrant['electrons']],
                ...$amounts
            );
        }
        return new acid_base_curve($analyte['kind'] === 'acid', array_map('floatval', $analyte['pka'] ?? []), ...$amounts);
    }
}
