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

use qtype_unichem\local\thermodynamics\gas_path;

/**
 * Checks changes of a gas in the definition.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gas_validator {
    /** @var string[] Allowed keys in the definition. */
    public const KEYS = ['name', 'gas', 'start', 'steps', 'axes', 'ask', 'tolerance', 'feedback'];

    /** @var string[] Allowed keys of a step. */
    private const STEP_KEYS = ['process', 'volume_l', 'pressure_bar', 'to_start', 'label'];

    /** @var array<string, float> Heat capacities at constant volume in units of the gas constant. */
    private const GASES = ['monatomic' => 1.5, 'diatomic' => 2.5];

    /** @var int Largest number of steps. */
    private const MAX_STEPS = 8;

    /** @var float[] Smallest and largest volume or pressure. */
    private const VALUES = [1e-6, 1e6];

    /** @var float Accepted gap at the end of a cycle, for given values that are rounded. */
    private const GAP = 0.02;

    /**
     * Check an entry.
     *
     * @param array $data Entry with valid keys and texts.
     * @return string Problem; empty if there is none.
     */
    public static function validate(array $data): string {
        if (!is_string($data['gas'] ?? 'monatomic') || !isset(self::GASES[$data['gas'] ?? 'monatomic'])) {
            return get_string('errorgaskind', 'qtype_unichem', implode(', ', array_keys(self::GASES)));
        }
        if (!self::is_pair($data['start'] ?? null) || !self::is_pair($data['axes'] ?? ['volume_l' => 1, 'pressure_bar' => 1])) {
            return get_string('errorgasstart', 'qtype_unichem');
        }
        $steps = $data['steps'] ?? null;
        if (!is_array($steps) || !$steps || !array_is_list($steps) || count($steps) > self::MAX_STEPS) {
            return get_string('errorgassteps', 'qtype_unichem', self::MAX_STEPS);
        }
        foreach ($steps as $index => $step) {
            if (!self::is_step($step, $index > 0 && $index === count($steps) - 1)) {
                return get_string('errorgasstep', 'qtype_unichem', [
                    'number' => $index + 1, 'processes' => implode(', ', gas_path::PROCESSES),
                ]);
            }
        }
        return self::validate_path($data);
    }

    /**
     * Whether an entry has a volume and a pressure.
     *
     * @param mixed $pair Entry.
     * @return bool
     */
    private static function is_pair(mixed $pair): bool {
        return is_array($pair) && !array_diff(array_keys($pair), ['volume_l', 'pressure_bar'])
            && part_base::is_number($pair['volume_l'] ?? null, ...self::VALUES)
            && part_base::is_number($pair['pressure_bar'] ?? null, ...self::VALUES);
    }

    /**
     * Whether an entry is a step.
     *
     * @param mixed $step Entry.
     * @param bool $canclose Whether it can lead back to the start.
     * @return bool
     */
    private static function is_step(mixed $step, bool $canclose): bool {
        if (!is_array($step) || array_diff(array_keys($step), self::STEP_KEYS) || !part_base::is_text($step['label'] ?? '')) {
            return false;
        }
        $process = $step['process'] ?? null;
        $targets = array_intersect_key($step, ['volume_l' => 1, 'pressure_bar' => 1, 'to_start' => 1]);
        if (!in_array($process, gas_path::PROCESSES, true) || count($targets) !== 1) {
            return false;
        }
        if (isset($step['to_start'])) {
            return $canclose && $step['to_start'] === true;
        }
        $wrong = [gas_path::ISOBARIC => 'pressure_bar', gas_path::ISOCHORIC => 'volume_l'][$process] ?? '';
        return !isset($targets[$wrong]) && part_base::is_number(reset($targets), ...self::VALUES);
    }

    /**
     * Check that the path closes where it should, and that the questions have an answer.
     *
     * @param array $data Entry that is valid otherwise.
     * @return string Problem; empty if there is none.
     */
    private static function validate_path(array $data): string {
        $path = self::make_path($data);
        $axes = self::get_axes($data, $path);
        [$volumes, $pressures] = [array_column($path->states, 0), array_column($path->states, 1)];
        $values = [...$volumes, ...$pressures];
        $isknown = min($values) >= self::VALUES[0] / 100 && max($values) <= 100 * self::VALUES[1];
        $ischanging = array_filter(
            array_keys($path->processes),
            static fn(int $index): bool => $path->states[$index] == $path->states[$index + 1]
        ) === [];
        $last = $data['steps'][count($data['steps']) - 1];
        $error = match (true) {
            !$isknown, max($volumes) > $axes[0], max($pressures) > $axes[1] => 'errorgasaxes',
            !$ischanging => 'errorgassame',
            isset($last['to_start']) && !self::is_closing($data) => 'errorgasclosed',
            isset($data['ask']['efficiency']) && $path->get_efficiency() === null => 'errorgasefficiency',
            default => null,
        };
        return $error === null ? '' : get_string($error, 'qtype_unichem');
    }

    /**
     * Whether the last step can lead back to the start.
     *
     * @param array $data Entry whose last step does so.
     * @return bool
     */
    private static function is_closing(array $data): bool {
        $states = self::make_path($data)->states;
        [$state, $start] = [$states[count($states) - 2], $states[0]];
        $process = $data['steps'][count($data['steps']) - 1]['process'];
        $ispressure = $process === gas_path::ISOCHORIC;
        $end = gas_path::move(
            $state,
            $process,
            $ispressure ? null : $start[0],
            $ispressure ? $start[1] : null,
            self::get_capacity($data)
        );
        return (new gas_path([$start, $end], [$process], self::get_capacity($data)))->is_closed(self::GAP);
    }

    /**
     * Heat capacity of the gas.
     *
     * @param array $data Entry.
     * @return float Heat capacity at constant volume in units of the gas constant.
     */
    private static function get_capacity(array $data): float {
        return self::GASES[$data['gas'] ?? 'monatomic'];
    }

    /**
     * Describe the gas for students.
     *
     * @param array $data Valid entry.
     * @return string
     */
    public static function describe_gas(array $data): string {
        return get_string('gas_' . ($data['gas'] ?? 'monatomic'), 'qtype_unichem');
    }

    /**
     * Path of an entry.
     *
     * @param array $data Entry with valid steps.
     * @return gas_path
     */
    public static function make_path(array $data): gas_path {
        $capacity = self::get_capacity($data);
        $states = [[(float)$data['start']['volume_l'], (float)$data['start']['pressure_bar']]];
        foreach ($data['steps'] as $index => $step) {
            $states[] = isset($step['to_start']) ? $states[0] : gas_path::move(
                $states[$index],
                $step['process'],
                isset($step['volume_l']) ? (float)$step['volume_l'] : null,
                isset($step['pressure_bar']) ? (float)$step['pressure_bar'] : null,
                $capacity
            );
        }
        return new gas_path($states, array_column($data['steps'], 'process'), $capacity);
    }

    /**
     * Ends of the axes.
     *
     * @param array $data Entry.
     * @param gas_path $path Its path.
     * @return float[] Largest volume and pressure.
     */
    public static function get_axes(array $data, gas_path $path): array {
        if (isset($data['axes'])) {
            return [(float)$data['axes']['volume_l'], (float)$data['axes']['pressure_bar']];
        }
        return array_map(static function (int $i) use ($path): float {
            $wanted = 1.15 * max(array_column($path->states, $i));
            $power = 10 ** floor(log10($wanted));
            // Round ends, so that the axes do not show where the last state is.
            foreach ([1, 1.5, 2, 3, 4, 5, 6, 8] as $factor) {
                if ($factor * $power >= $wanted) {
                    return (float)($factor * $power);
                }
            }
            return 10.0 * $power;
        }, [0, 1]);
    }
}
