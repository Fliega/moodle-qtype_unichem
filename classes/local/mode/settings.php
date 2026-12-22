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
    /**
     * Constructor.
     *
     * @param float $numerictolerance Relative tolerance in percent.
     * @param bool $enforcesigfigs Whether significant figures count.
     * @param int $sigfigtolerance Accepted difference in significant figures.
     * @param float $negativepenalty Share of the weight of an item taken off for a wrong answer.
     * @param bool $cascadegrading Whether an answer that builds on a wrong one is checked against that one.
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
    ) {
    }
}
