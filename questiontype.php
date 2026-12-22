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
 * Question type class of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\local\mode\definition;
use qtype_unichem\local\mode\settings;
use qtype_unichem\local\mode\stoichiometry_mode;
use qtype_unichem\local\quantity\outcome;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

/**
 * Loads, saves, imports and exports chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unichem extends question_type {
    /** @var array<string, string|int|float|null> Columns of the settings table and the values used when one is missing. */
    public const OPTION_DEFAULTS = [
        'mode' => 'stoichiometry',
        'definition' => '',
        'procedural' => null,
        'canvaswidth' => 850,
        'canvasheight' => 550,
        'enforcestereo' => 1,
        'enforcesigfigs' => 0,
        'sigfigtolerance' => 0,
        'numerictolerance' => 2,
        'cascadegrading' => 1,
        'valencelinter' => 'penalize',
        'negativepenalty' => 0,
    ];

    /** @var string[] Settings remembered for the next new question. */
    private const REMEMBERED = ['numerictolerance', 'enforcesigfigs', 'sigfigtolerance', 'negativepenalty'];

    #[\Override]
    public function extra_question_fields() {
        return ['qtype_unichem_options', ...array_keys(self::OPTION_DEFAULTS)];
    }

    #[\Override]
    public function save_defaults_for_new_questions(stdClass $fromform): void {
        parent::save_defaults_for_new_questions($fromform);
        foreach (self::REMEMBERED as $field) {
            if (isset($fromform->$field)) {
                $this->set_default_value($field, (string)$fromform->$field);
            }
        }
    }

    #[\Override]
    public function save_question_options($question) {
        $definition = definition::from_json((string)($question->definition ?? ''));
        if ($definition->errors) {
            return (object)['error' => implode(' ', $definition->errors)];
        }
        $question->definition = $definition->to_json();
        $question->mode = $definition->get_mode();
        parent::save_question_options($question);
        $this->save_hints($question);
        return true;
    }

    #[\Override]
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $question->task = definition::from_json($question->definition)->make_mode(self::make_settings($questiondata->options));
    }

    /**
     * Grading settings of a question.
     *
     * @param stdClass $options Question options.
     * @return settings
     */
    private static function make_settings(stdClass $options): settings {
        return new settings(
            (float)$options->numerictolerance,
            (bool)$options->enforcesigfigs,
            (int)$options->sigfigtolerance,
            (float)$options->negativepenalty
        );
    }

    #[\Override]
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    #[\Override]
    public function get_possible_responses($questiondata) {
        $options = $questiondata->options;
        $mode = definition::from_json($options->definition)->make_mode(self::make_settings($options));
        $parts = [];
        if ($mode instanceof stoichiometry_mode) {
            $fields = $mode->get_fields();
            foreach ($fields as $cell) {
                $responses = [];
                foreach (outcome::cases() as $outcome) {
                    if ($outcome !== outcome::BLANK) {
                        $fraction = $outcome->fraction() / count($fields);
                        $responses[$outcome->value] = new question_possible_response($outcome->description(), $fraction);
                    }
                }
                $responses[null] = question_possible_response::no_response();
                $parts[$cell->get_id()] = $responses;
            }
        }
        return $parts;
    }

    #[\Override]
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (($data['@']['type'] ?? '') !== 'unichem') {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = 'unichem';
        foreach (self::OPTION_DEFAULTS as $field => $default) {
            $question->$field = $format->getpath($data, ['#', $field, 0, '#'], $default);
        }
        $format->import_hints($question, $data, false, false, $format->get_format($question->questiontextformat));
        return $question;
    }

    #[\Override]
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $output = '';
        foreach (array_keys(self::OPTION_DEFAULTS) as $field) {
            $value = $question->options->$field;
            if ($value !== null) {
                $output .= "    <{$field}>" . $format->xml_escape((string)$value) . "</{$field}>\n";
            }
        }
        return $output;
    }
}
