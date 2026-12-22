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

namespace qtype_unichem\local\thermodynamics;

/**
 * Reversible changes of an ideal gas, one after the other. Volumes are in L, pressures in bar and energies in J.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gas_path {
    /** @var string Constant temperature. */
    public const ISOTHERMAL = 'isothermal';

    /** @var string No heat. */
    public const ADIABATIC = 'adiabatic';

    /** @var string Constant pressure. */
    public const ISOBARIC = 'isobaric';

    /** @var string Constant volume. */
    public const ISOCHORIC = 'isochoric';

    /** @var string[] All kinds of changes. */
    public const PROCESSES = [self::ISOTHERMAL, self::ADIABATIC, self::ISOBARIC, self::ISOCHORIC];

    /** @var float Joule in one bar times litre. */
    private const JOULE = 100.0;

    /** @var float Differences up to this share count as equal. */
    private const EQUAL = 1e-9;

    /**
     * Constructor.
     *
     * @param float[][] $states Volume and pressure of each state, both positive.
     * @param string[] $processes Kind of the change after each state but the last.
     * @param float $capacity Heat capacity at constant volume in units of the gas constant.
     */
    public function __construct(
        /** @var float[][] Volume and pressure of each state. */
        public readonly array $states,
        /** @var string[] Kind of the change after each state but the last. */
        public readonly array $processes,
        /** @var float Heat capacity at constant volume in units of the gas constant. */
        private readonly float $capacity,
    ) {
    }

    /**
     * Another path of the same gas.
     *
     * @param float[][] $states Volume and pressure of each state, both positive.
     * @param string[] $processes Kind of the change after each state but the last.
     * @return self
     */
    public function with(array $states, array $processes): self {
        return new self($states, $processes, $this->capacity);
    }

    /**
     * State after a change.
     *
     * @param float[] $state Volume and pressure before it.
     * @param string $process Kind of the change.
     * @param float|null $volume Volume after it, null if the pressure is given.
     * @param float|null $pressure Pressure after it, null if the volume is given.
     * @param float $capacity Heat capacity at constant volume in units of the gas constant.
     * @return float[]|null Volume and pressure, null if the given value does not determine them.
     */
    public static function move(array $state, string $process, ?float $volume, ?float $pressure, float $capacity): ?array {
        [$oldvolume, $oldpressure] = $state;
        if ($process === self::ISOBARIC || $process === self::ISOCHORIC) {
            $isknown = $process === self::ISOBARIC ? $volume !== null : $pressure !== null;
            return $isknown ? [$volume ?? $oldvolume, $pressure ?? $oldpressure] : null;
        }
        $exponent = $process === self::ISOTHERMAL ? 1.0 : 1 + 1 / $capacity;
        return $volume !== null
            ? [$volume, $oldpressure * ($oldvolume / $volume) ** $exponent]
            : [$oldvolume * ($oldpressure / $pressure) ** (1 / $exponent), $pressure];
    }

    /**
     * Whether two values are the same.
     *
     * @param float $first Value.
     * @param float $second Other value.
     * @param float $share Accepted difference as a share of the value.
     * @return bool
     */
    private static function is_same(float $first, float $second, float $share = self::EQUAL): bool {
        return abs($first - $second) <= $share * abs($first);
    }

    /**
     * Whether the last state is the first one again.
     *
     * @param float $share Accepted difference as a share of the values.
     * @return bool
     */
    public function is_closed(float $share = self::EQUAL): bool {
        [$first, $last] = [$this->states[0], $this->states[count($this->states) - 1]];
        return self::is_same($first[0], $last[0], $share) && self::is_same($first[1], $last[1], $share);
    }

    /**
     * Work done by the gas in a change.
     *
     * @param int $index Number of the change, from 0.
     * @return float Work in J.
     */
    private function get_step_work(int $index): float {
        [[$volume, $pressure], [$newvolume, $newpressure]] = [$this->states[$index], $this->states[$index + 1]];
        return self::JOULE * match ($this->processes[$index]) {
            self::ISOTHERMAL => $pressure * $volume * log($newvolume / $volume),
            self::ADIABATIC => $this->capacity * ($pressure * $volume - $newpressure * $newvolume),
            self::ISOBARIC => $pressure * ($newvolume - $volume),
            self::ISOCHORIC => 0.0,
        };
    }

    /**
     * Rise of the internal energy between two states.
     *
     * @param int $from Number of the state before, from 0.
     * @param int $to Number of the state after.
     * @return float Energy in J.
     */
    private function get_rise(int $from, int $to): float {
        [[$volume, $pressure], [$newvolume, $newpressure]] = [$this->states[$from], $this->states[$to]];
        return self::JOULE * $this->capacity * ($newpressure * $newvolume - $pressure * $volume);
    }

    /**
     * Work done by the gas on the whole path.
     *
     * @return float Work in J.
     */
    public function get_work(): float {
        return array_sum(array_map(fn(int $index): float => $this->get_step_work($index), array_keys($this->processes)));
    }

    /**
     * Rise of the internal energy on the whole path.
     *
     * @return float Energy in J.
     */
    public function get_energy(): float {
        return $this->is_closed() ? 0.0 : $this->get_rise(0, count($this->states) - 1);
    }

    /**
     * Heat taken up less heat given off on the whole path.
     *
     * @return float Heat in J.
     */
    public function get_heat(): float {
        return $this->get_work() + $this->get_energy();
    }

    /**
     * Work of a cycle as a share of the heat that is taken up.
     *
     * @return float|null Null if the path is not a cycle that does work.
     */
    public function get_efficiency(): ?float {
        $taken = 0.0;
        foreach (array_keys($this->processes) as $index) {
            $heat = $this->processes[$index] === self::ADIABATIC
                ? 0.0 : $this->get_step_work($index) + $this->get_rise($index, $index + 1);
            $taken += max(0.0, $heat);
        }
        $work = $this->get_work();
        return $this->is_closed() && $work > 0 && $taken > 0 ? $work / $taken : null;
    }
}
