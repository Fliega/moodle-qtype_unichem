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

use qtype_unichem\local\mode\answer_subjects;
use qtype_unichem\local\mode\mode_base;
use qtype_unichem\local\mode\settings;
use qtype_unichem\local\variant\placeholder;
use qtype_unichem\local\variant\template;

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
    /** @var string Name of the step data with the values drawn for the attempt. */
    private const PARAMS = '_params';

    /** @var template Definition with the rules for random variants. */
    public template $template;

    /** @var settings Grading settings. */
    public settings $settings;

    /** @var mode_base|null Task with its key, null until it is needed. */
    private ?mode_base $task = null;

    /** @var array|null Texts with their placeholders, null until values are put in. */
    private ?array $texts = null;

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

    /**
     * The task with its key. Before an attempt has started, it is the one of the first variant.
     *
     * @return mode_base
     */
    public function get_task(): mode_base {
        return $this->task ??= $this->template->make($this->template->draw(1))->make_mode($this->settings);
    }

    #[\Override]
    public function get_num_variants() {
        return $this->template->count_variants();
    }

    #[\Override]
    public function start_attempt(question_attempt_step $step, $variant) {
        if ($this->template->has_rules()) {
            $drawn = $this->template->draw((int)$variant);
            // Only the drawn values are kept, so that a corrected key counts when the attempt is graded again.
            $step->set_qt_var(self::PARAMS, json_encode($drawn, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $this->use_values($drawn);
        }
    }

    #[\Override]
    public function apply_attempt_state(question_attempt_step $step) {
        if ($this->template->has_rules()) {
            $this->use_values(self::read_params($step) ?? $this->template->draw(1));
        }
    }

    /**
     * Values drawn for an attempt.
     *
     * @param question_attempt_step $step First step of the attempt.
     * @return array|null Values by the name of the parameter, null if there are none.
     */
    private static function read_params(question_attempt_step $step): ?array {
        $drawn = json_decode((string)$step->get_qt_var(self::PARAMS), true);
        return is_array($drawn) ? $drawn : null;
    }

    /**
     * Put values into the task and the texts.
     *
     * @param array $drawn Values by the name of the parameter.
     */
    private function use_values(array $drawn): void {
        $this->task = $this->template->make($drawn)->make_mode($this->settings);
        $values = $this->template->get_values($drawn);
        $this->texts ??= [$this->questiontext, $this->generalfeedback, $this->hints];
        [$questiontext, $generalfeedback, $hints] = $this->texts;
        $this->questiontext = placeholder::fill_text((string)$questiontext, $values);
        $this->generalfeedback = placeholder::fill_text((string)$generalfeedback, $values);
        $this->hints = array_map(static function (question_hint $hint) use ($values): question_hint {
            $filled = clone $hint;
            $filled->hint = placeholder::fill_text((string)$hint->hint, $values);
            return $filled;
        }, $hints);
    }

    #[\Override]
    public function get_expected_data() {
        return $this->get_task()->get_expected_data();
    }

    #[\Override]
    public function get_correct_response() {
        return $this->get_task()->get_correct_response();
    }

    #[\Override]
    public function is_complete_response(array $response) {
        return $this->get_task()->get_validation_error($response) === '';
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return $this->get_task()->summarise($response) !== null;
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
        return $this->get_task()->get_validation_error($response);
    }

    #[\Override]
    public function summarise_response(array $response) {
        return $this->get_task()->summarise($response);
    }

    #[\Override]
    public function classify_response(array $response) {
        $items = $this->get_task()->grade($response)->items;
        $classified = [];
        foreach ($items as $id => $item) {
            $classified[$id] = $item->answered
                ? new question_classified_response($item->code, $item->answer, $item->fraction / count($items))
                : question_classified_response::no_response();
        }
        return $classified;
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = $this->get_task()->grade($response)->fraction();
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    #[\Override]
    public function validate_can_regrade_with_other_version(question_definition $otherversion): ?string {
        $error = parent::validate_can_regrade_with_other_version($otherversion);
        if ($error !== null) {
            return $error;
        }
        if (!$otherversion instanceof self || $this->get_expected_data() != $otherversion->get_expected_data()) {
            return get_string('regradefieldsdiffer', 'qtype_unichem');
        }
        // The engine asks the old version first and then the new one, so both directions have to work.
        $canreplace = $this->template->can_replace($otherversion->template)
            && $otherversion->template->can_replace($this->template);
        if (!$canreplace) {
            return get_string('regradevariantsdiffer', 'qtype_unichem');
        }
        $tasks = array_map(
            static fn(self $version): mode_base => $version->template->make($version->template->draw(1))
                ->make_mode($version->settings),
            [$this, $otherversion]
        );
        return answer_subjects::have_moved(...$tasks) ? get_string('regradefieldsmoved', 'qtype_unichem') : null;
    }

    #[\Override]
    public function update_attempt_state_data_for_new_version(question_attempt_step $oldstep, question_definition $oldquestion) {
        $data = parent::update_attempt_state_data_for_new_version($oldstep, $oldquestion);
        $drawn = self::read_params($oldstep);
        if ($drawn !== null) {
            $drawn = $this->template->refresh($drawn);
            $data[self::PARAMS] = json_encode($drawn, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }
        return $data;
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component === 'question' && $filearea === 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }
}
