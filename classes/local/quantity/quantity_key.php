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
 * The right answer to a question for a quantity, and how close an answer has to be.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quantity_key {
    /** @var float Room for rounding in floating point comparisons. */
    private const EPSILON = 1e-9;

    /**
     * Constructor.
     *
     * @param float $value Value.
     * @param string $unit Unit.
     * @param bool $unitshown Whether the unit is printed next to the field, so that a plain number is enough.
     * @param float $relative Relative tolerance, used without an absolute one.
     * @param float|null $absolute Absolute tolerance in the unit of the key.
     * @param int|null $figures Significant figures wanted, or null if they do not count.
     * @param int $figurestolerance Accepted difference in significant figures.
     */
    public function __construct(
        /** @var float Value. */
        private readonly float $value,
        /** @var string Unit. */
        private readonly string $unit,
        /** @var bool Whether a plain number is enough. */
        private readonly bool $unitshown,
        /** @var float Relative tolerance. */
        private readonly float $relative,
        /** @var float|null Absolute tolerance. */
        private readonly ?float $absolute = null,
        /** @var int|null Significant figures wanted. */
        private readonly ?int $figures = null,
        /** @var int Accepted difference in significant figures. */
        private readonly int $figurestolerance = 0,
    ) {
    }

    /**
     * Compare an answer with the key.
     *
     * @param string $answer Answer as typed.
     * @return outcome
     */
    public function check(string $answer): outcome {
        if (trim($answer) === '') {
            return outcome::BLANK;
        }
        $quantity = quantity::parse($answer);
        if ($quantity === null) {
            return outcome::UNREADABLE;
        }
        $isbare = $quantity->unit === '' && !unit_converter::is_dimensionless($this->unit);
        if ($isbare && !$this->unitshown) {
            return outcome::MISSINGUNIT;
        }
        return $this->compare($quantity, $isbare ? $this->unit : $quantity->unit);
    }

    /**
     * Compare a quantity with the key.
     *
     * @param quantity $quantity Quantity.
     * @param string $unit Its unit.
     * @return outcome
     */
    private function compare(quantity $quantity, string $unit): outcome {
        $value = unit_converter::convert($quantity->value, $unit, $this->unit);
        if ($value === null) {
            return outcome::WRONGUNIT;
        }
        if (!$this->is_close($value)) {
            return outcome::INCORRECT;
        }
        $logarithmic = unit_converter::is_logarithmic($this->unit);
        $exact = $this->figures === null
            || $quantity->has_significant_figures($this->figures, $this->figurestolerance, $logarithmic);
        return $exact ? outcome::CORRECT : outcome::SIGFIGS;
    }

    /**
     * Whether a value is within the tolerance.
     *
     * A right value that was calculated from the answers of a student can be too large for a number. Nothing is close to it.
     *
     * @param float $value Value in the unit of the key.
     * @return bool
     */
    private function is_close(float $value): bool {
        $tolerance = $this->absolute ?? $this->relative * abs($this->value);
        $limit = $tolerance + self::EPSILON * abs($this->value);
        return is_finite($limit) && abs($value - $this->value) <= $limit;
    }
}
