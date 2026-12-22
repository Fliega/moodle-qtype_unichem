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
use qtype_unichem\local\mode\kinetics_starter;
use qtype_unichem\local\mode\settings;
use qtype_unichem\local\mode\step;
use qtype_unichem\local\variant\template;
use qtype_unichem\local\variant\variant_starter;
use qtype_unichem\output\canvas;

/**
 * Editing form of chemistry questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unichem_edit_form extends question_edit_form {
    /** @var array<string, int[]> Smallest, largest and usual size of the drawing area. */
    private const CANVAS_SIZES = ['canvaswidth' => [200, 2000, 850], 'canvasheight' => [150, 1500, 550]];

    #[\Override]
    protected function definition_inner($mform) {
        $config = get_config('qtype_unichem');

        $mform->addElement('header', 'taskheader', get_string('taskheader', 'qtype_unichem'));
        $mform->setExpanded('taskheader');
        $mform->addElement('html', $this->render_key_editor());
        $mform->addElement(
            'textarea',
            'definition',
            get_string('definition', 'qtype_unichem'),
            ['rows' => 24, 'cols' => 100, 'class' => 'font-monospace', 'spellcheck' => 'false']
        );
        $mform->setType('definition', PARAM_RAW);
        $mform->addHelpButton('definition', 'definition', 'qtype_unichem');
        $mform->setDefault('definition', definition::starter()->to_json());

        $mform->addElement('header', 'variantsheader', get_string('variantsheader', 'qtype_unichem'));
        $mform->setExpanded('variantsheader', trim((string)($this->question->options->procedural ?? '')) !== '');
        $mform->addElement(
            'textarea',
            'procedural',
            get_string('procedural', 'qtype_unichem'),
            ['rows' => 14, 'cols' => 100, 'class' => 'font-monospace', 'spellcheck' => 'false']
        );
        $mform->setType('procedural', PARAM_RAW);
        $mform->addHelpButton('procedural', 'procedural', 'qtype_unichem');
        $mform->addElement('html', $this->render_variant_tools());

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

        $mform->addElement('header', 'drawingheader', get_string('drawingheader', 'qtype_unichem'));
        $mform->addElement('selectyesno', 'enforcestereo', get_string('enforcestereo', 'qtype_unichem'));
        $mform->addHelpButton('enforcestereo', 'enforcestereo', 'qtype_unichem');
        $mform->setDefault('enforcestereo', 1);
        $mform->addElement('select', 'valencelinter', get_string('valencelinter', 'qtype_unichem'), [
            settings::VALENCE_WARN => get_string('valencewarn', 'qtype_unichem'),
            settings::VALENCE_REVIEW => get_string('valencereview', 'qtype_unichem'),
            settings::VALENCE_IGNORE => get_string('valenceignore', 'qtype_unichem'),
        ]);
        $mform->addHelpButton('valencelinter', 'valencelinter', 'qtype_unichem');
        $mform->setDefault('valencelinter', settings::VALENCE_REVIEW);
        foreach (self::CANVAS_SIZES as $name => [, , $default]) {
            $mform->addElement('text', $name, get_string($name, 'qtype_unichem'), ['size' => 5]);
            $mform->setType($name, PARAM_INT);
            $mform->setDefault($name, $default);
        }

        $this->add_interactive_settings();
    }

    /**
     * Drawing area for structures, which writes into the definition.
     *
     * @return string HTML.
     */
    private function render_key_editor(): string {
        global $OUTPUT;
        $size = static fn(string $name): int => self::CANVAS_SIZES[$name][2];
        return $OUTPUT->render_from_template('qtype_unichem/key_editor', [
            'id' => 'uch-key-editor',
            'contextid' => $this->context->id,
            'examples' => [
                [
                    'mode' => 'structure',
                    'label' => get_string('drawstructures', 'qtype_unichem'),
                    'definition' => definition::structure_starter()->to_json(),
                ],
                [
                    'mode' => 'mechanism',
                    'label' => get_string('drawmechanisms', 'qtype_unichem'),
                    'definition' => definition::mechanism_starter()->to_json(),
                ],
                [
                    'mode' => 'spectroscopy',
                    'label' => get_string('assignspectra', 'qtype_unichem'),
                    'definition' => definition::spectroscopy_starter()->to_json(),
                ],
                [
                    // Several examples have the same mode, so this one can always be chosen.
                    'mode' => '',
                    'label' => get_string('readtitrations', 'qtype_unichem'),
                    'definition' => definition::titration_starter()->to_json(),
                ],
                [
                    'mode' => 'inorganic',
                    'label' => get_string('buildcomplexes', 'qtype_unichem'),
                    'definition' => definition::inorganic_starter()->to_json(),
                ],
                [
                    'mode' => 'kinetics',
                    'label' => get_string('drawprofiles', 'qtype_unichem'),
                    'definition' => kinetics_starter::profile()->to_json(),
                ],
                [
                    'mode' => '',
                    'label' => get_string('findratelaws', 'qtype_unichem'),
                    'definition' => kinetics_starter::rate_law()->to_json(),
                ],
                [
                    'mode' => '',
                    'label' => get_string('followgases', 'qtype_unichem'),
                    'definition' => kinetics_starter::gas_path()->to_json(),
                ],
                [
                    'mode' => '',
                    'label' => get_string('readphasediagrams', 'qtype_unichem'),
                    'definition' => kinetics_starter::phase_diagram()->to_json(),
                ],
            ],
            'canvas' => canvas::export(
                'uch-key-canvas',
                get_string('drawingarea', 'qtype_unichem'),
                '',
                $size('canvaswidth'),
                $size('canvasheight'),
                null,
                false,
                true,
                '',
                step::BOTH
            ),
        ]);
    }

    /**
     * Examples of random variants and buttons to look at some of them.
     *
     * @return string HTML.
     */
    private function render_variant_tools(): string {
        global $OUTPUT;
        $examples = [];
        foreach (variant_starter::NAMES as $name) {
            $template = variant_starter::get($name);
            $examples[] = [
                'label' => get_string("variant_$name", 'qtype_unichem'),
                'definition' => $template->get_definition_json(),
                'rules' => $template->get_rules_json(),
            ];
        }
        $data = ['id' => 'uch-variants', 'contextid' => $this->context->id, 'examples' => $examples];
        return $OUTPUT->render_from_template('qtype_unichem/variant_tools', $data);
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
        $problems = template::find_errors((string)$data['definition'], (string)($data['procedural'] ?? ''));
        foreach ($problems ?: $this->find_text_errors($data) as $field => $texts) {
            $errors[$field] = implode('<br>', array_map('s', $texts));
        }
        foreach (['numerictolerance' => 100, 'negativepenalty' => 1] as $field => $max) {
            $value = $data[$field] ?? 0;
            if (!is_numeric($value) || $value < 0 || $value > $max) {
                $errors[$field] = get_string('errorrange', 'qtype_unichem', $max);
            }
        }
        foreach (self::CANVAS_SIZES as $field => [$min, $max]) {
            if (isset($data[$field]) && ($data[$field] < $min || $data[$field] > $max)) {
                $errors[$field] = get_string('errorsize', 'qtype_unichem', ['min' => $min, 'max' => $max]);
            }
        }
        return $errors;
    }

    /**
     * Problems of placeholders in the texts of the question.
     *
     * @param array $data Form data whose definition and rules are valid.
     * @return array<string, string[]> Problems by field.
     */
    private function find_text_errors(array $data): array {
        $template = template::read((string)$data['definition'], (string)($data['procedural'] ?? ''));
        $texts = ['questiontext' => $data['questiontext'] ?? '', 'generalfeedback' => $data['generalfeedback'] ?? ''];
        foreach ($data['hint'] ?? [] as $number => $hint) {
            $texts["hint[$number]"] = $hint;
        }
        $errors = array_map(
            static fn(mixed $text): string => $template->get_text_error((string)(is_array($text) ? $text['text'] ?? '' : $text)),
            $texts
        );
        return array_map(static fn(string $error): array => [$error], array_filter($errors));
    }

    #[\Override]
    public function qtype() {
        return 'unichem';
    }
}
