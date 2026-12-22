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

use qtype_unichem\local\thermodynamics\phase_diagram;

/**
 * Checks a phase diagram in the definition.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class phase_validator {
    /** @var string[] Allowed keys in the definition. */
    public const KEYS = [
        'name', 'triple', 'critical', 'boiling_point', 'melting_slope', 'sublimation_heat', 'axes', 'points',
        'transition_pressure', 'ask', 'tolerance', 'feedback',
    ];

    /** @var string[] Allowed keys of a point. */
    private const POINT_KEYS = ['point_id', 'temperature_k', 'pressure_bar', 'label', 'weight', 'feedback'];

    /** @var float[] Smallest and largest temperature. */
    private const TEMPERATURES = [0.1, 20000];

    /** @var float[] Smallest and largest pressure. */
    private const PRESSURES = [1e-12, 1e7];

    /** @var int Largest number of points. */
    private const MAX_POINTS = 10;

    /**
     * Check an entry.
     *
     * @param array $data Entry with valid keys and texts.
     * @return string Problem; empty if there is none.
     */
    public static function validate(array $data): string {
        [$triple, $critical] = [$data['triple'] ?? null, $data['critical'] ?? null];
        $isvalid = self::is_condition($triple) && self::is_condition($critical)
            && $critical['temperature_k'] > $triple['temperature_k'] && $critical['pressure_bar'] > $triple['pressure_bar'];
        if (!$isvalid) {
            return get_string('errorphaseends', 'qtype_unichem');
        }
        $slope = $data['melting_slope'] ?? null;
        $isvalid = part_base::is_number($slope, -1e6, 1e6) && abs($slope) >= 1
            && part_base::is_number($data['sublimation_heat'] ?? null, 0.01, 2000);
        if (!$isvalid) {
            return get_string('errorphasevalues', 'qtype_unichem');
        }
        if (isset($data['boiling_point']) && !self::is_boiling($data)) {
            return get_string('errorphaseboiling', 'qtype_unichem');
        }
        if (!self::are_axes($data)) {
            return get_string('errorphaseaxes', 'qtype_unichem');
        }
        return self::validate_questions($data);
    }

    /**
     * Whether an entry has a temperature and a pressure.
     *
     * @param mixed $data Entry.
     * @return bool
     */
    private static function is_condition(mixed $data): bool {
        return is_array($data) && !array_diff(array_keys($data), ['temperature_k', 'pressure_bar'])
            && part_base::is_number($data['temperature_k'] ?? null, ...self::TEMPERATURES)
            && part_base::is_number($data['pressure_bar'] ?? null, ...self::PRESSURES);
    }

    /**
     * Whether the boiling point fits the triple point and the critical point.
     *
     * @param array $data Entry that is valid otherwise.
     * @return bool
     */
    private static function is_boiling(array $data): bool {
        [$triple, $critical] = [$data['triple'], $data['critical']];
        return $triple['pressure_bar'] < phase_diagram::ATMOSPHERE && $critical['pressure_bar'] > phase_diagram::ATMOSPHERE
            && part_base::is_number($data['boiling_point'], $triple['temperature_k'] + 0.01, $critical['temperature_k'] - 0.01)
            && self::make_diagram($data)->is_rising();
    }

    /**
     * Whether the axes show the triple point and the critical point.
     *
     * @param array $data Entry with valid points.
     * @return bool
     */
    private static function are_axes(array $data): bool {
        if (isset($data['axes'])) {
            $axes = $data['axes'];
            $isvalid = is_array($axes) && !array_diff(array_keys($axes), ['temperature_k', 'pressure_bar'])
                && part_base::is_number_list($axes['temperature_k'] ?? null, 2, 2, ...self::TEMPERATURES)
                && part_base::is_number_list($axes['pressure_bar'] ?? null, 2, 2, 1e-15, 1e10);
            if (!$isvalid) {
                return false;
            }
        }
        [$temperatures, $pressures] = self::get_axes($data);
        return $temperatures[0] < $data['triple']['temperature_k'] && $temperatures[1] > $data['critical']['temperature_k']
            && $pressures[0] < $data['triple']['pressure_bar'] && $pressures[1] > $data['critical']['pressure_bar'];
    }

    /**
     * Check that the questions have an answer.
     *
     * @param array $data Entry that is valid otherwise.
     * @return string Problem; empty if there is none.
     */
    private static function validate_questions(array $data): string {
        $points = $data['points'] ?? [];
        if (!is_array($points) || !array_is_list($points) || count($points) > self::MAX_POINTS) {
            return get_string('errorphasepoints', 'qtype_unichem', self::MAX_POINTS);
        }
        if (isset($data['ask']['points']) !== (bool)$points) {
            return get_string('errorphaseask', 'qtype_unichem');
        }
        $ids = [];
        foreach ($points as $index => $point) {
            if (!self::is_point($point, $data)) {
                $name = is_array($point) && is_string($point['point_id'] ?? null) ? $point['point_id'] : (string)($index + 1);
                return get_string('errorphasepoint', 'qtype_unichem', $name);
            }
            $ids[] = strtolower($point['point_id']);
        }
        if (count($ids) !== count(array_unique($ids))) {
            return get_string('errorpointduplicate', 'qtype_unichem');
        }
        $pressure = $data['transition_pressure'] ?? phase_diagram::ATMOSPHERE;
        $isvalid = part_base::is_number($pressure, self::get_axes($data)[1][0], $data['critical']['pressure_bar']);
        return $isvalid || !isset($data['ask']['transition']) && !isset($data['transition_pressure'])
            ? '' : get_string('errorphasetransition', 'qtype_unichem');
    }

    /**
     * Whether an entry is a point in the diagram that does not lie on a line.
     *
     * @param mixed $point Entry.
     * @param array $data Entry of the diagram.
     * @return bool
     */
    private static function is_point(mixed $point, array $data): bool {
        $isvalid = is_array($point) && !array_diff(array_keys($point), self::POINT_KEYS)
            && is_string($point['point_id'] ?? null) && preg_match('~^[A-Za-z][A-Za-z0-9_]{0,19}$~D', $point['point_id'])
            && part_base::is_text($point['label'] ?? '') && part_base::is_text($point['feedback'] ?? '')
            && part_base::is_weight($point['weight'] ?? 1);
        [$temperatures, $pressures] = self::get_axes($data);
        $isvalid = $isvalid && part_base::is_number($point['temperature_k'] ?? null, ...$temperatures)
            && part_base::is_number($point['pressure_bar'] ?? null, ...$pressures);
        if (!$isvalid) {
            return false;
        }
        $diagram = self::make_diagram($data);
        [$temperature, $pressure] = [(float)$point['temperature_k'], (float)$point['pressure_bar']];
        $near = array_map(
            static fn(array $change): string => $diagram->get_phase($temperature * $change[0], $pressure * $change[1])->value,
            [[1, 1], [0.995, 1], [1.005, 1], [1, 0.95], [1, 1.05]]
        );
        return count(array_unique($near)) === 1;
    }

    /**
     * Pressure at which the temperature of a transition is asked for.
     *
     * @param array $data Valid entry.
     * @return float
     */
    public static function get_transition_pressure(array $data): float {
        return (float)($data['transition_pressure'] ?? phase_diagram::ATMOSPHERE);
    }

    /**
     * Ends of the axes.
     *
     * @param array $data Entry with valid triple and critical points.
     * @return float[][] Temperatures and pressures.
     */
    public static function get_axes(array $data): array {
        if (isset($data['axes'])) {
            return [
                array_map('floatval', $data['axes']['temperature_k']), array_map('floatval', $data['axes']['pressure_bar']),
            ];
        }
        [$triple, $critical] = [$data['triple'], $data['critical']];
        return [
            [round(0.7 * $triple['temperature_k'], 1), round(1.2 * $critical['temperature_k'], 1)],
            [
                10 ** (floor(log10($triple['pressure_bar'])) - 1),
                10 ** ceil(log10($critical['pressure_bar']) + 0.3),
            ],
        ];
    }

    /**
     * Diagram of an entry.
     *
     * @param array $data Entry with valid values.
     * @return phase_diagram
     */
    public static function make_diagram(array $data): phase_diagram {
        return new phase_diagram(
            [(float)$data['triple']['temperature_k'], (float)$data['triple']['pressure_bar']],
            [(float)$data['critical']['temperature_k'], (float)$data['critical']['pressure_bar']],
            (float)$data['melting_slope'],
            (float)$data['sublimation_heat'],
            isset($data['boiling_point']) ? (float)$data['boiling_point'] : null
        );
    }
}
