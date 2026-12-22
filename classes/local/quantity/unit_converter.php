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
 * Converts values between units of the same dimension.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class unit_converter {
    /** @var string[] Logarithmic quantities. They are written as a unit but convert to nothing else. */
    public const LOGARITHMIC = ['pH', 'pOH', 'pKa', 'pKb', 'pKw', 'pKsp'];

    /**
     * Convert a value.
     *
     * @param float $value Value.
     * @param string $from Unit of the value.
     * @param string $to Unit wanted.
     * @return float|null Null if a unit is not known or the dimensions differ.
     */
    public static function convert(float $value, string $from, string $to): ?float {
        if ($from === $to) {
            return $value;
        }
        if (self::is_logarithmic($to)) {
            return $from === '' ? $value : null;
        }
        $source = unit_parser::parse($from);
        $target = unit_parser::parse($to);
        if ($source === null || $target === null || $source->dimensions !== $target->dimensions) {
            return null;
        }
        return ($value * $source->factor + $source->offset - $target->offset) / $target->factor;
    }

    /**
     * Whether a unit can be read.
     *
     * @param string $unit Unit.
     * @return bool
     */
    public static function is_known(string $unit): bool {
        return self::is_logarithmic($unit) || unit_parser::parse($unit) !== null;
    }

    /**
     * Whether a plain number is a complete answer in this unit.
     *
     * @param string $unit Unit.
     * @return bool
     */
    public static function is_dimensionless(string $unit): bool {
        return self::is_logarithmic($unit) || (bool)unit_parser::parse($unit)?->is_dimensionless();
    }

    /**
     * Whether a unit stands for a logarithmic quantity.
     *
     * @param string $unit Unit.
     * @return bool
     */
    public static function is_logarithmic(string $unit): bool {
        return in_array($unit, self::LOGARITHMIC, true);
    }
}
