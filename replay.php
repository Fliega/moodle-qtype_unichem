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
 * Recorded steps of an attempt at a chemistry question.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\event\replay_viewed;
use qtype_unichem\local\recording\attempt_info;
use qtype_unichem\output\replay;

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

$id = required_param('id', PARAM_INT);
$step = optional_param('step', 1, PARAM_INT);

require_login();
$attempt = attempt_info::find($id);
if (!$attempt) {
    throw new moodle_exception('replaynoattempt', 'qtype_unichem');
}
$context = context::instance_by_id($attempt->contextid);
[$course, $cm] = get_course_and_cm_from_cmid($context->instanceid);
require_login($course, false, $cm);
if (!$attempt->can_replay()) {
    throw new required_capability_exception($context, 'qtype/unichem:replay', 'nopermissions', '');
}

$replay = new replay($attempt);
$user = core_user::get_user($attempt->userid, '*', MUST_EXIST);
$title = get_string('replaytitle', 'qtype_unichem', [
    'question' => format_string($replay->get_question()->name, true, ['context' => $context]),
    'user' => fullname($user, has_capability('moodle/site:viewfullnames', $context)),
]);
$PAGE->set_url('/question/type/unichem/replay.php', ['id' => $id, 'step' => $step]);
$PAGE->set_title($title);
$PAGE->set_heading($course->fullname);
$PAGE->set_pagelayout('incourse');
$PAGE->activityheader->disable();

replay_viewed::create(['context' => $context, 'objectid' => $id, 'relateduserid' => $attempt->userid])->trigger();

/** @var qtype_unichem_renderer $renderer */
$renderer = $PAGE->get_renderer('qtype_unichem');
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo $renderer->render_from_template('qtype_unichem/replay', $replay->export_for_template($renderer, $step));
echo $OUTPUT->footer();
