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
 * Backup of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the settings of chemistry questions to question backups.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_qtype_unichem_plugin extends backup_qtype_plugin {
    /** @var string[] Columns of the settings table in the backup. */
    public const FIELDS = [
        'mode', 'definition', 'procedural', 'canvaswidth', 'canvasheight', 'enforcestereo', 'enforcesigfigs',
        'sigfigtolerance', 'numerictolerance', 'cascadegrading', 'valencelinter', 'negativepenalty',
    ];

    /**
     * Structure of the settings in the backup.
     *
     * @return backup_plugin_element
     */
    protected function define_question_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../qtype', 'unichem');
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);
        $options = new backup_nested_element('unichem', ['id'], self::FIELDS);
        $wrapper->add_child($options);
        $options->set_source_table('qtype_unichem_options', ['questionid' => backup::VAR_PARENTID]);
        return $plugin;
    }
}
