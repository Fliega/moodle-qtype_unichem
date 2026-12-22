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
 * Test helper for the chemistry question type.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\local\mode\definition;

/**
 * Test helper for the chemistry question type.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unichem_test_helper extends question_test_helper {
    /** @var array<string, string> Right answers to the ICE table question. */
    public const CORRECT = [
        'c_C_acid' => '-0.00211', 'c_C_base' => '0.00211', 'c_C_h3o' => '0.00211', 'c_E_acid' => '0.248',
        'c_E_base' => '0.00211', 'c_E_h3o' => '0.00211', 'c_final_ph' => '2.68',
    ];

    #[\Override]
    public function get_test_questions() {
        return ['ice', 'energy'];
    }

    /**
     * Form data of the ICE table of acetic acid.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_ice(): stdClass {
        return (object)[
            'name' => 'Acetic acid',
            'questiontext' => ['text' => 'Ka is 1.8e-5. Complete the table.', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => 'Solve for x.', 'format' => FORMAT_HTML],
            'defaultmark' => 1,
            'penalty' => 0.3333333,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'numerictolerance' => 2,
            'enforcesigfigs' => 1,
            'sigfigtolerance' => 0,
            'negativepenalty' => 0,
            'definition' => definition::starter()->to_json(),
            'hint' => [['text' => 'Start with the change.', 'format' => FORMAT_HTML]],
        ];
    }

    /**
     * Form data of a calculation in which the student gives the unit.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_energy(): stdClass {
        $data = $this->get_unichem_question_form_data_ice();
        $data->name = 'Activation energy';
        $data->definition = json_encode(['mode' => 'stoichiometry', 'ice_table_cells' => [[
            'cell_id' => 'ea', 'label' => 'Activation energy', 'expected' => '52.9', 'unit' => 'kJ/mol', 'sigfigs' => 3,
            'feedback' => 'Multiply the slope by R.',
        ]]]);
        return $data;
    }
}
