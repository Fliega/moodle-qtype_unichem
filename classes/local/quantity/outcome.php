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
 * Result of comparing an answer with a quantity.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum outcome: string {
    // Right value and right number of significant figures.
    case CORRECT = 'correct';

    // Right value, wrong number of significant figures.
    case SIGFIGS = 'sigfigs';

    // Wrong value.
    case INCORRECT = 'incorrect';

    // The unit is missing.
    case MISSINGUNIT = 'missingunit';

    // The unit is unknown or belongs to another kind of quantity.
    case WRONGUNIT = 'wrongunit';

    // Not a number.
    case UNREADABLE = 'unreadable';

    // No answer.
    case BLANK = 'blank';

    /**
     * Fraction earned.
     *
     * @return float
     */
    public function fraction(): float {
        return match ($this) {
            self::CORRECT => 1.0,
            self::SIGFIGS => 0.8,
            default => 0.0,
        };
    }

    /**
     * Description for students.
     *
     * @return string
     */
    public function description(): string {
        return get_string('outcome_' . $this->value, 'qtype_unichem');
    }
}
