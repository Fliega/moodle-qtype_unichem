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

namespace qtype_unichem\local;

use core\hook\output\before_footer_html_generation;
use mod_quiz\event\attempt_submitted;
use question_attempt;

/**
 * What the browser has to know to throw away its copies of answers.
 *
 * The browser keeps a copy of each answer in case it cannot be sent. The page tells it which answers have arrived, and when.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class browser_copies {
    /** @var int Most answers to tell the browser about, and most open attempts to remember. */
    private const MAX = 20;

    /**
     * The answers that have arrived, with automatically saved ones.
     *
     * The clocks of the server and of the browser can differ, so there are ages and no times.
     *
     * @param question_attempt $qa Attempt.
     * @param string $field Name of the field.
     * @return array[] Lists of the hash and the age in seconds, the latest answer first.
     */
    public static function export_received(question_attempt $qa, string $field): array {
        $received = [];
        foreach ($qa->get_reverse_step_iterator() as $step) {
            if ($step->has_qt_var($field)) {
                $received[] = [self::hash((string)$step->get_qt_var($field)), max(0, time() - (int)$step->get_timecreated())];
            }
            if (count($received) === self::MAX) {
                break;
            }
        }
        return $received;
    }

    /**
     * Short hash of a text, the same as in the module qtype_unichem/received.
     *
     * @param string $text Text.
     * @return string
     */
    public static function hash(string $text): string {
        $hash = 0x811c9dc5;
        foreach (unpack('v*', mb_convert_encoding($text, 'UTF-16LE', 'UTF-8')) as $unit) {
            $hash = (($hash ^ $unit) * 0x01000193) & 0xffffffff;
        }
        return dechex($hash);
    }

    /**
     * Remember that the browser may keep copies of an attempt.
     *
     * @param question_attempt $qa Attempt that can be answered.
     */
    public static function remember(question_attempt $qa): void {
        global $SESSION;
        $open = $SESSION->qtype_unichem_copies ?? [];
        $open[(int)$qa->get_usage_id()] = false;
        $SESSION->qtype_unichem_copies = array_slice($open, -self::MAX, null, true);
    }

    /**
     * A quiz was submitted. Its answers are all there, also if the review does not show them.
     *
     * @param attempt_submitted $event Event.
     */
    public static function attempt_submitted(attempt_submitted $event): void {
        global $SESSION;
        if (empty($SESSION->qtype_unichem_copies)) {
            return;
        }
        $usageid = (int)$event->get_record_snapshot('quiz_attempts', $event->objectid)->uniqueid;
        if (isset($SESSION->qtype_unichem_copies[$usageid])) {
            $SESSION->qtype_unichem_copies[$usageid] = true;
        }
    }

    /**
     * At the end of the next page, whichever it is, tell the browser about submitted attempts.
     *
     * @param before_footer_html_generation $hook Hook.
     */
    public static function before_footer(before_footer_html_generation $hook): void {
        global $PAGE, $SESSION;
        $submitted = array_filter($SESSION->qtype_unichem_copies ?? []);
        if (!$submitted) {
            return;
        }
        $SESSION->qtype_unichem_copies = array_diff_key($SESSION->qtype_unichem_copies, $submitted);
        $PAGE->requires->js_call_amd('qtype_unichem/draft', 'forget', [array_keys($submitted)]);
    }
}
