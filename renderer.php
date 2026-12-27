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

/**
 * Renderer of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\local\browser_copies;
use qtype_unichem\local\mode\mode_base;
use qtype_unichem\local\mode\result;
use qtype_unichem\local\mode\settings;
use qtype_unichem\local\recording\recorder;
use qtype_unichem\local\variant\placeholder;
use qtype_unichem\local\variant\template;
use qtype_unichem\output\formula;
use qtype_unichem\output\key_view;
use qtype_unichem\output\part_view;

/**
 * Shows the task, the result of each part and the key, as far as the review options allow.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unichem_renderer extends qtype_renderer {
    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_unichem_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $result = $options->correctness ? $question->get_task()->grade($response) : null;
        $shown = [];
        foreach (array_keys($question->get_expected_data()) as $field) {
            $shown[$field] = (string)$qa->get_last_qt_var($field, '');
        }
        $attemptid = recorder::should_record($qa, $options) ? (int)$qa->get_database_id() : null;
        $received = $options->readonly ? [] : $this->export_received($qa);
        $output = html_writer::div($question->format_questiontext($qa), 'qtext') . $this->task(
            $question->get_task(),
            $qa->get_field_prefix(),
            $shown,
            (bool)$options->readonly,
            $result,
            $attemptid,
            $received
        );
        if (recorder::should_offer_replay($qa, $options)) {
            $url = new \core\url('/question/type/unichem/replay.php', ['id' => $qa->get_database_id()]);
            $output .= html_writer::tag('p', html_writer::link($url, get_string('replaylink', 'qtype_unichem')));
        }
        if ($qa->get_state() === question_state::$invalid) {
            $output .= html_writer::div($question->get_validation_error($response), 'validationerror');
        }
        return $output;
    }

    /**
     * What the browser needs to know to decide whether its copies of the drawings are of use.
     *
     * @param question_attempt $qa Attempt that can be answered.
     * @return array[] Results of {@see browser_copies::export_received()} by the name of the field on the page.
     */
    private function export_received(question_attempt $qa): array {
        $received = [];
        foreach ($qa->get_question()->get_task()->export_task()['parts'] as $part) {
            $drawings = ['drawing' => [$part], 'steps' => $part['steps'] ?? []][$part['type']] ?? [];
            foreach (array_column($drawings, 'field') as $field) {
                $received[$qa->get_qt_field_name($field)] = browser_copies::export_received($qa, $field);
            }
        }
        if ($received) {
            browser_copies::remember($qa);
        }
        return $received;
    }

    /**
     * A task with an answer.
     *
     * @param mode_base $task Task.
     * @param string $prefix Start of the names of the fields on the page.
     * @param string[] $response Answer.
     * @param bool $readonly Whether the fields are locked.
     * @param result|null $result Result, if it may be shown.
     * @param int|null $attemptid Id of the question attempt if the steps are recorded.
     * @param array[] $received Drawings that have arrived by the name of the field on the page.
     * @return string HTML.
     */
    public function task(
        mode_base $task,
        string $prefix,
        array $response,
        bool $readonly,
        ?result $result = null,
        ?int $attemptid = null,
        array $received = [],
    ): string {
        $data = $task->export_task();
        $parts = [];
        foreach ($data['parts'] as $part) {
            $class = part_view::VIEWS[$part['type']];
            $view = new $class($part, $prefix, $response, $readonly, $result);
            $parts[] = $this->render_from_template($view->get_template(), $view->export_for_template($this));
        }
        return $this->render_from_template('qtype_unichem/task', [
            'id' => html_writer::random_id('uch-task'), 'reaction' => formula::to_html($data['reaction']), 'parts' => $parts,
            'received' => $received ? json_encode($received, JSON_THROW_ON_ERROR) : null,
            'recording' => $attemptid === null ? null : ['attemptid' => $attemptid, 'prefix' => $prefix],
        ]);
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        /** @var qtype_unichem_question $question */
        $question = $qa->get_question();
        $feedback = $question->get_task()->get_feedback();
        $items = [];
        foreach ($question->get_task()->grade($qa->get_last_qt_data())->items as $item) {
            $items[] = [
                'label' => formula::to_html($item->label),
                'message' => $item->message,
                'icon' => $this->feedback_icon($item->fraction),
                'feedback' => $item->fraction < 1 ? $item->feedback ?: $feedback[$item->id] ?? '' : '',
            ];
        }
        return $this->render_from_template('qtype_unichem/results', ['items' => $items]);
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        /** @var qtype_unichem_question $question */
        $question = $qa->get_question();
        $view = new key_view($question->get_task(), $question->settings, $qa->get_last_qt_data());
        return $this->render_from_template('qtype_unichem/key', $view->export($this));
    }

    /**
     * Variants with their values and right answers, for authors.
     *
     * @param template $template Definition with rules that have no errors.
     * @param int $first Number of the first variant to show.
     * @param int $count Number of variants to show.
     * @return string HTML.
     */
    public function variants(template $template, int $first, int $count): string {
        $total = $template->count_variants();
        $first = $first > $total ? 1 : max(1, $first);
        $last = min($total, $first + $count - 1);
        $variants = [];
        foreach (range($first, $last) as $number) {
            $drawn = $template->draw($number);
            $values = [];
            foreach ($template->get_values($drawn) as $name => $value) {
                $values[] = ['name' => $name, 'value' => placeholder::format($value)];
            }
            $settings = new settings();
            $task = $template->make($drawn)->make_mode($settings);
            $variants[] = [
                'number' => $number, 'values' => $values, 'reaction' => formula::to_html($task->export_task()['reaction']),
                'key' => (new key_view($task, $settings))->export($this),
            ];
        }
        return $this->render_from_template('qtype_unichem/variants', [
            'first' => $first, 'last' => $last, 'total' => $total, 'next' => $last < $total ? $last + 1 : 1,
            'variants' => $variants, 'errors' => [],
        ]);
    }

    /**
     * The task of the first variant as students see it, and the right answers.
     *
     * @param template $template Definition without errors.
     * @return string HTML.
     */
    public function preview(template $template): string {
        $settings = new settings();
        $task = $template->make($template->draw(1))->make_mode($settings);
        return $this->render_from_template('qtype_unichem/preview', [
            'task' => $this->task($task, html_writer::random_id('uch-preview'), [], true),
            'key' => (new key_view($task, $settings))->export($this),
        ]);
    }

    /**
     * Problems that keep variants from being shown.
     *
     * @param string[] $errors Problems.
     * @return string HTML.
     */
    public function variant_errors(array $errors): string {
        return $this->render_from_template('qtype_unichem/variants', [
            'first' => 0, 'last' => 0, 'total' => 0, 'next' => 1, 'variants' => [], 'errors' => array_values($errors),
        ]);
    }

    /**
     * Icon for a right, partly right or wrong part.
     *
     * @param float $fraction Fraction earned.
     * @return string HTML.
     */
    public function feedback_icon(float $fraction): string {
        return $this->feedback_image($fraction);
    }
}
