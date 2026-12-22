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

namespace qtype_unichem\local\quantity;

/**
 * A unit reduced to SI base units.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class unit {
    /**
     * Constructor.
     *
     * @param float $factor Factor to the SI unit.
     * @param int[] $dimensions Exponents of metre, kilogram, second, ampere, kelvin and mole.
     * @param float $offset Zero point in the SI unit, for degrees Celsius.
     */
    public function __construct(
        /** @var float Factor to the SI unit. */
        public readonly float $factor,
        /** @var int[] Exponents of metre, kilogram, second, ampere, kelvin and mole. */
        public readonly array $dimensions,
        /** @var float Zero point in the SI unit. */
        public readonly float $offset = 0.0,
    ) {
    }

    /**
     * This unit times a power of another unit.
     *
     * @param unit $other Other unit.
     * @param int $power Exponent of the other unit.
     * @return unit
     */
    public function times(unit $other, int $power): unit {
        $dimensions = [];
        foreach ($this->dimensions as $i => $exponent) {
            $dimensions[] = $exponent + $power * $other->dimensions[$i];
        }
        return new unit($this->factor * $other->factor ** $power, $dimensions);
    }

    /**
     * Whether the unit has no physical dimension.
     *
     * @return bool
     */
    public function is_dimensionless(): bool {
        return !array_filter($this->dimensions);
    }
}
