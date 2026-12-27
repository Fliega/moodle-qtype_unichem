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
 * Grading settings of a question.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings {
    /** @var string Atoms with too many bonds are marked while students draw, and named in the result. */
    public const VALENCE_WARN = 'warn';

    /** @var string Atoms with too many bonds are only named in the result. */
    public const VALENCE_REVIEW = 'penalize';

    /** @var string Atoms with too many bonds are never pointed out. */
    public const VALENCE_IGNORE = 'ignore';

    /** @var string[] What can happen with impossible valences. */
    public const VALENCE_RULES = [self::VALENCE_WARN, self::VALENCE_REVIEW, self::VALENCE_IGNORE];

    /**
     * Constructor.
     *
     * @param float $numerictolerance Relative tolerance in percent.
     * @param bool $enforcesigfigs Whether significant figures count.
     * @param int $sigfigtolerance Accepted difference in significant figures.
     * @param float $negativepenalty Share of the weight of an item taken off for a wrong answer.
     * @param bool $cascadegrading Whether an answer that builds on a wrong one is checked against that one.
     * @param bool $enforcestereo Whether the stereochemistry of drawings counts.
     * @param string $valencelinter How atoms with too many bonds are treated, one of the constants.
     * @param int $canvaswidth Width of the drawing area.
     * @param int $canvasheight Height of the drawing area.
     */
    public function __construct(
        /** @var float Relative tolerance in percent. */
        public readonly float $numerictolerance = 2.0,
        /** @var bool Whether significant figures count. */
        public readonly bool $enforcesigfigs = false,
        /** @var int Accepted difference in significant figures. */
        public readonly int $sigfigtolerance = 0,
        /** @var float Share of the weight of an item taken off for a wrong answer. */
        public readonly float $negativepenalty = 0.0,
        /** @var bool Whether an answer that builds on a wrong one is checked against that one. */
        public readonly bool $cascadegrading = true,
        /** @var bool Whether the stereochemistry of drawings counts. */
        public readonly bool $enforcestereo = true,
        /** @var string How atoms with too many bonds are treated. */
        public readonly string $valencelinter = self::VALENCE_REVIEW,
        /** @var int Width of the drawing area. */
        public readonly int $canvaswidth = 850,
        /** @var int Height of the drawing area. */
        public readonly int $canvasheight = 550,
    ) {
    }
}
