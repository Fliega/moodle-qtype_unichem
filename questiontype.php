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
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\local\mode\settings;
use qtype_unichem\local\variant\template;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

/**
 * Loads, saves, imports and exports chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link http://fliega.com}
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

    /** @var array<string, int[]> Smallest and largest value of settings. The form offers no others. */
    private const LIMITS = [
        'numerictolerance' => [0, 100],
        'negativepenalty' => [0, 1],
        'sigfigtolerance' => [0, 3],
        'canvaswidth' => [200, 2000],
        'canvasheight' => [150, 1500],
    ];

    /** @var string[] Settings with whole numbers. */
    private const WHOLE = ['sigfigtolerance', 'canvaswidth', 'canvasheight'];

    /** @var string[] Settings that are switched on or off. */
    private const SWITCHES = ['enforcestereo', 'enforcesigfigs', 'cascadegrading'];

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
        $definition = (string)($question->definition ?? '');
        $rules = (string)($question->procedural ?? '');
        $errors = template::find_errors($definition, $rules);
        $texts = array_merge(self::find_setting_errors($question), ...array_values($errors));
        if ($texts) {
            return (object)['error' => implode(' ', $texts)];
        }
        $template = template::read($definition, $rules);
        $question->definition = $template->get_definition_json();
        $question->procedural = $template->get_rules_json();
        $question->mode = $template->get_mode();
        if (!in_array($question->valencelinter ?? null, settings::VALENCE_RULES, true)) {
            $question->valencelinter = settings::VALENCE_REVIEW;
        }
        foreach (self::fit_columns((array)$question + self::OPTION_DEFAULTS) as $field => $value) {
            $question->$field = $value;
        }
        parent::save_question_options($question);
        $this->save_hints($question);
        return true;
    }

    /**
     * Replace numbers and choices the form does not offer with the values of a new question, for data from a backup.
     *
     * @param array $data Settings by name.
     * @return array The settings, and the names of those that were replaced.
     */
    public static function clean_settings(array $data): array {
        $replaced = [];
        foreach (self::LIMITS as $field => [$min, $max]) {
            $value = $data[$field] ?? null;
            if (!is_numeric($value) || $value < $min || $value > $max) {
                $replaced[] = $field;
            }
        }
        if (!in_array($data['valencelinter'] ?? null, settings::VALENCE_RULES, true)) {
            $replaced[] = 'valencelinter';
        }
        $data = array_merge($data, array_intersect_key(self::OPTION_DEFAULTS, array_flip($replaced)));
        return [array_merge($data, self::fit_columns($data)), $replaced];
    }

    /**
     * Whole numbers and switches as their columns hold them.
     *
     * Files for import and backups can be edited by anybody. A width of 300.5 or a switch with "yes" would end with an error of
     * the database.
     *
     * @param array $data Settings by name. The numbers are inside of the limits.
     * @return int[] Settings by name.
     */
    private static function fit_columns(array $data): array {
        $fitting = [];
        foreach (self::WHOLE as $field) {
            $fitting[$field] = (int)round((float)$data[$field]);
        }
        foreach (self::SWITCHES as $field) {
            $value = $data[$field] ?? self::OPTION_DEFAULTS[$field];
            $fitting[$field] = (int)(is_numeric($value) ? $value != 0 : filter_var($value, FILTER_VALIDATE_BOOLEAN));
        }
        return $fitting;
    }

    /**
     * Problems of the settings. Imports get here without the checks of the form.
     *
     * @param stdClass $question Question with its settings.
     * @return string[]
     */
    private static function find_setting_errors(stdClass $question): array {
        $errors = [];
        foreach (self::LIMITS as $field => [$min, $max]) {
            $value = $question->$field ?? self::OPTION_DEFAULTS[$field];
            if (!is_numeric($value) || $value < $min || $value > $max) {
                $errors[] = get_string('errorsetting', 'qtype_unichem', [
                    'name' => get_string($field, 'qtype_unichem'), 'min' => $min, 'max' => $max,
                ]);
            }
        }
        return $errors;
    }

    #[\Override]
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $question->template = template::read($question->definition, $question->procedural);
        $question->settings = self::make_settings($questiondata->options);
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
            (float)$options->negativepenalty,
            (bool)$options->cascadegrading,
            (bool)$options->enforcestereo,
            (string)$options->valencelinter,
            (int)$options->canvaswidth,
            (int)$options->canvasheight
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
        $template = template::read($options->definition, $options->procedural);
        $outcomes = [];
        for ($number = 1; $number <= $template->count_variants(); $number++) {
            // Variants have the same parts, but some results are only possible in some of them.
            $mode = $template->make($template->draw($number))->make_mode(self::make_settings($options));
            foreach ($mode->get_outcomes() as $id => $possible) {
                $outcomes[$id] = ($outcomes[$id] ?? []) + $possible;
            }
        }
        $parts = [];
        foreach ($outcomes as $id => $possible) {
            foreach ($possible as $code => $outcome) {
                $fraction = $outcome->fraction() / count($outcomes);
                $parts[$id][$code] = new question_possible_response($outcome->description(), $fraction);
            }
            $parts[$id][null] = question_possible_response::no_response();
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
