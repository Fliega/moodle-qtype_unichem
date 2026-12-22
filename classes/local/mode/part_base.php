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
 * A part of a task, such as a table, an equation or a Lewis structure. A mode puts parts together.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class part_base {
    /** @var int Longest text of an author. */
    protected const MAX_TEXT = 500;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see part_base::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(
        /** @var array Entry in the definition. */
        protected readonly array $data,
        /** @var settings Grading settings. */
        protected readonly settings $settings,
    ) {
    }

    /**
     * Check an entry of the definition.
     *
     * @param mixed $data Entry.
     * @return string[] Problems in the language of the user; empty if there are none.
     */
    abstract public static function validate(mixed $data): array;

    /**
     * Name of the view, a key of {@see \qtype_unichem\output\part_view::VIEWS}.
     *
     * @return string
     */
    abstract public function get_type(): string;

    /**
     * Names of all fields.
     *
     * @return string[]
     */
    public function get_field_names(): array {
        return array_keys($this->get_correct_response());
    }

    /**
     * An answer that earns full marks. Its keys are the names of all fields.
     *
     * @return array<string, string>
     */
    abstract public function get_correct_response(): array;

    /**
     * Grade an answer.
     *
     * @param array $response Answer.
     * @return array<string, item_result> Results by the id of the item.
     */
    abstract public function grade(array $response): array;

    /**
     * What keeps an answer from being complete.
     *
     * @param array $response Answer.
     * @return string Message for students; empty if the answer is complete.
     */
    abstract public function get_validation_error(array $response): string;

    /**
     * Data for showing the part. It must never contain anything that helps to find the answer.
     *
     * @return array
     */
    abstract public function export_task(): array;

    /**
     * Feedback of the author by the id of the item.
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
    public function export_comparison(array $response): array {
        return [];
    }

    /**
     * The right answers.
     *
     * @return array[] With id, label, answer, isformula, whether the answer is a formula, and for structures the drawing.
     */
    abstract public function export_key(): array;

    /**
     * All results that an item can have, for the response analysis.
     *
     * @return array<string, array<string, possible_result>> Results by the id of the item and their code.
     */
    abstract public function get_outcomes(): array;

    /**
     * Answer to one field.
     *
     * @param array $response Answer.
     * @param string $field Name of the field.
     * @return string Empty if there is none.
     */
    protected static function read(array $response, string $field): string {
        return trim((string)($response[$field] ?? ''));
    }

    /**
     * Whether some fields have an answer.
     *
     * @param array $response Answer.
     * @param string[] $fields Names of the fields.
     * @return bool
     */
    protected static function has_answer(array $response, array $fields): bool {
        foreach ($fields as $field) {
            if (self::read($response, $field) !== '') {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether all fields have an answer.
     *
     * @param array $response Answer.
     * @param string[] $fields Names of the fields.
     * @return bool
     */
    protected static function is_filled(array $response, array $fields): bool {
        foreach ($fields as $field) {
            if (self::read($response, $field) === '') {
                return false;
            }
        }
        return true;
    }

    /**
     * Answer to a field with choices.
     *
     * @param array $response Answer.
     * @param string $field Name of the field.
     * @param string[] $values Values to choose from.
     * @return string Empty if there is none, or one that cannot be chosen.
     */
    protected static function read_choice(array $response, string $field, array $values): string {
        $value = self::read($response, $field);
        return in_array($value, $values, true) ? $value : '';
    }

    /**
     * Weights in the order in which the items are shown.
     *
     * @param array $ask Weights by name of the item.
     * @param array $items All items by name, in order.
     * @return array<string, float>
     */
    protected static function sort_weights(array $ask, array $items): array {
        return array_map('floatval', array_merge(array_intersect_key($items, $ask), $ask));
    }

    /**
     * Whether a value says with weights what students are asked for.
     *
     * @param mixed $ask Value.
     * @param string[] $names Names of the items.
     * @return bool
     */
    public static function is_ask(mixed $ask, array $names): bool {
        return is_array($ask) && $ask && !array_diff(array_keys($ask), $names)
            && array_filter($ask, static fn(mixed $weight): bool => self::is_weight($weight)) === $ask;
    }

    /**
     * Whether a value is a weight.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_weight(mixed $value): bool {
        return (is_int($value) || is_float($value)) && $value >= 0 && $value <= 1000000;
    }

    /**
     * Whether a value is a number in a range.
     *
     * @param mixed $value Value.
     * @param float $min Smallest number.
     * @param float $max Largest number.
     * @return bool
     */
    public static function is_number(mixed $value, float $min, float $max): bool {
        return (is_int($value) || is_float($value)) && $value >= $min && $value <= $max;
    }

    /**
     * Whether a value is a list of numbers.
     *
     * @param mixed $values Value.
     * @param int $shortest Smallest length.
     * @param int $longest Largest length.
     * @param float $min Smallest number.
     * @param float $max Largest number.
     * @return bool
     */
    public static function is_number_list(mixed $values, int $shortest, int $longest, float $min, float $max): bool {
        return is_array($values) && array_is_list($values) && count($values) >= $shortest && count($values) <= $longest
            && !array_filter($values, static fn(mixed $value): bool => !self::is_number($value, $min, $max));
    }

    /**
     * Whether a value is a short text.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_text(mixed $value): bool {
        return is_string($value) && \core_text::strlen($value) <= self::MAX_TEXT;
    }
}
