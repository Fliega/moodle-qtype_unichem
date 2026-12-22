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
 * One kind of chemistry task: its answer fields, its grading and what the browser may know about it.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class mode_base {
    /**
     * Constructor.
     *
     * @param array $definition Definition that passed {@see mode_base::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(
        /** @var array Definition with the key. */
        protected readonly array $definition,
        /** @var settings Grading settings. */
        protected readonly settings $settings,
    ) {
    }

    /**
     * Check a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[] Problems in the language of the user; empty if there are none.
     */
    abstract public static function validate(array $definition): array;

    /**
     * Answer fields with their parameter types.
     *
     * @return array<string, string>
     */
    abstract public function get_expected_data(): array;

    /**
     * An answer that earns full marks.
     *
     * @return array<string, string>
     */
    abstract public function get_correct_response(): array;

    /**
     * Grade an answer.
     *
     * @param array $response Answer.
     * @return result
     */
    abstract public function grade(array $response): result;

    /**
     * What keeps an answer from being complete.
     *
     * @param array $response Answer.
     * @return string Message for students; empty if the answer is complete.
     */
    abstract public function get_validation_error(array $response): string;

    /**
     * The answer in one line.
     *
     * @param array $response Answer.
     * @return string|null Null if there is no answer.
     */
    abstract public function summarise(array $response): ?string;

    /**
     * Data for showing the task.
     *
     * Built from an explicit list of fields. It must never contain anything that helps to find the answer.
     *
     * @return array
     */
    abstract public function export_task(): array;

    /**
     * Feedback of the author by the id of the part.
     *
     * @return array<string, string>
     */
    abstract public function get_feedback(): array;

    /**
     * Pictures that show how a wrong answer differs from the key. They give the key away.
     *
     * @param array $response Answer.
     * @return array<string, array> By the id of the item, for items with such a picture. For structures: rights, the right
     *     drawings, answer, the drawing of the student, and arrows, whether these count. For complexes: complex, with metal,
     *     geometry, tokens, the right ones turned to fit best, and marks, the places that differ. For profiles: stops.
     */
    abstract public function export_comparison(array $response): array;

    /**
     * The key for showing the right answers.
     *
     * @return array[] With id, label, answer, isformula, whether the answer is a formula, and for structures the drawing.
     */
    abstract public function export_key(): array;

    /**
     * All results that a part can have, for the response analysis.
     *
     * @return array<string, array<string, possible_result>> Results by the id of the part and their code.
     */
    abstract public function get_outcomes(): array;
}
