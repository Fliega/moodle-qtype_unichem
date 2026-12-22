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

use qtype_unichem\local\kinetics\constraint;
use qtype_unichem\local\kinetics\energy_profile;
use qtype_unichem\local\quantity\unit_converter;

/**
 * Checks an energy profile in the definition.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class profile_validator {
    /** @var string[] Allowed keys in the definition. */
    public const KEYS = ['name', 'quantity', 'unit', 'range', 'points', 'constraints', 'ask', 'tolerance', 'feedback'];

    /** @var string[] Allowed keys of a point. */
    private const POINT_KEYS = [
        'point_id', 'label', 'energy', 'transition', 'locked', 'tolerance', 'weight', 'feedback',
    ];

    /** @var string[] What the vertical axis can show. */
    private const QUANTITIES = ['energy', 'enthalpy', 'gibbs'];

    /** @var int Largest number of points. */
    private const MAX_POINTS = 15;

    /** @var int Largest number of conditions. */
    private const MAX_CONSTRAINTS = 20;

    /** @var float Largest energy. */
    private const MAX_ENERGY = 1e6;

    /**
     * Check an entry.
     *
     * @param array $data Entry with valid keys and texts.
     * @return string Problem; empty if there is none.
     */
    public static function validate(array $data): string {
        $unit = $data['unit'] ?? 'kJ/mol';
        if (!is_string($unit) || unit_converter::convert(1.0, $unit, 'kJ/mol') === null) {
            return get_string('errorprofileunit', 'qtype_unichem');
        }
        if (!in_array($data['quantity'] ?? 'energy', self::QUANTITIES, true)) {
            return get_string('errorprofilequantity', 'qtype_unichem', implode(', ', self::QUANTITIES));
        }
        return self::validate_points($data['points'] ?? null) ?: self::validate_range($data)
            ?: self::validate_constraints($data) ?: self::validate_questions($data);
    }

    /**
     * Check the points.
     *
     * @param mixed $points Entry.
     * @return string Problem; empty if there is none.
     */
    private static function validate_points(mixed $points): string {
        if (!is_array($points) || !array_is_list($points) || count($points) < 2 || count($points) > self::MAX_POINTS) {
            return get_string('errorprofilepoints', 'qtype_unichem', self::MAX_POINTS);
        }
        $ids = [];
        // The profile starts and ends with a state, and so there are never two transition states in a row.
        $wastransition = true;
        foreach ($points as $index => $point) {
            if (!self::is_point($point)) {
                $name = is_array($point) && is_string($point['point_id'] ?? null) ? $point['point_id'] : (string)($index + 1);
                return get_string('errorprofilepoint', 'qtype_unichem', $name);
            }
            $istransition = $point['transition'] ?? false;
            if ($istransition && ($wastransition || $index === count($points) - 1)) {
                return get_string('errorprofiletransition', 'qtype_unichem');
            }
            $wastransition = $istransition;
            $ids[] = strtolower($point['point_id']);
        }
        return count($ids) === count(array_unique($ids)) ? '' : get_string('errorpointduplicate', 'qtype_unichem');
    }

    /**
     * Whether an entry is a point.
     *
     * @param mixed $point Entry.
     * @return bool
     */
    private static function is_point(mixed $point): bool {
        return is_array($point) && !array_diff(array_keys($point), self::POINT_KEYS)
            && is_string($point['point_id'] ?? null) && preg_match('~^[A-Za-z][A-Za-z0-9_]{0,19}$~D', $point['point_id'])
            && part_base::is_number($point['energy'] ?? null, -self::MAX_ENERGY, self::MAX_ENERGY)
            && is_bool($point['transition'] ?? false) && is_bool($point['locked'] ?? false)
            && part_base::is_text($point['label'] ?? '') && part_base::is_text($point['feedback'] ?? '')
            && part_base::is_weight($point['tolerance'] ?? 0) && part_base::is_weight($point['weight'] ?? 1);
    }

    /**
     * Check the vertical axis.
     *
     * @param array $data Entry with valid points.
     * @return string Problem; empty if there is none.
     */
    private static function validate_range(array $data): string {
        $energies = array_column($data['points'], 'energy');
        $isvalid = part_base::is_number_list($data['range'] ?? [0, 1], 2, 2, -2 * self::MAX_ENERGY, 2 * self::MAX_ENERGY);
        if ($isvalid) {
            [$low, $high] = self::get_range($data);
            $isvalid = $low < $high && $low <= min($energies) && $high >= max($energies);
        }
        return $isvalid ? '' : get_string('errorprofilerange', 'qtype_unichem');
    }

    /**
     * Check the conditions.
     *
     * @param array $data Entry with valid points.
     * @return string Problem; empty if there is none.
     */
    private static function validate_constraints(array $data): string {
        $constraints = $data['constraints'] ?? [];
        if (!is_array($constraints) || !array_is_list($constraints) || count($constraints) > self::MAX_CONSTRAINTS) {
            return get_string('errorconstraints', 'qtype_unichem', self::MAX_CONSTRAINTS);
        }
        $energies = self::make_profile($data['points'])->energies;
        foreach ($constraints as $index => $text) {
            $constraint = is_string($text) ? constraint::parse($text) : null;
            $isknown = $constraint !== null && $constraint->get_names()
                && !array_diff($constraint->get_names(), array_keys($energies));
            if (!$isknown) {
                return get_string('errorconstraint', 'qtype_unichem', is_string($text) ? $text : (string)($index + 1));
            }
            if (!$constraint->is_met($energies, 0.0)) {
                return get_string('errorconstraintkey', 'qtype_unichem', $text);
            }
        }
        return '';
    }

    /**
     * Check that the questions have an answer.
     *
     * @param array $data Entry that is valid otherwise.
     * @return string Problem; empty if there is none.
     */
    private static function validate_questions(array $data): string {
        $ask = $data['ask'] ?? ['points' => 1];
        $isdrawn = isset($ask['points']) || isset($ask['order']);
        $isopen = in_array(false, array_map(static fn(array $point): bool => $point['locked'] ?? false, $data['points']), true);
        $profile = self::make_profile($data['points']);
        $asksbarrier = isset($ask['barrier']) || isset($ask['reverse_barrier']) || isset($ask['rate_step']);
        $error = match (true) {
            $isdrawn && !$isopen => 'errorprofilelocked',
            isset($ask['order']) && empty($data['constraints']) => 'errorprofileorder',
            $asksbarrier && $profile->get_highest() === null => 'errorprofilehighest',
            default => null,
        };
        return $error === null ? '' : get_string($error, 'qtype_unichem');
    }

    /**
     * Energies of the points.
     *
     * @param array[] $points Valid points.
     * @return energy_profile
     */
    public static function make_profile(array $points): energy_profile {
        $transitions = array_filter($points, static fn(array $point): bool => $point['transition'] ?? false);
        return new energy_profile(
            array_combine(array_column($points, 'point_id'), array_map('floatval', array_column($points, 'energy'))),
            array_column($transitions, 'point_id')
        );
    }

    /**
     * Ends of the vertical axis.
     *
     * @param array $data Entry with valid points.
     * @return float[]
     */
    public static function get_range(array $data): array {
        if (isset($data['range'])) {
            return array_map('floatval', $data['range']);
        }
        $energies = array_column($data['points'], 'energy');
        [$low, $high] = [(float)min($energies), (float)max($energies)];
        $size = $high > $low ? $high - $low : max(1.0, abs($high));
        // Round ends, so that the axis does not show where the lowest and the highest point are.
        $step = 10 ** floor(log10($size));
        return [floor(($low - 0.15 * $size) / $step) * $step, ceil(($high + 0.15 * $size) / $step) * $step];
    }
}
