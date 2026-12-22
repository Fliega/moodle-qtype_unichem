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
 * Site defaults for new chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtext(
        'qtype_unichem/numerictolerance',
        new lang_string('numerictolerance', 'qtype_unichem'),
        new lang_string('settingnumerictolerance_desc', 'qtype_unichem'),
        '2',
        PARAM_FLOAT
    ));
    $settings->add(new admin_setting_configcheckbox(
        'qtype_unichem/enforcesigfigs',
        new lang_string('enforcesigfigs', 'qtype_unichem'),
        new lang_string('settingenforcesigfigs_desc', 'qtype_unichem'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'qtype_unichem/recording',
        new lang_string('settingrecording', 'qtype_unichem'),
        new lang_string('settingrecording_desc', 'qtype_unichem'),
        0
    ));
    $settings->add(new admin_setting_configduration(
        'qtype_unichem/recordingretention',
        new lang_string('settingrecordingretention', 'qtype_unichem'),
        new lang_string('settingrecordingretention_desc', 'qtype_unichem'),
        180 * DAYSECS,
        DAYSECS
    ));
}
