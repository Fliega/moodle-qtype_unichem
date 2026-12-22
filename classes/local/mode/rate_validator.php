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

use qtype_unichem\local\kinetics\concentration_series;
use qtype_unichem\local\kinetics\initial_rates;
use qtype_unichem\local\kinetics\rate_data;
use qtype_unichem\local\quantity\unit_converter;

/**
 * Checks a rate law in the definition.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rate_validator {
    /** @var string[] Allowed keys in the definition. */
    public const KEYS = [
        'name', 'reactants', 'experiments', 'series', 'concentration_unit', 'time_unit', 'ask', 'tolerance', 'feedback',
    ];

    /** @var float Largest order. */
    public const MAX_ORDER = 5.0;

    /** @var int Largest number of reactants. */
    private const MAX_REACTANTS = 3;

    /** @var int Largest number of experiments or times. */
    private const MAX_ROWS = 30;

    /** @var float[] Smallest and largest measured value. */
    private const VALUES = [1e-15, 1e15];

    /**
     * Check an entry.
     *
     * @param array $data Entry with valid keys and texts.
     * @return string Problem; empty if there is none.
     */
    public static function validate(array $data): string {
        $names = $data['reactants'] ?? null;
        $isnamed = is_array($names) && array_is_list($names) && $names && count($names) <= self::MAX_REACTANTS
            && $names === array_filter($names, static fn(mixed $name): bool => part_base::is_text($name) && trim($name) !== '');
        if (!$isnamed) {
            return get_string('errorratereactants', 'qtype_unichem', self::MAX_REACTANTS);
        }
        if (!self::has_units($data)) {
            return get_string('errorrateunits', 'qtype_unichem');
        }
        if (isset($data['series']) === isset($data['experiments'])) {
            return get_string('errorratekind', 'qtype_unichem');
        }
        $isvalid = isset($data['series'])
            ? count($names) === 1 && self::is_series($data['series'])
            : self::are_experiments($data['experiments'], count($names));
        if (!$isvalid) {
            return get_string(isset($data['series']) ? 'errorrateseries' : 'errorrateexperiments', 'qtype_unichem', self::MAX_ROWS);
        }
        return self::validate_questions($data);
    }

    /**
     * Whether the units are known.
     *
     * @param array $data Entry.
     * @return bool
     */
    private static function has_units(array $data): bool {
        [$concentration, $time] = self::get_units($data);
        return is_string($concentration) && is_string($time) && unit_converter::is_known($concentration)
            && !unit_converter::is_logarithmic($concentration) && $concentration !== ''
            && preg_match('~^\w+$~', $time) && unit_converter::convert(1.0, $time, 's') !== null;
    }

    /**
     * Units of the concentrations and the times.
     *
     * @param array $data Entry.
     * @return array
     */
    public static function get_units(array $data): array {
        return [$data['concentration_unit'] ?? 'M', $data['time_unit'] ?? 's'];
    }

    /**
     * Whether an entry is a list of concentrations at different times.
     *
     * @param mixed $series Entry.
     * @return bool
     */
    private static function is_series(mixed $series): bool {
        if (!is_array($series) || array_diff(array_keys($series), ['times', 'concentrations'])) {
            return false;
        }
        [$times, $concentrations] = [$series['times'] ?? null, $series['concentrations'] ?? null];
        $isvalid = part_base::is_number_list($times, 4, self::MAX_ROWS, 0, self::VALUES[1])
            && part_base::is_number_list($concentrations, 4, self::MAX_ROWS, ...self::VALUES);
        if (!$isvalid || count($times) !== count($concentrations)) {
            return false;
        }
        for ($i = 1; $i < count($times); $i++) {
            if ($times[$i] <= $times[$i - 1]) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether an entry is a list of experiments with their initial rates.
     *
     * @param mixed $experiments Entry.
     * @param int $size Number of reactants.
     * @return bool
     */
    private static function are_experiments(mixed $experiments, int $size): bool {
        if (!is_array($experiments) || !array_is_list($experiments) || count($experiments) > self::MAX_ROWS) {
            return false;
        }
        foreach ($experiments as $experiment) {
            $isvalid = is_array($experiment) && !array_diff(array_keys($experiment), ['concentrations', 'rate'])
                && part_base::is_number_list($experiment['concentrations'] ?? null, $size, $size, ...self::VALUES)
                && part_base::is_number($experiment['rate'] ?? null, ...self::VALUES);
            if (!$isvalid) {
                return false;
            }
        }
        return count($experiments) > $size;
    }

    /**
     * Check that the measurements answer the questions.
     *
     * @param array $data Entry that is valid otherwise.
     * @return string Problem; empty if there is none.
     */
    private static function validate_questions(array $data): string {
        $orders = self::make_data($data)->get_orders();
        $ask = $data['ask'] ?? [];
        $error = match (true) {
            $orders === null || max(array_map('abs', $orders)) > self::MAX_ORDER => 'errorrateorders',
            !isset($data['series']) && (isset($ask['plot']) || isset($ask['half_life'])) => 'errorrateseriesonly',
            isset($ask['constant']) && floor(array_sum($orders)) !== array_sum($orders) => 'errorrateconstant',
            default => null,
        };
        return $error === null ? '' : get_string($error, 'qtype_unichem');
    }

    /**
     * Measurements of an entry.
     *
     * @param array $data Valid entry.
     * @return rate_data
     */
    public static function make_data(array $data): rate_data {
        if (isset($data['series'])) {
            return new concentration_series(
                array_map('floatval', $data['series']['times']),
                array_map('floatval', $data['series']['concentrations'])
            );
        }
        return new initial_rates(
            array_map(static fn(array $one): array => array_map('floatval', $one['concentrations']), $data['experiments']),
            array_map('floatval', array_column($data['experiments'], 'rate'))
        );
    }
}
