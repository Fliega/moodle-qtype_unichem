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
 * Restore of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores the settings of chemistry questions.
 *
 * Answers refer to cells by id from the definition, so they need no recoding.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_unichem_plugin extends restore_qtype_plugin {
    /**
     * Paths of the settings in the backup.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [new restore_path_element('unichem', $this->get_pathfor('/unichem'))];
    }

    /**
     * Restore the settings of a question.
     *
     * @param array $data Data from the backup.
     */
    public function process_unichem($data): void {
        global $DB;
        $data = (object)$data;
        if (!$this->get_mappingid('question_created', $this->get_old_parentid('question'))) {
            return;
        }
        $oldid = $data->id;
        $data->questionid = $this->get_new_parentid('question');
        $this->set_mapping('qtype_unichem_options', $oldid, $DB->insert_record('qtype_unichem_options', $data));
    }

    #[\Override]
    public static function convert_backup_to_questiondata(array $backupdata): \stdClass {
        $questiondata = parent::convert_backup_to_questiondata($backupdata);
        $options = $backupdata['plugin_qtype_unichem_question']['unichem'][0] ?? [];
        $questiondata->options = (object)array_merge((array)($questiondata->options ?? []), $options);
        return $questiondata;
    }

    #[\Override]
    protected function define_excluded_identity_hash_fields(): array {
        return ['/options/id', '/options/questionid'];
    }
}
