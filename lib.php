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
 * Serves the files of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\local\author;
use qtype_unichem\local\recording\attempt_info;
use qtype_unichem\local\variant\template;
use qtype_unichem\output\replay;

/**
 * Serve files of the question type. The question engine decides about access.
 *
 * @param stdClass $course Course record.
 * @param stdClass|null $cm Course module record.
 * @param context $context Context of the file.
 * @param string $filearea File area.
 * @param array $args Remaining path arguments.
 * @param bool $forcedownload Whether to force a download.
 * @param array $options Additional options affecting the file serving.
 * @return void The file is sent and the script ends, or a not found error is shown.
 */
function qtype_unichem_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []): void {
    global $CFG;
    require_once($CFG->libdir . '/questionlib.php');
    question_pluginfile($course, $context, 'qtype_unichem', $filearea, $args, $forcedownload, $options);
}

/**
 * Show authors some random variants with their right answers, before the question is saved.
 *
 * @param array $args Context, and from the form definition, procedural and first, the number of the first variant.
 * @return string HTML.
 */
function qtype_unichem_output_fragment_variants(array $args): string {
    global $PAGE;
    author::require_access($args['context']);
    $definition = (string)($args['definition'] ?? '');
    $rules = (string)($args['procedural'] ?? '');
    /** @var qtype_unichem_renderer $renderer */
    $renderer = $PAGE->get_renderer('qtype_unichem');
    if (trim($rules) === '') {
        return $renderer->variant_errors([get_string('errorvariantnoparameters', 'qtype_unichem')]);
    }
    $errors = template::find_errors($definition, $rules);
    if ($errors) {
        return $renderer->variant_errors(array_merge(...array_values($errors)));
    }
    return $renderer->variants(template::read($definition, $rules), clean_param($args['first'] ?? 1, PARAM_INT), 5);
}

/**
 * Show authors the task as students see it, with the right answers, before the question is saved.
 *
 * @param array $args Context, and from the form definition and procedural.
 * @return string HTML.
 */
function qtype_unichem_output_fragment_preview(array $args): string {
    global $PAGE;
    author::require_access($args['context']);
    $definition = (string)($args['definition'] ?? '');
    $rules = (string)($args['procedural'] ?? '');
    /** @var qtype_unichem_renderer $renderer */
    $renderer = $PAGE->get_renderer('qtype_unichem');
    $errors = template::find_errors($definition, $rules);
    return $errors ? $renderer->variant_errors(array_merge(...array_values($errors)))
        : $renderer->preview(template::read($definition, $rules));
}

/**
 * Show the answer after a recorded step.
 *
 * @param array $args Context, and from the page attempt, the id of the question attempt, and step, the number of the step.
 * @return string HTML.
 */
function qtype_unichem_output_fragment_replay(array $args): string {
    global $CFG, $PAGE;
    require_once($CFG->dirroot . '/question/engine/lib.php');
    $attempt = attempt_info::find(clean_param($args['attempt'] ?? 0, PARAM_INT));
    if ($attempt?->contextid !== (int)$args['context']->id || !$attempt->can_replay()) {
        throw new required_capability_exception($args['context'], 'qtype/unichem:replay', 'nopermissions', '');
    }
    /** @var qtype_unichem_renderer $renderer */
    $renderer = $PAGE->get_renderer('qtype_unichem');
    return (new replay($attempt))->render_state($renderer, clean_param($args['step'] ?? 1, PARAM_INT));
}
