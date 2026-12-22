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

namespace qtype_unichem\output;

use qtype_unichem\local\recording\attempt_info;
use qtype_unichem\local\recording\history;
use qtype_unichem\local\recording\moment;
use qtype_unichem\local\recording\narrator;

/**
 * Recorded steps of an attempt at a question, with the answer after one of them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class replay {
    /** @var int Seconds after which the arrival of a step counts as late. The browser sends steps about every half minute. */
    private const LATE = 90;

    /** @var history Steps. */
    private readonly history $history;

    /** @var \question_attempt Question attempt. */
    private readonly \question_attempt $qa;

    /**
     * Constructor.
     *
     * @param attempt_info $attempt Question attempt.
     */
    public function __construct(
        /** @var attempt_info Question attempt. */
        private readonly attempt_info $attempt,
    ) {
        $this->history = history::load($attempt->id);
        $this->qa = (new \question_engine_data_mapper())->load_question_attempt($attempt->id);
    }

    /**
     * The question of the attempt with its values.
     *
     * @return \qtype_unichem_question
     */
    public function get_question(): \qtype_unichem_question {
        return $this->qa->get_question();
    }

    /**
     * Number of a step that exists.
     *
     * @param int $number Number, from 1.
     * @return int The closest one, 0 if there are no steps.
     */
    private function limit(int $number): int {
        return min(max(1, $number), count($this->history->moments));
    }

    /**
     * The answer after a step.
     *
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @param int $number Number of the step, from 1.
     * @return string HTML.
     */
    public function render_state(\qtype_unichem_renderer $renderer, int $number): string {
        $moment = $this->history->moments[$this->limit($number) - 1] ?? null;
        return $renderer->task($this->get_question()->get_task(), $this->qa->get_field_prefix(), $moment?->response ?? [], true);
    }

    /**
     * Whether the last step leads to the answer that was submitted.
     *
     * @return bool
     */
    private function is_submitted_answer(): bool {
        return $this->get_question()->is_same_response($this->qa->get_last_qt_data(), $this->history->get_last_response());
    }

    /**
     * Data for the template qtype_unichem/replay.
     *
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @param int $number Number of the step to show, from 1.
     * @return array
     */
    public function export_for_template(\qtype_unichem_renderer $renderer, int $number): array {
        $narrator = new narrator($this->get_question()->get_task());
        $current = $this->limit($number);
        $steps = [];
        foreach ($this->history->moments as $index => $moment) {
            $steps[] = $this->export_moment($moment, $narrator, $index + 1, $index + 1 === $current);
        }
        return [
            'id' => \core\output\html_writer::random_id('uch-replay'),
            'contextid' => $this->attempt->contextid,
            'attemptid' => $this->attempt->id,
            'prefix' => $this->qa->get_field_prefix(),
            'questiontext' => $this->get_question()->format_questiontext($this->qa),
            'isfinished' => $this->attempt->timefinished !== null,
            'issame' => $this->is_submitted_answer(),
            'hassteps' => $steps !== [],
            'steps' => $steps,
            'current' => $current,
            'total' => count($steps),
            'text' => $steps[$current - 1]['text'] ?? '',
            'state' => $this->render_state($renderer, $current),
        ];
    }

    /**
     * Data of one step.
     *
     * @param moment $moment Step.
     * @param narrator $narrator Tells what happened.
     * @param int $number Number, from 1.
     * @param bool $iscurrent Whether its answer is shown.
     * @return array
     */
    private function export_moment(moment $moment, narrator $narrator, int $number, bool $iscurrent): array {
        $url = new \core\url('/question/type/unichem/replay.php', ['id' => $this->attempt->id, 'step' => $number]);
        return [
            'number' => $number,
            'time' => userdate(intdiv($moment->time, 1000), get_string('strftimedatetimeaccurate', 'langconfig')),
            'text' => $narrator->describe($moment),
            'late' => $moment->delay > self::LATE ? format_time($moment->delay) : '',
            'field' => $moment->field ?? '',
            'url' => $url->out(false),
            'iscurrent' => $iscurrent,
        ];
    }
}
