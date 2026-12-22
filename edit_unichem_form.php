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
 * Editing form of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\local\mode\definition;

/**
 * Editing form of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unichem_edit_form extends question_edit_form {
    #[\Override]
    protected function definition_inner($mform) {
        $config = get_config('qtype_unichem');

        $mform->addElement('header', 'taskheader', get_string('taskheader', 'qtype_unichem'));
        $mform->setExpanded('taskheader');
        $mform->addElement(
            'textarea',
            'definition',
            get_string('definition', 'qtype_unichem'),
            ['rows' => 24, 'cols' => 100, 'class' => 'font-monospace', 'spellcheck' => 'false']
        );
        $mform->setType('definition', PARAM_RAW);
        $mform->addHelpButton('definition', 'definition', 'qtype_unichem');
        $mform->setDefault('definition', definition::starter()->to_json());

        $mform->addElement('header', 'gradingheader', get_string('gradingheader', 'qtype_unichem'));
        $mform->setExpanded('gradingheader');
        $this->add_number($mform, 'numerictolerance', $config->numerictolerance ?? 2);
        $mform->addElement('selectyesno', 'enforcesigfigs', get_string('enforcesigfigs', 'qtype_unichem'));
        $mform->addHelpButton('enforcesigfigs', 'enforcesigfigs', 'qtype_unichem');
        $mform->setDefault('enforcesigfigs', $this->get_default_value('enforcesigfigs', $config->enforcesigfigs ?? 0));
        $mform->addElement(
            'select',
            'sigfigtolerance',
            get_string('sigfigtolerance', 'qtype_unichem'),
            array_combine(range(0, 3), range(0, 3))
        );
        $mform->addHelpButton('sigfigtolerance', 'sigfigtolerance', 'qtype_unichem');
        $mform->setDefault('sigfigtolerance', $this->get_default_value('sigfigtolerance', 0));
        $mform->hideIf('sigfigtolerance', 'enforcesigfigs', 'eq', 0);
        $this->add_number($mform, 'negativepenalty', 0);
        $mform->addElement('selectyesno', 'cascadegrading', get_string('cascadegrading', 'qtype_unichem'));
        $mform->addHelpButton('cascadegrading', 'cascadegrading', 'qtype_unichem');
        $mform->setDefault('cascadegrading', 1);

        $this->add_interactive_settings();
    }

    /**
     * Add a field for a decimal number.
     *
     * @param MoodleQuickForm $mform Form.
     * @param string $name Field name, also the language string.
     * @param mixed $default Default value.
     */
    private function add_number(MoodleQuickForm $mform, string $name, mixed $default): void {
        $mform->addElement('float', $name, get_string($name, 'qtype_unichem'), ['size' => 5]);
        $mform->addHelpButton($name, $name, 'qtype_unichem');
        $mform->setDefault($name, $this->get_default_value($name, $default));
    }

    #[\Override]
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        return $this->data_preprocessing_hints($question);
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $definition = definition::from_json((string)$data['definition']);
        if ($definition->errors) {
            $errors['definition'] = implode('<br>', array_map('s', $definition->errors));
        }
        foreach (['numerictolerance' => 100, 'negativepenalty' => 1] as $field => $max) {
            $value = $data[$field] ?? 0;
            if (!is_numeric($value) || $value < 0 || $value > $max) {
                $errors[$field] = get_string('errorrange', 'qtype_unichem', $max);
            }
        }
        return $errors;
    }

    #[\Override]
    public function qtype() {
        return 'unichem';
    }
}
