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
 * Result of one part of an answer.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class item_result {
    /**
     * Constructor.
     *
     * @param string $id Id of the part in the definition.
     * @param string $label Name of the part for students.
     * @param float $weight Weight relative to the other parts.
     * @param float $fraction Fraction earned, from 0 to 1.
     * @param bool $answered Whether there was an answer.
     * @param string $code Result in one word, used in the response analysis.
     * @param string $message Result for students.
     * @param string $answer The answer in one line.
     * @param string $feedback Feedback of the author for this mistake, replaces that of the part.
     */
    public function __construct(
        /** @var string Id of the part in the definition. */
        public readonly string $id,
        /** @var string Name of the part for students. */
        public readonly string $label,
        /** @var float Weight relative to the other parts. */
        public readonly float $weight,
        /** @var float Fraction earned. */
        public readonly float $fraction,
        /** @var bool Whether there was an answer. */
        public readonly bool $answered,
        /** @var string Result in one word. */
        public readonly string $code,
        /** @var string Result for students. */
        public readonly string $message,
        /** @var string The answer in one line. */
        public readonly string $answer = '',
        /** @var string Feedback of the author for this mistake. */
        public readonly string $feedback = '',
    ) {
    }
}
