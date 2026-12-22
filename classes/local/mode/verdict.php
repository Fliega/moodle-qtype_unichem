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

/**
 * Result of a part that is not a quantity: an equation, a Lewis structure or a drawing.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum verdict: string {
    // Right.
    case CORRECT = 'correct';

    // Balanced, but not with the smallest whole numbers.
    case MULTIPLE = 'multiple';

    // Atoms or charges differ between both sides.
    case UNBALANCED = 'unbalanced';

    // Right for some of the atoms.
    case PARTIAL = 'partial';

    // Follows the rules, but another structure is better.
    case POSSIBLE = 'possible';

    // Wrong number of electrons in the structure.
    case ELECTRONS = 'electrons';

    // Shells with too few or too many electrons.
    case SHELLS = 'shells';

    // Cannot be checked without a right Lewis structure.
    case NOSTRUCTURE = 'nostructure';

    // The mirror image of the right structure.
    case ENANTIOMER = 'enantiomer';

    // Right bonds, but wedges or a double bond geometry are missing.
    case STEREOMISSING = 'stereomissing';

    // Right bonds with another configuration.
    case STEREO = 'stereo';

    // Atoms with too many bonds.
    case VALENCE = 'valence';

    // Right molecular formula, wrong bonds.
    case ISOMER = 'isomer';

    // Another molecule.
    case DIFFERENT = 'different';

    // A drawing that cannot be read or compared.
    case UNUSABLE = 'unusable';

    // Wrong.
    case INCORRECT = 'incorrect';

    // Not a number that fits here.
    case UNREADABLE = 'unreadable';

    // No answer.
    case BLANK = 'blank';

    /**
     * Fraction earned. For partly right answers, a typical value; the real one depends on the answer.
     *
     * @return float
     */
    public function fraction(): float {
        return match ($this) {
            self::CORRECT => 1.0,
            self::MULTIPLE => 0.8,
            self::PARTIAL, self::POSSIBLE, self::ENANTIOMER, self::STEREOMISSING, self::STEREO => 0.5,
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
