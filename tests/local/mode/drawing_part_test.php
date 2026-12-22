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

namespace qtype_unichem\local\mode;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\local\molecule\drawing_maker;

#[CoversClass(drawing_part::class)]
#[CoversClass(structure_mode::class)]
#[CoversClass(parts_mode::class)]
/**
 * Tests for grading drawn structures.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\drawing_part
 * @covers     \qtype_unichem\local\mode\structure_mode
 * @covers     \qtype_unichem\local\mode\parts_mode
 */
final class drawing_part_test extends \basic_testcase {
    /**
     * Mode of a definition with a drawing.
     *
     * @param array $drawing Entry of the drawing.
     * @param array $settings Settings by name.
     * @return mode_base
     */
    private function make_mode(array $drawing, array $settings = []): mode_base {
        $definition = definition::from_json(json_encode(['mode' => 'structure', 'drawing' => $drawing]));
        $this->assertSame([], $definition->errors);
        return $definition->make_mode(new settings(...$settings));
    }

    /**
     * Result of an answer.
     *
     * @param mode_base $mode Mode.
     * @param string $smiles Structure that is drawn.
     * @return item_result
     */
    private function grade(mode_base $mode, string $smiles): item_result {
        return $mode->grade(['answer' => drawing_maker::read($smiles)->to_json()])->items[drawing_part::ID];
    }

    public function test_results(): void {
        $mode = $this->make_mode(['structures' => ['C[C@@H](O)CC']]);
        $expected = [
            ['CC[C@@H](C)O', 1.0, 'correct'], ['CC[C@H](C)O', 0.5, 'enantiomer'], ['CCC(C)O', 0.5, 'stereomissing'],
            ['CCCCO', 0.0, 'isomer'], ['CCCO', 0.0, 'different'], ['CCC(C)(C)(C)O', 0.0, 'valence'],
        ];
        foreach ($expected as [$smiles, $fraction, $code]) {
            $item = $this->grade($mode, $smiles);
            $this->assertSame([$fraction, $code, true], [$item->fraction, $item->code, $item->answered], $smiles);
            $this->assertArrayHasKey($code, $mode->get_outcomes()[drawing_part::ID]);
        }
        $this->assertSame('stereo', $this->grade($this->make_mode(['structures' => ['CC(O)CC']]), 'C[C@H](O)CC')->code);
    }

    public function test_settings(): void {
        $mode = $this->make_mode(['structures' => ['C[C@@H](O)CC']], ['enforcestereo' => false]);
        $this->assertSame('correct', $this->grade($mode, 'CC[C@H](C)O')->code);
        $mode = $this->make_mode(['structures' => ['CC']], ['valencelinter' => settings::VALENCE_IGNORE, 'negativepenalty' => 0.5]);
        $this->assertSame('different', $this->grade($mode, 'CC(C)(C)(C)C')->code);
        $this->assertFalse($mode->export_task()['parts'][0]['warnvalence']);
        $mode = $this->make_mode(['structures' => ['CC']], ['valencelinter' => settings::VALENCE_WARN, 'canvaswidth' => 300]);
        $this->assertTrue($mode->export_task()['parts'][0]['warnvalence']);
        $this->assertSame(300, $mode->export_task()['parts'][0]['width']);
    }

    public function test_double_bonds_that_are_left_open(): void {
        $mode = $this->make_mode(['structures' => ['CC=CC']]);
        $this->assertSame('correct', $this->grade($mode, 'C/C=C/C')->code);
        $this->assertSame('correct', $this->grade($mode, 'C/C=C\C')->code);
        $mode = $this->make_mode(['structures' => ['C/C=C/CC=CC']]);
        $this->assertSame('correct', $this->grade($mode, 'C/C=C/C/C=C\C')->code);
        $this->assertSame('correct', $this->grade($mode, 'C/C=C\C/C=C/C')->code);
        $this->assertSame('stereo', $this->grade($mode, 'C/C=C\C/C=C\C')->code);
        $mode = $this->make_mode(['structures' => ['CC=C[C@H](O)F']]);
        $this->assertSame('stereomissing', $this->grade($mode, 'C/C=C/C(O)F')->code);
        $this->assertSame('enantiomer', $this->grade($mode, 'C/C=C/[C@@H](O)F')->code);
    }

    public function test_several_right_structures(): void {
        $mode = $this->make_mode(['structures' => [drawing_maker::read('CCO')->to_data(), 'COC']]);
        $this->assertSame('correct', $this->grade($mode, 'COC')->code);
        $this->assertSame('correct', $this->grade($mode, 'OCC')->code);
        $this->assertSame(1.0, $mode->grade($mode->get_correct_response())->fraction());
        $key = $mode->export_key()[0];
        $this->assertSame(['C2H6O', true], [$key['answer'], $key['isformula']]);
        $this->assertSame($mode->get_correct_response()['answer'], $key['drawing']);
    }

    public function test_resonance_and_typical_mistakes(): void {
        $mode = $this->make_mode([
            'structures' => ['CC=CO'], 'feedback' => 'x',
            'misconceptions' => [['code' => 'KETO', 'structure' => 'CCC=O', 'feedback' => 'Not the aldehyde.']],
        ]);
        $item = $this->grade($mode, 'CCC=O');
        $this->assertSame(['m_KETO', 0.0, 'Not the aldehyde.'], [$item->code, $item->fraction, $item->feedback]);
        $this->assertArrayHasKey('m_KETO', $mode->get_outcomes()[drawing_part::ID]);
        $mode = $this->make_mode(['structures' => ['CC(=O)N'], 'resonance' => true]);
        $this->assertSame('correct', $this->grade($mode, 'CC([O-])=[NH2+]')->code);
        $this->assertSame('isomer', $this->grade($mode, 'CC(O)=N')->code);
    }

    public function test_blank_and_unreadable_answers(): void {
        $mode = $this->make_mode(['structures' => ['CC'], 'name' => 'Ethane']);
        foreach ([[], ['answer' => ''], ['answer' => '{"atoms":[],"bonds":[]}']] as $response) {
            $this->assertFalse($mode->grade($response)->items[drawing_part::ID]->answered);
            $this->assertNull($mode->summarise($response));
            $this->assertStringContainsString('draw', $mode->get_validation_error($response));
        }
        foreach (['x', '5', '{"atoms":[{}]}', '{"atoms":5}'] as $answer) {
            $this->assertSame('unusable', $mode->grade(['answer' => $answer])->items[drawing_part::ID]->code);
            $this->assertNotSame('', $mode->get_validation_error(['answer' => $answer]));
        }
        $this->assertSame('', $mode->get_validation_error($mode->get_correct_response()));
        $this->assertSame('Ethane: CC', $mode->summarise($mode->get_correct_response()));
    }

    public function test_definitions(): void {
        $this->assertSame([], definition::structure_starter()->errors);
        $wrong = [
            5, [], ['structures' => 'CC'], ['structures' => []], ['structures' => ['']], ['structures' => ['C(']],
            ['structures' => [5]],
            ['structures' => ['C(C)(C)(C)(C)C']], ['structures' => array_fill(0, 11, 'C')], ['structures' => ['C1CCCCCCC/C=C/1']],
            ['structures' => [['atoms' => []]]], ['structures' => ['C'], 'weight' => 0], ['structures' => ['C'], 'weight' => 'x'],
            ['structures' => ['C'], 'name' => 5], ['structures' => ['C'], 'smiles' => 'C'],
            ['structures' => ['C'], 'initial_canvas' => ['atoms' => 5]], ['structures' => ['C'], 'resonance' => 'x'],
            ['structures' => ['C'], 'misconceptions' => [['code' => 'A']]],
        ];
        foreach ($wrong as $drawing) {
            $json = json_encode(['mode' => 'structure', 'drawing' => $drawing]);
            $this->assertCount(1, definition::from_json($json)->errors, $json);
        }
    }

    public function test_task_for_the_browser_holds_no_key(): void {
        $mode = $this->make_mode([
            'structures' => ['CC[C@H](F)Cl'], 'feedback' => 'secretfeedback', 'weight' => 77,
            'initial_canvas' => drawing_maker::read('CCC')->to_data(),
        ]);
        $part = $mode->export_task()['parts'][0];
        $this->assertSame(['type', 'name', 'field', 'id', 'initial', 'width', 'height', 'warnvalence'], array_keys($part));
        $this->assertDoesNotMatchRegularExpression('~secret|77|Cl|"F"~', json_encode($part));
        $this->assertSame(['answer'], array_keys($mode->get_expected_data()));
    }
}
