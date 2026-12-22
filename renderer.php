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

use qtype_unichem\output\formula;
use qtype_unichem\output\quantity_task;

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
        $task = new quantity_task($question->task->export_task(), $qa, (bool)$options->readonly, $result);
        $output = html_writer::div($question->format_questiontext($qa), 'qtext')
            . $this->render_from_template('qtype_unichem/quantity_task', $task->export_for_template($this));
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
                'feedback' => $item->fraction < 1 ? $feedback[$item->id] ?? '' : '',
            ];
        }
        return $this->render_from_template('qtype_unichem/results', ['items' => $items]);
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        /** @var qtype_unichem_question $question */
        $question = $qa->get_question();
        $items = [];
        foreach ($question->task->export_key() as $label => $answer) {
            $items[] = ['label' => formula::to_html((string)$label), 'answer' => $answer];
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
