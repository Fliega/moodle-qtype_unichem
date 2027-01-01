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

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\local\mode\definition;
use qtype_unichem\local\studio\library;
use qtype_unichem\local\variant\variant_starter;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/unichem/questiontype.php');
require_once($CFG->dirroot . '/question/type/unichem/edit_unichem_form.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

#[CoversClass(\qtype_unichem::class)]
#[CoversClass(\qtype_unichem_edit_form::class)]
/**
 * Tests for saving, loading, export and import, and for the form.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem
 * @covers     \qtype_unichem_edit_form
 */
final class question_type_test extends \advanced_testcase {
    /**
     * Create a question in a new category.
     *
     * @param array $overrides Form data to change.
     * @return \stdClass Question record.
     */
    private function create_question(array $overrides = []): \stdClass {
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        return $generator->create_question('unichem', 'ice', ['category' => $category->id] + $overrides);
    }

    public function test_save_and_load(): void {
        global $DB;
        $this->resetAfterTest();
        $record = $this->create_question(['numerictolerance' => 5]);
        $question = \question_bank::load_question($record->id);
        $this->assertInstanceOf(\qtype_unichem_question::class, $question);
        $this->assertSame(definition::starter()->to_json(), $question->definition);
        $this->assertSame(5.0, (float)$question->numerictolerance);
        $this->assertCount(1, $question->hints);
        $row = $DB->get_record('qtype_unichem_options', ['questionid' => $record->id], '*', MUST_EXIST);
        $this->assertSame('stoichiometry', $row->mode);
        $this->assertEquals(850, $row->canvaswidth);
    }

    public function test_invalid_definition_is_not_saved(): void {
        $this->resetAfterTest();
        $this->expectException(\moodle_exception::class);
        $this->create_question(['definition' => '{}']);
    }

    public function test_settings_of_an_import_are_checked(): void {
        global $DB;
        $this->resetAfterTest();
        $record = $this->create_question();
        $question = \question_bank::load_question_data($record->id);
        $save = static function (array $settings) use ($question): mixed {
            $data = (object)($settings + (array)$question->options + [
                'id' => $question->id, 'context' => \context::instance_by_id($question->contextid), 'hint' => [],
            ]);
            return \question_bank::get_qtype('unichem')->save_question_options($data);
        };
        $wrong = [
            'numerictolerance' => ['-5', '1e999', 'abc'], 'negativepenalty' => ['-3', '2'], 'sigfigtolerance' => ['9999'],
            'canvaswidth' => ['0', 'x'], 'canvasheight' => ['999999999'],
        ];
        foreach ($wrong as $name => $values) {
            foreach ($values as $value) {
                $this->assertStringContainsString(get_string($name, 'qtype_unichem'), $save([$name => $value])->error);
            }
        }
        $this->assertTrue($save(['numerictolerance' => '100', 'canvaswidth' => '200', 'valencelinter' => 'other']));
        $stored = $DB->get_record('qtype_unichem_options', ['questionid' => $question->id]);
        $this->assertEquals([100, 200, 'penalize'], [$stored->numerictolerance, $stored->canvaswidth, $stored->valencelinter]);
    }

    public function test_settings_the_database_cannot_hold(): void {
        global $DB;
        $this->resetAfterTest();
        $record = $this->create_question();
        $format = new \qformat_xml();
        $xml = $format->writequestion(\question_bank::load_question_data($record->id));
        $changes = [
            'canvaswidth' => '300.4', 'canvasheight' => '4e2', 'sigfigtolerance' => '1.0',
            'enforcestereo' => 'no', 'enforcesigfigs' => 'yes', 'cascadegrading' => '99999999999',
        ];
        foreach ($changes as $field => $value) {
            $xml = preg_replace("~<$field>.*?</$field>~", "<$field>$value</$field>", $xml, -1, $count);
            $this->assertSame(1, $count, $field);
        }
        $imported = $format->readquestions(["<quiz>$xml</quiz>"])[0];
        $imported->id = $record->id;
        $imported->context = \context::instance_by_id(\question_bank::load_question_data($record->id)->contextid);
        $this->assertTrue(\question_bank::get_qtype('unichem')->save_question_options($imported));
        $stored = $DB->get_record('qtype_unichem_options', ['questionid' => $record->id], implode(', ', array_keys($changes)));
        $this->assertEquals([300, 400, 1, 0, 1, 1], array_values((array)$stored));
    }

    public function test_import_keeps_signs(): void {
        $this->resetAfterTest();
        $texts = ['p<0.05', 'A & B', '<b>Ann</b>', 'Zürich "図"'];
        $cells = array_map(static fn(string $text, int $index): array => [
            'cell_id' => "c$index", 'label' => $text, 'expected' => '2', 'unit' => '', 'feedback' => $text,
        ], $texts, array_keys($texts));
        $definition = json_encode(['mode' => 'stoichiometry', 'ice_table_cells' => $cells]);
        $record = $this->create_question(['definition' => $definition]);
        $format = new \qformat_xml();
        $xml = $format->writequestion(\question_bank::load_question_data($record->id));
        $imported = $format->readquestions(["<quiz>$xml</quiz>"])[0];
        $this->assertSame($cells, json_decode($imported->definition, true)['ice_table_cells']);
    }

    public function test_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $record = $this->create_question();
        question_delete_question($record->id);
        $this->assertSame(0, $DB->count_records('qtype_unichem_options'));
    }

    public function test_xml_round_trip(): void {
        $this->resetAfterTest();
        $record = $this->create_question(['negativepenalty' => 0.25]);
        $format = new \qformat_xml();
        $xml = $format->writequestion(\question_bank::load_question_data($record->id));
        $imported = $format->readquestions(['<?xml version="1.0" encoding="UTF-8"?><quiz>' . $xml . '</quiz>'])[0];
        $this->assertSame('unichem', $imported->qtype);
        $this->assertSame(definition::starter()->to_json(), $imported->definition);
        $this->assertEquals(0.25, $imported->negativepenalty);
        $this->assertEquals(1, $imported->enforcesigfigs);
        $this->assertNull($imported->procedural);
        $this->assertSame('Start with the change.', $imported->hint[0]['text']);
    }

    public function test_form(): void {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $record = $this->create_question();
        $question = \question_bank::load_question_data($record->id);
        $category = (object)['id' => $question->category, 'contextid' => $question->contextid];
        $question->beingcopied = false;
        $question->formoptions = (object)['canedit' => true, 'canmove' => true, 'cansaveasnew' => true, 'repeatelements' => true];
        $contexts = new \core_question\local\bank\question_edit_contexts(\context::instance_by_id($question->contextid));
        $form = \question_bank::get_qtype('unichem')->create_editing_form('question.php', $question, $category, $contexts, true);
        $this->assertInstanceOf(\qtype_unichem_edit_form::class, $form);

        $data = [
            'name' => 'x', 'defaultmark' => 1, 'category' => "{$category->id},{$category->contextid}",
            'questiontext' => ['text' => 'x', 'format' => FORMAT_HTML], 'definition' => definition::starter()->to_json(),
            'numerictolerance' => 2, 'negativepenalty' => 0,
        ];
        $this->assertSame([], $form->validation($data, []));
        $template = variant_starter::get('acid');
        $variants = ['definition' => $template->get_definition_json(), 'procedural' => $template->get_rules_json()];
        $this->assertSame([], $form->validation($variants + $data, []));
        $texts = ['questiontext' => ['text' => '{{y}}', 'format' => FORMAT_HTML], 'hint' => [['text' => '{{z}}']]];
        $this->assertSame(['questiontext', 'hint[0]'], array_keys($form->validation($texts + $variants + $data, [])));
        $this->assertSame(['procedural'], array_keys($form->validation(['procedural' => '{'] + $data, [])));
        $wrong = ['definition' => '{"mode": "<b>"}', 'numerictolerance' => 101, 'negativepenalty' => -1];
        $this->assertSame(array_keys($wrong), array_keys($form->validation($wrong + $data, [])));
    }

    public function test_variants_round_trip_and_analysis(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $record = $generator->create_question('unichem', 'variants', ['category' => $category->id]);
        $data = \question_bank::load_question_data($record->id);
        $this->assertSame('stoichiometry', $data->options->mode);
        $format = new \qformat_xml();
        $xml = '<?xml version="1.0" encoding="UTF-8"?><quiz>' . $format->writequestion($data) . '</quiz>';
        $imported = $format->readquestions([$xml])[0];
        $this->assertSame($data->options->procedural, $imported->procedural);
        $this->assertSame($data->options->definition, $imported->definition);

        $possible = \question_bank::get_qtype('unichem')->get_possible_responses($data);
        $question = \question_bank::load_question($record->id);
        $this->assertSame(array_keys($possible), array_keys($question->classify_response($question->get_correct_response())));
    }

    public function test_invalid_rules_are_not_saved(): void {
        $this->resetAfterTest();
        $this->expectException(\moodle_exception::class);
        $this->create_question(['procedural' => '{"parameters": {}}']);
    }

    public function test_preview_of_a_task(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $args = ['context' => \core\context\system::instance(), 'definition' => '', 'procedural' => ''];
        foreach (['weak_acid', 'random_acid', 'aspirin', 'energy_profile'] as $name) {
            $template = library::get($name);
            $change = ['definition' => $template->get_definition_json(), 'procedural' => (string)$template->get_rules_json()];
            $html = qtype_unichem_output_fragment_preview($change + $args);
            $this->assertStringContainsString('uch-task', $html, $name);
            $this->assertStringNotContainsString('alert-danger', $html, $name);
        }
        $this->assertStringNotContainsString('uch-task', qtype_unichem_output_fragment_preview($args));

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        qtype_unichem_output_fragment_preview($args);
    }

    public function test_preview_of_variants(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $template = variant_starter::get('acid');
        $args = [
            'context' => \core\context\system::instance(), 'definition' => $template->get_definition_json(),
            'procedural' => $template->get_rules_json(), 'first' => 6,
        ];
        $html = qtype_unichem_output_fragment_variants($args);
        $this->assertSame(5, substr_count($html, '<section'));
        $this->assertStringContainsString('Variants 6 to 10 of 20', $html);
        $this->assertStringContainsString('data-uch-next="11"', $html);
        $this->assertStringContainsString('data-uch-next="1"', qtype_unichem_output_fragment_variants(['first' => 16] + $args));
        $this->assertStringContainsString('alert-danger', qtype_unichem_output_fragment_variants(['procedural' => ''] + $args));
        $html = qtype_unichem_output_fragment_variants(['procedural' => '{"<b>": 1}'] + $args);
        $this->assertStringContainsString('&lt;b&gt;', $html);
        foreach (variant_starter::NAMES as $name) {
            $template = variant_starter::get($name);
            $change = ['definition' => $template->get_definition_json(), 'procedural' => $template->get_rules_json()];
            $this->assertStringNotContainsString('alert-danger', qtype_unichem_output_fragment_variants($change + $args));
        }

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        qtype_unichem_output_fragment_variants($args);
    }
}
