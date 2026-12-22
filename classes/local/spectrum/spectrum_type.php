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
 * Kinds of spectra with their axes.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum spectrum_type: string {
    // Proton NMR.
    case PROTON = '1H_NMR';

    // Carbon-13 NMR.
    case CARBON = '13C_NMR';

    // Infrared.
    case INFRARED = 'IR';

    // Mass spectrum.
    case MASS = 'MS';

    /**
     * Name for people.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('spectrum_' . strtolower($this->name), 'qtype_unichem');
    }

    /**
     * Unit of the horizontal axis.
     *
     * @return string
     */
    public function get_unit(): string {
        return match ($this) {
            self::PROTON, self::CARBON => 'ppm',
            self::INFRARED => "cm\u{207B}\u{00B9}",
            self::MASS => 'm/z',
        };
    }

    /**
     * Smallest and largest position of a peak.
     *
     * @return float[]
     */
    public function get_limits(): array {
        return match ($this) {
            self::PROTON => [-50.0, 100.0],
            self::CARBON => [-300.0, 500.0],
            self::INFRARED => [10.0, 15000.0],
            self::MASS => [1.0, 10000.0],
        };
    }

    /**
     * Ends of the horizontal axis that are always shown, the left one first.
     *
     * @return float[]
     */
    public function get_axis(): array {
        return match ($this) {
            self::PROTON => [10.0, 0.0],
            self::CARBON => [200.0, 0.0],
            self::INFRARED => [4000.0, 500.0],
            self::MASS => [0.0, 50.0],
        };
    }

    /**
     * Whether the values fall from left to right.
     *
     * @return bool
     */
    public function is_reversed(): bool {
        return $this !== self::MASS;
    }

    /**
     * Half of the width of a peak at half of its height, in the unit of the axis.
     *
     * @return float
     */
    public function get_peak_width(): float {
        return match ($this) {
            self::PROTON => 0.0015,
            self::CARBON => 0.05,
            self::INFRARED => 15.0,
            self::MASS => 0.0,
        };
    }

    /**
     * Distance at which two maxima of a measured spectrum count as different peaks.
     *
     * @return float
     */
    public function get_peak_distance(): float {
        return match ($this) {
            self::PROTON => 0.1,
            self::CARBON => 0.5,
            self::INFRARED => 30.0,
            self::MASS => 0.5,
        };
    }

    /**
     * Whether a peak belongs to several atoms together, as to a bond or a fragment, and not to each of them.
     *
     * @return bool
     */
    public function is_joint(): bool {
        return $this === self::INFRARED || $this === self::MASS;
    }

    /**
     * Write a position.
     *
     * @param float $position Position.
     * @return string Without the unit.
     */
    public function format_position(float $position): string {
        return match ($this) {
            self::PROTON => sprintf('%.2F', $position),
            self::CARBON => sprintf('%.1F', $position),
            self::INFRARED => sprintf('%.0F', $position),
            self::MASS => (string)round($position, 4),
        };
    }

    /**
     * Write a position with its unit.
     *
     * @param float $position Position.
     * @return string
     */
    public function describe_position(float $position): string {
        $text = $this->format_position($position);
        return $this === self::MASS ? $this->get_unit() . ' ' . $text : $text . ' ' . $this->get_unit();
    }
}
