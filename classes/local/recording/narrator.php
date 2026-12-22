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

namespace qtype_unichem\local\recording;

use qtype_unichem\local\mode\mode_base;

/**
 * Tells in words what happened in the steps of an attempt.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class narrator {
    /** @var int Longest answer that is shown. */
    private const MAX_ANSWER = 120;

    /** @var array<string, string> Names of fields for people. */
    private array $labels = [];

    /** @var array<string, string>|null Right answers, needed to find the names. */
    private ?array $key = null;

    /**
     * Constructor.
     *
     * @param mode_base $task Task of the attempt.
     */
    public function __construct(
        /** @var mode_base Task of the attempt. */
        private readonly mode_base $task,
    ) {
    }

    /**
     * Describe a step.
     *
     * @param moment $moment Step.
     * @return string
     */
    public function describe(moment $moment): string {
        if (!$moment->isreadable) {
            return get_string('stepunreadable', 'qtype_unichem');
        }
        $text = match ($moment->action) {
            action::OPEN => $moment->before && self::is_different($moment->before, $moment->response)
                ? get_string('stepopenother', 'qtype_unichem') : get_string('stepopen', 'qtype_unichem'),
            action::LEAVE => get_string('stepleave', 'qtype_unichem'),
            action::CHANGE => $this->describe_change($moment),
        };
        return $moment->missing > 0 ? get_string('stepmissing', 'qtype_unichem', $moment->missing) . ' ' . $text : $text;
    }

    /**
     * Whether two answers differ. Empty fields do not count.
     *
     * @param string[] $one Answer.
     * @param string[] $other Answer.
     * @return bool
     */
    private static function is_different(array $one, array $other): bool {
        return array_filter($one, 'strlen') != array_filter($other, 'strlen');
    }

    /**
     * Describe the change of a field.
     *
     * @param moment $moment Step.
     * @return string
     */
    private function describe_change(moment $moment): string {
        [$before, $after] = [$moment->before[$moment->field] ?? '', $moment->response[$moment->field] ?? ''];
        $isdrawing = str_starts_with($before, '{') || str_starts_with($after, '{');
        $change = ($isdrawing ? drawing_change::describe($before, $after) : null)
            ?? ($after === '' ? get_string('stepemptied', 'qtype_unichem') : self::shorten($after));
        return get_string('stepfield', 'qtype_unichem', ['field' => $this->get_label($moment->field), 'change' => $change]);
    }

    /**
     * The start of a long answer.
     *
     * @param string $answer Answer.
     * @return string
     */
    private static function shorten(string $answer): string {
        return \core_text::strlen($answer) > self::MAX_ANSWER
            ? \core_text::substr($answer, 0, self::MAX_ANSWER) . "\u{2026}" : $answer;
    }

    /**
     * Name of a field for people: that of the item that is answered with it.
     *
     * @param string $field Name of the field.
     * @return string
     */
    private function get_label(string $field): string {
        return $this->labels[$field] ??= $this->find_label($field);
    }

    /**
     * Find the name of a field.
     *
     * @param string $field Name of the field.
     * @return string The name of the field itself if no item is answered with it alone.
     */
    private function find_label(string $field): string {
        $this->key ??= $this->task->get_correct_response();
        foreach ($this->task->grade(array_intersect_key($this->key, [$field => '']))->items as $item) {
            if ($item->answered) {
                return $item->label;
            }
        }
        return $field;
    }
}
