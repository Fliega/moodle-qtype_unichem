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

declare(strict_types=1);

namespace qtype_unichem;

use core\hook\output\after_standard_main_region_html_generation;
use qtype_unichem\local\report\mistakes;

/**
 * Additions to pages of Moodle.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Link the report of typical mistakes below the reports of a quiz. Quizzes have no other place for question types.
     *
     * @param after_standard_main_region_html_generation $hook Hook.
     */
    public static function link_mistakes(after_standard_main_region_html_generation $hook): void {
        global $PAGE;
        $cm = $PAGE->pagetype === 'mod-quiz-report' ? $PAGE->cm : null;
        if (!$cm || !has_capability('mod/quiz:viewreports', $cm->context) || !mistakes::has_questions((int)$cm->instance)) {
            return;
        }
        $url = new \core\url('/question/type/unichem/mistakes.php', ['id' => $cm->id]);
        $link = \core\output\html_writer::link($url, get_string('mistakesreport', 'qtype_unichem'));
        $hook->add_html(\core\output\html_writer::tag('p', $link));
    }
}
