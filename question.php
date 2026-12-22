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
 * Definition class of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\local\mode\mode_base;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/questionbase.php');

/**
 * A chemistry question in use. The mode does the work: fields, grading and what the browser may know.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unichem_question extends question_graded_automatically {
    /** @var mode_base Task with its key. */
    public mode_base $task;

    /** @var string Name of the mode. */
    public $mode;

    /** @var string Definition as JSON. */
    public $definition;

    /** @var string|null Rules for random variants as JSON. */
    public $procedural;

    /** @var int Width of the drawing area. */
    public $canvaswidth;

    /** @var int Height of the drawing area. */
    public $canvasheight;

    /** @var bool Whether stereochemistry must match. */
    public $enforcestereo;

    /** @var bool Whether significant figures count. */
    public $enforcesigfigs;

    /** @var int Accepted difference in significant figures. */
    public $sigfigtolerance;

    /** @var float Relative tolerance in percent. */
    public $numerictolerance;

    /** @var bool Whether errors are carried forward between steps. */
    public $cascadegrading;

    /** @var string What happens with impossible valences. */
    public $valencelinter;

    /** @var float Share of the weight of an item taken off for a wrong answer. */
    public $negativepenalty;

    #[\Override]
    public function get_expected_data() {
        return $this->task->get_expected_data();
    }

    #[\Override]
    public function get_correct_response() {
        return $this->task->get_correct_response();
    }

    #[\Override]
    public function is_complete_response(array $response) {
        return $this->task->get_validation_error($response) === '';
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return $this->task->summarise($response) !== null;
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        foreach (array_keys($this->get_expected_data()) as $name) {
            if (!question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, $name)) {
                return false;
            }
        }
        return true;
    }

    #[\Override]
    public function get_validation_error(array $response) {
        return $this->task->get_validation_error($response);
    }

    #[\Override]
    public function summarise_response(array $response) {
        return $this->task->summarise($response);
    }

    #[\Override]
    public function classify_response(array $response) {
        $items = $this->task->grade($response)->items;
        $classified = [];
        foreach ($items as $id => $item) {
            $classified[$id] = $item->answered
                ? new question_classified_response($item->code, (string)$response['c_' . $id], $item->fraction / count($items))
                : question_classified_response::no_response();
        }
        return $classified;
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = $this->task->grade($response)->fraction();
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    #[\Override]
    public function validate_can_regrade_with_other_version(question_definition $otherversion): ?string {
        $error = parent::validate_can_regrade_with_other_version($otherversion);
        if ($error === null && $this->get_expected_data() != $otherversion->get_expected_data()) {
            return get_string('regradefieldsdiffer', 'qtype_unichem');
        }
        return $error;
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component === 'question' && $filearea === 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }
}
