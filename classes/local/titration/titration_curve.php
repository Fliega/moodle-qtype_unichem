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

namespace qtype_unichem\local\titration;

/**
 * Course of a titration.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface titration_curve {
    /**
     * Value that is measured after adding titrant.
     *
     * @param float $volume Volume of the titrant in mL.
     * @return float pH, or potential in V.
     */
    public function get_value(float $volume): float;

    /**
     * Volume at an equivalence point.
     *
     * @param float $number Number of the point. With 0.5, the point halfway to the first one, with 1.5 halfway to the second.
     * @return float Volume of the titrant in mL.
     */
    public function get_equivalence(float $number): float;

    /**
     * Number of equivalence points.
     *
     * @return int
     */
    public function count_equivalences(): int;

    /**
     * Smallest volume that has a value.
     *
     * @return float Volume of the titrant in mL.
     */
    public function get_first_volume(): float;

    /**
     * Unit of the value.
     *
     * @return string Unit such as pH or V.
     */
    public function get_unit(): string;

    /**
     * Smallest and largest value of the axis.
     *
     * @return float[]
     */
    public function get_range(): array;
}
