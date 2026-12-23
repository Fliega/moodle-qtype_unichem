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
 * Typical mistakes in the chemistry questions of a quiz.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\event\mistakes_viewed;
use qtype_unichem\local\report\mistakes;
use qtype_unichem\output\mistakes_report;

require_once(__DIR__ . '/../../../config.php');

$id = required_param('id', PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
$isfresh = optional_param('refresh', false, PARAM_BOOL) && confirm_sesskey();

[$course, $cm] = get_course_and_cm_from_cmid($id, 'quiz');
$url = new core\url('/question/type/unichem/mistakes.php', ['id' => $id]);
$PAGE->set_url($url);
require_login($course, false, $cm);
require_capability('mod/quiz:viewreports', $cm->context);

$group = (int)groups_get_activity_group($cm, true);
$isblocked = !$group && groups_get_activity_groupmode($cm) == SEPARATEGROUPS
    && !has_capability('moodle/site:accessallgroups', $cm->context);
$report = $isblocked ? null : new mistakes_report(mistakes::get((int)$cm->instance, $group, $isfresh));
// A download shows the report too.
mistakes_viewed::create(['context' => $cm->context])->trigger();
if ($report && $download !== '') {
    $name = clean_filename($cm->get_formatted_name() . ' ' . get_string('mistakesreport', 'qtype_unichem'));
    core\dataformat::download_data($name, $download, mistakes_report::get_columns(), $report->get_file_rows());
    die();
}

$title = get_string('mistakesreport', 'qtype_unichem');
$PAGE->set_title($cm->get_formatted_name() . ': ' . $title);
$PAGE->set_heading($course->fullname);
$PAGE->set_pagelayout('report');
$PAGE->activityheader->disable();
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
groups_print_activity_menu($cm, $url);
if ($report) {
    $data = $report->export_for_template();
    echo $OUTPUT->render_from_template('qtype_unichem/mistakes', $data);
    echo $OUTPUT->single_button(
        new core\url($url, ['refresh' => 1, 'sesskey' => sesskey()]),
        get_string('mistakesrefresh', 'qtype_unichem'),
        'post'
    );
    if ($data['hasrows']) {
        $label = get_string('mistakesdownload', 'qtype_unichem');
        echo $OUTPUT->download_dataformat_selector($label, $url, 'download', ['id' => $id]);
    }
} else {
    echo $OUTPUT->notification(get_string('notingroup'), 'info');
}
echo $OUTPUT->footer();
