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

use qtype_unichem\local\mode\mode_base;
use qtype_unichem\local\mode\result;
use qtype_unichem\local\mode\settings;
use qtype_unichem\local\recording\recorder;
use qtype_unichem\local\variant\placeholder;
use qtype_unichem\local\variant\template;
use qtype_unichem\output\canvas;
use qtype_unichem\output\complex_picture;
use qtype_unichem\output\formula;
use qtype_unichem\output\part_view;
use qtype_unichem\output\plot;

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
        $output = html_writer::div($question->format_questiontext($qa), 'qtext')
            . $this->task($question->get_task(), $qa->get_field_prefix(), $shown, (bool)$options->readonly, $result, $attemptid);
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
     * A task with an answer.
     *
     * @param mode_base $task Task.
     * @param string $prefix Start of the names of the fields on the page.
     * @param string[] $response Answer.
     * @param bool $readonly Whether the fields are locked.
     * @param result|null $result Result, if it may be shown.
     * @param int|null $attemptid Id of the question attempt if the steps are recorded.
     * @return string HTML.
     */
    public function task(
        mode_base $task,
        string $prefix,
        array $response,
        bool $readonly,
        ?result $result = null,
        ?int $attemptid = null,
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
        return $this->render_from_template('qtype_unichem/key', self::export_key($question->get_task(), $question->settings));
    }

    /**
     * Data for showing the right answers.
     *
     * @param mode_base $task Task.
     * @param settings $settings Grading settings.
     * @return array Data for the template qtype_unichem/key.
     */
    private static function export_key(mode_base $task, settings $settings): array {
        $items = [];
        foreach ($task->export_key() as $key) {
            $answer = $key['isformula'] ? formula::to_html($key['answer']) : s($key['answer']);
            $canvas = isset($key['drawing']) ? canvas::export(
                html_writer::random_id('uch-key'),
                get_string('structureshown', 'qtype_unichem', $key['answer']),
                $key['drawing'],
                $settings->canvaswidth,
                $settings->canvasheight
            ) : null;
            $plot = match (true) {
                !isset($key['plot']) => null,
                isset($key['plot']['label']) => plot::export_labelled(html_writer::random_id('uch-key'), $key['plot']),
                default => plot::export_titration(html_writer::random_id('uch-key'), $key['plot'], $key['plot']['unit']),
            };
            $items[] = [
                'label' => formula::to_html($key['label']), 'answer' => $answer, 'canvas' => $canvas, 'plot' => $plot,
                'picture' => isset($key['complex']) ? complex_picture::export_complex(...$key['complex']) : null,
            ];
        }
        return ['items' => $items];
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
                'key' => self::export_key($task, $settings),
            ];
        }
        return $this->render_from_template('qtype_unichem/variants', [
            'first' => $first, 'last' => $last, 'total' => $total, 'next' => $last < $total ? $last + 1 : 1,
            'variants' => $variants, 'errors' => [],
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
