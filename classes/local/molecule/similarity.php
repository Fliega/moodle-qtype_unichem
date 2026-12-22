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

namespace qtype_unichem\local\molecule;

/**
 * How a structure relates to the right one.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum similarity {
    // The same molecule.
    case SAME;

    // The mirror image.
    case ENANTIOMER;

    // The same bonds, but fewer stereocentres and double bonds have a configuration.
    case STEREO_MISSING;

    // The same bonds with another configuration.
    case STEREO_DIFFERENT;

    // The same molecular formula with other bonds.
    case ISOMER;

    // Another molecular formula.
    case DIFFERENT;

    /**
     * Compare two molecules.
     *
     * @param molecule $right Right molecule.
     * @param molecule $answer Molecule to check.
     * @param bool $stereo Whether stereochemistry counts.
     * @return self
     * @throws molecule_exception If a molecule is too complex.
     */
    public static function compare(molecule $right, molecule $answer, bool $stereo = true): self {
        if ($right->get_formula() !== $answer->get_formula()) {
            return self::DIFFERENT;
        }
        if (canonicalizer::canonicalise($right, false)->key !== canonicalizer::canonicalise($answer, false)->key) {
            return self::ISOMER;
        }
        if (!$stereo) {
            return self::SAME;
        }
        $rightform = canonicalizer::canonicalise($right);
        $answerform = canonicalizer::canonicalise($answer);
        if ($rightform->key === $answerform->key) {
            return self::SAME;
        }
        if ($answerform->stereocount < $rightform->stereocount) {
            return self::STEREO_MISSING;
        }
        $mirrored = canonicalizer::canonicalise($answer->mirror());
        return $rightform->key === $mirrored->key ? self::ENANTIOMER : self::STEREO_DIFFERENT;
    }
}
