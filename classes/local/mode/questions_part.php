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

use qtype_unichem\local\quantity\outcome;

/**
 * A part whose items are single questions with one field each.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class questions_part extends part_base {
    /** @var float Smallest tolerance in percent for results of a fit. */
    private const FIT_TOLERANCE = 5.0;

    /** @var array<string, question>|null Questions once they were made. */
    private ?array $questions = null;

    /**
     * Make the questions.
     *
     * @return question[] In the order in which they are shown.
     */
    abstract protected function make_questions(): array;

    /**
     * The question with the answer that follows from the student's own, wrong answers to other questions.
     *
     * @param question $question Question.
     * @param array $response Answer.
     * @return question|null Null if it does not depend on other answers, or they cannot be used.
     */
    protected function get_own_question(question $question, array $response): ?question {
        return null;
    }

    /**
     * Questions by the id of their item.
     *
     * @return array<string, question>
     */
    final protected function get_questions(): array {
        if ($this->questions === null) {
            $questions = $this->make_questions();
            $this->questions = array_combine(array_map(static fn(question $one): string => $one->id, $questions), $questions);
        }
        return $this->questions;
    }

    /**
     * Check what all these parts have in common.
     *
     * @param mixed $data Entry.
     * @param string[] $keys Allowed keys.
     * @param string[] $asks Names of what students can be asked for.
     * @param array $default Weights if there is no "ask".
     * @return string Problem; empty if there is none.
     */
    final protected static function validate_frame(mixed $data, array $keys, array $asks, array $default): string {
        if (!is_array($data) || array_diff(array_keys($data), $keys)) {
            return get_string('errortitrationkeys', 'qtype_unichem', implode(', ', $keys));
        }
        if (!self::is_ask($data['ask'] ?? $default, $asks)) {
            return get_string('errorlewisask', 'qtype_unichem', implode(', ', $asks));
        }
        if (!self::is_text($data['name'] ?? '') || !self::is_text($data['feedback'] ?? '')) {
            return get_string('errorlewistext', 'qtype_unichem');
        }
        return self::is_weight($data['tolerance'] ?? 0) ? '' : get_string('errortolerance', 'qtype_unichem');
    }

    /**
     * Accepted difference as a share of the right number, for results of a fit.
     *
     * @return float
     */
    final protected function get_fit_tolerance(): float {
        return ($this->data['tolerance'] ?? max(self::FIT_TOLERANCE, $this->settings->numerictolerance)) / 100;
    }

    #[\Override]
    public function get_correct_response(): array {
        $response = [];
        foreach ($this->get_questions() as $question) {
            $response[$question->field] = $question->get_answer();
        }
        return $response;
    }

    /**
     * Check the answer to a question.
     *
     * @param question $question Question.
     * @param array $response Answer.
     * @return possible_result One of {@see verdict} or {@see outcome}.
     */
    private function judge(question $question, array $response): possible_result {
        $answer = $question->read($response);
        $outcome = $question->check($answer);
        if ($this->settings->cascadegrading && in_array($outcome, [outcome::INCORRECT, outcome::WRONGUNIT], true)) {
            $own = $this->get_own_question($question, $response);
            return $own?->check($answer) === outcome::CORRECT ? verdict::FOLLOWS : $outcome;
        }
        return $outcome;
    }

    #[\Override]
    public function grade(array $response): array {
        $items = [];
        foreach ($this->get_questions() as $id => $question) {
            $result = $this->judge($question, $response);
            $items[$id] = new item_result(
                $id,
                $question->label,
                $question->weight,
                $result->fraction(),
                $result !== outcome::BLANK,
                $result->value,
                $result->description(),
                $question->write($question->read($response))
            );
        }
        return $items;
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $unreadable = [];
        foreach ($this->get_questions() as $question) {
            $outcome = $question->check($question->read($response));
            if ($outcome === outcome::UNREADABLE || $outcome === outcome::WRONGUNIT) {
                $unreadable[] = $question->label;
            }
        }
        if ($unreadable) {
            return get_string('pleasecorrect', 'qtype_unichem', implode('; ', $unreadable));
        }
        return self::is_filled($response, $this->get_field_names()) ? '' : get_string('pleasefillall', 'qtype_unichem');
    }

    /**
     * What students may know about some of the questions.
     *
     * @param question[] $questions Questions.
     * @return array[]
     */
    final protected static function export_questions(array $questions): array {
        return array_values(array_map(static fn(question $question): array => $question->export(), $questions));
    }

    #[\Override]
    public function get_feedback(): array {
        $feedback = array_map(static fn(question $question): string => $question->feedback, $this->get_questions());
        // The text for the whole part is shown once.
        $first = array_key_first($feedback);
        if ($first !== null && $feedback[$first] === '') {
            $feedback[$first] = $this->data['feedback'] ?? '';
        }
        return $feedback;
    }

    #[\Override]
    public function export_key(): array {
        return array_values(array_map(static fn(question $question): array => [
            'id' => $question->id, 'label' => $question->label,
            'answer' => $question->write($question->get_answer()), 'isformula' => false,
        ], $this->get_questions()));
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach ($this->get_questions() as $id => $question) {
            foreach ($question->get_outcomes() as $outcome) {
                $outcomes[$id][$outcome->value] = $outcome;
            }
        }
        return $outcomes;
    }
}
