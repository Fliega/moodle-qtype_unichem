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
use qtype_unichem\local\mode\kinetics_starter;
use qtype_unichem\local\variant\variant_starter;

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
        return [
            'ice', 'energy', 'redox', 'lewis', 'butanol', 'mechanism', 'spectra', 'titration', 'complex', 'kinetics',
            'profile', 'gas', 'rate', 'variants',
        ];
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
     * Form data of an ICE table with random variants.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_variants(): stdClass {
        $data = $this->get_unichem_question_form_data_ice();
        $template = variant_starter::get('acid');
        $data->name = 'Weak acids';
        $data->questiontext['text'] = '<p>Ka of {{acid.formula:formula}} is {{acid.ka:2}}.</p>';
        $data->generalfeedback['text'] = 'The pH is {{ph:.2}}.';
        $data->definition = $template->get_definition_json();
        $data->procedural = $template->get_rules_json();
        $data->hint = [['text' => 'Start with {{c}} M.', 'format' => FORMAT_HTML]];
        return $data;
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

    /**
     * Form data of a redox equation in acid with a calculation.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_redox(): stdClass {
        $data = $this->get_unichem_question_form_data_ice();
        $data->name = 'Permanganate';
        $data->questiontext['text'] = 'Iron(II) is titrated with permanganate in acid.';
        $data->generalfeedback['text'] = 'Manganese goes from +7 to +2.';
        $data->definition = json_encode([
            'mode' => 'stoichiometry',
            'equation' => [
                'reaction' => 'MnO4^-(aq) + Fe^2+(aq) -> Mn^2+(aq) + Fe^3+(aq)', 'medium' => 'acidic', 'weight' => 3,
                'feedback' => 'Start with the half reactions.',
            ],
            'ice_table_cells' => [
                ['cell_id' => 'n', 'label' => 'Electrons per permanganate', 'expected' => '5', 'unit' => ''],
            ],
        ]);
        return $data;
    }

    /**
     * Form data of the Lewis structure of nitrate.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_lewis(): stdClass {
        $data = $this->get_unichem_question_form_data_ice();
        $data->name = 'Nitrate';
        $data->questiontext['text'] = 'Work out the Lewis structure of the nitrate ion.';
        $data->generalfeedback['text'] = 'The ion has three equivalent resonance structures.';
        $data->definition = json_encode(['mode' => 'stoichiometry', 'lewis' => [
            'name' => 'NO3^-', 'structures' => ['[O-][N+](=O)[O-]'], 'ask' => ['electrons' => 1, 'structure' => 2, 'charges' => 1],
        ]]);
        return $data;
    }

    /**
     * Form data of a structure to draw.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_butanol(): stdClass {
        $data = $this->get_unichem_question_form_data_ice();
        $data->name = 'Butanol';
        $data->questiontext['text'] = 'Draw the alcohol.';
        $data->generalfeedback['text'] = 'The hydroxy group has the highest priority.';
        $data->definition = json_encode(['mode' => 'structure', 'drawing' => [
            'name' => '(R)-butan-2-ol', 'structures' => ['C[C@@H](O)CC'], 'feedback' => 'Look at the priorities.',
        ]]);
        $data->valencelinter = 'warn';
        $data->enforcestereo = 1;
        $data->canvaswidth = 600;
        $data->canvasheight = 400;
        return $data;
    }

    /**
     * Form data of a nucleophilic substitution with arrows and product.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_mechanism(): stdClass {
        $data = $this->get_unichem_question_form_data_butanol();
        $data->name = 'Substitution';
        $data->questiontext['text'] = 'Bromobutane reacts with hydroxide.';
        $data->generalfeedback['text'] = 'The reaction has a single step.';
        $data->definition = definition::mechanism_starter()->to_json();
        return $data;
    }

    /**
     * Form data of an NMR and an infrared spectrum to assign.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_spectra(): stdClass {
        $data = $this->get_unichem_question_form_data_butanol();
        $data->name = 'Ethyl acetate';
        $data->questiontext['text'] = 'Assign the spectra.';
        $data->generalfeedback['text'] = 'Oxygen shifts its neighbours.';
        $definition = json_decode(definition::spectroscopy_starter()->to_json(), true);
        $definition['spectra'][] = [
            'type' => 'IR', 'structure' => 'CCOC(=O)C',
            'peaks' => [
                ['peak_id' => 'co', 'position' => 1742, 'atoms' => [4, 5], 'feedback' => 'Typical of esters.'],
                ['peak_id' => 'ch', 'position' => 2984, 'intensity' => 30],
            ],
        ];
        $data->definition = json_encode($definition);
        return $data;
    }

    /**
     * Form data of a titration curve to read.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_titration(): stdClass {
        $data = $this->get_unichem_question_form_data_ice();
        $data->name = 'Titration';
        $data->questiontext['text'] = 'Acetic acid is titrated with sodium hydroxide.';
        $data->generalfeedback['text'] = 'Acetate is a weak base.';
        $data->definition = definition::titration_starter()->to_json();
        return $data;
    }

    /**
     * Form data of a complex with its crystal field diagram.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_complex(): stdClass {
        $data = $this->get_unichem_question_form_data_butanol();
        $data->name = 'Cobalt complex';
        $data->questiontext['text'] = 'Build the complex. Ammonia is a strong ligand here.';
        $data->generalfeedback['text'] = 'Cobalt(III) has six d electrons.';
        $data->definition = definition::inorganic_starter()->to_json();
        return $data;
    }

    /**
     * Form data of a task with the mode "kinetics" that has all of its parts.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_kinetics(): stdClass {
        $data = $this->get_unichem_question_form_data_ice();
        $data->name = 'Kinetics';
        $data->questiontext['text'] = 'Work with energies, rates and gases.';
        $data->generalfeedback['text'] = 'The first step determines the rate.';
        $starters = [
            kinetics_starter::profile(), kinetics_starter::rate_law(),
            kinetics_starter::gas_path(), kinetics_starter::phase_diagram(),
        ];
        $definition = [];
        foreach ($starters as $starter) {
            $definition += json_decode($starter->to_json(), true);
        }
        $definition['arrhenius'] = ['temperatures' => [300, 310, 320], 'constants' => [0.001, 0.0029, 0.0078]];
        $data->definition = json_encode($definition);
        return $data;
    }

    /**
     * Form data of an energy profile.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_profile(): stdClass {
        $data = $this->get_unichem_question_form_data_kinetics();
        $data->name = 'Energy profile';
        $data->definition = kinetics_starter::profile()->to_json();
        return $data;
    }

    /**
     * Form data of a cycle of a gas whose states students find.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_gas(): stdClass {
        $data = $this->get_unichem_question_form_data_kinetics();
        $data->name = 'Gas cycle';
        $definition = json_decode(kinetics_starter::gas_path()->to_json(), true);
        $definition['gas_path']['ask'] = ['states' => 2, 'processes' => 1, 'work' => 1];
        $data->definition = json_encode($definition);
        return $data;
    }

    /**
     * Form data of a rate law.
     *
     * @return stdClass
     */
    public function get_unichem_question_form_data_rate(): stdClass {
        $data = $this->get_unichem_question_form_data_kinetics();
        $data->name = 'Rate law';
        $data->definition = kinetics_starter::rate_law()->to_json();
        return $data;
    }
}
