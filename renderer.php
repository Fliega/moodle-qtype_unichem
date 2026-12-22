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
        $result = $options->correctness ? $question->task->grade($response) : null;
        $task = $question->task->export_task();
        $parts = [];
        foreach ($task['parts'] as $part) {
            $class = part_view::VIEWS[$part['type']];
            $view = new $class($part, $qa, (bool)$options->readonly, $result);
            $parts[] = $this->render_from_template($view->get_template(), $view->export_for_template($this));
        }
        $data = ['reaction' => formula::to_html($task['reaction']), 'parts' => $parts];
        $output = html_writer::div($question->format_questiontext($qa), 'qtext')
            . $this->render_from_template('qtype_unichem/task', $data);
        if ($qa->get_state() === question_state::$invalid) {
            $output .= html_writer::div($question->get_validation_error($response), 'validationerror');
        }
        return $output;
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        /** @var qtype_unichem_question $question */
        $question = $qa->get_question();
        $feedback = $question->task->get_feedback();
        $items = [];
        foreach ($question->task->grade($qa->get_last_qt_data())->items as $item) {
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
        $items = [];
        foreach ($question->task->export_key() as $key) {
            $answer = $key['isformula'] ? formula::to_html($key['answer']) : s($key['answer']);
            $canvas = isset($key['drawing']) ? canvas::export(
                html_writer::random_id('uch-key'),
                get_string('structureshown', 'qtype_unichem', $key['answer']),
                $key['drawing'],
                (int)$question->canvaswidth,
                (int)$question->canvasheight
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
        return $this->render_from_template('qtype_unichem/key', ['items' => $items]);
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
