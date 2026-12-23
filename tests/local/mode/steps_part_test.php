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

#[CoversClass(steps_part::class)]
#[CoversClass(step::class)]
#[CoversClass(step_validator::class)]
#[CoversClass(structure_judge::class)]
#[CoversClass(misconception::class)]
#[CoversClass(mechanism_mode::class)]
/**
 * Tests for grading mechanisms and syntheses.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\steps_part
 * @covers     \qtype_unichem\local\mode\step
 * @covers     \qtype_unichem\local\mode\step_validator
 * @covers     \qtype_unichem\local\mode\structure_judge
 * @covers     \qtype_unichem\local\mode\misconception
 * @covers     \qtype_unichem\local\mode\mechanism_mode
 */
final class steps_part_test extends \basic_testcase {
    /** @var array[] Arrows of a substitution. */
    private const RIGHT = [['from' => 'a1', 'to' => 'a3'], ['from' => ['a3', 'a4'], 'to' => 'a4']];

    /**
     * Mode with steps.
     *
     * @param array[] $steps Steps.
     * @param array $settings Settings by name.
     * @return mode_base
     */
    private function make_mode(array $steps, array $settings = []): mode_base {
        $definition = definition::from_json(json_encode(['mode' => 'mechanism', 'steps' => $steps]));
        $this->assertSame([], $definition->errors);
        return $definition->make_mode(new settings(...$settings));
    }

    /**
     * A drawing with arrows.
     *
     * @param array[] $arrows Arrows.
     * @param string $smiles Structure.
     * @return array
     */
    private function draw(array $arrows, string $smiles = '[OH-].C[C@@H](Br)CC'): array {
        return ['arrows' => $arrows] + drawing_maker::read($smiles)->to_data();
    }

    /**
     * Results of an answer.
     *
     * @param mode_base $mode Mode.
     * @param array $answers Structures as SMILES or drawings, null for no answer.
     * @return array[] Code and fraction of each step.
     */
    private function grade(mode_base $mode, array $answers): array {
        $response = [];
        foreach ($answers as $index => $answer) {
            $data = is_string($answer) ? drawing_maker::read($answer)->to_data() : $answer;
            $response['st_' . ($index + 1)] = $data === null ? '' : json_encode($data);
        }
        $items = array_values($mode->grade($response)->items);
        foreach ($items as $item) {
            $this->assertTrue($item->code === 'blank' || isset($mode->get_outcomes()[$item->id][$item->code]), $item->code);
        }
        return array_map(static fn(item_result $item): array => [$item->code, $item->fraction], $items);
    }

    public function test_arrows(): void {
        $mode = $this->make_mode([['task' => 'arrows', 'structures' => [$this->draw(self::RIGHT)]]]);
        $half = [['type' => 'half'] + self::RIGHT[0], self::RIGHT[1]];
        $expected = [
            [self::RIGHT, 'correct', 1.0], [$half, 'arrowheads', 0.5], [[self::RIGHT[1]], 'partial', 0.5],
            [[self::RIGHT[0]], 'octet', 0.5], [[['from' => 'a3', 'to' => 'a1']], 'reversed', 0.0],
            [[['from' => 'a2', 'to' => 'a4']], 'noelectrons', 0.0], [[['from' => ['a5', 'a6'], 'to' => 'a6']], 'arrows', 0.0],
        ];
        foreach ($expected as [$arrows, $code, $fraction]) {
            $this->assertSame([[$code, $fraction]], $this->grade($mode, [$this->draw($arrows)]));
        }
        // Arrows too many cost as much as missing ones.
        $extra = [...self::RIGHT, ['from' => 'a1', 'to' => 'a2'], ['from' => 'a1', 'to' => 'a4']];
        $this->assertSame(0.5, $this->grade($mode, [$this->draw($extra)])[0][1]);
        // The structure is given, so changes to it in the answer are ignored.
        $this->assertSame([['correct', 1.0]], $this->grade($mode, [['arrows' => self::RIGHT, 'atoms' => [['id' => 'x']]]]));
        $this->assertSame([['unusable', 0.0]], $this->grade($mode, [['arrows' => [['from' => 'x', 'to' => 'y']], 'atoms' => []]]));
        $this->assertSame([['blank', 0.0]], $this->grade($mode, [$this->draw([])]));
        $this->assertSame("Step 1: O1 \u{2192} C3, C3\u{2013}Br4 \u{2192} Br4", $mode->summarise($mode->get_correct_response()));
    }

    public function test_structure_with_arrows(): void {
        $mode = $this->make_mode([['task' => 'both', 'structures' => [$this->draw(self::RIGHT)]]]);
        $this->assertSame([['correct', 1.0]], $this->grade($mode, [$this->draw(self::RIGHT)]));
        $this->assertSame([['arrows', 0.5]], $this->grade($mode, [$this->draw([])]));
        $this->assertSame([['enantiomer', 0.75]], $this->grade($mode, [$this->draw(self::RIGHT, '[OH-].C[C@H](Br)CC')]));
        $this->assertSame([['different', 0.0]], $this->grade($mode, [$this->draw(self::RIGHT, '[OH-].CC(Br)C')]));
        $this->assertStringContainsString('arrows', $mode->get_validation_error(['st_1' => json_encode($this->draw([]))]));
        $this->assertSame('', $mode->get_validation_error($mode->get_correct_response()));
    }

    public function test_work_for_an_answer_is_limited(): void {
        $right = $this->draw(self::RIGHT);
        $step = ['task' => 'both', 'structures' => [$right]];
        $mode = $this->make_mode([$step, $step]);
        // An impossible part next to the right one, in which all atoms look the same: layers that are bonded to the next ones.
        $answer = $right;
        [$layers, $width] = [20, 8];
        for ($atom = 0; $atom < $layers * $width; $atom++) {
            $answer['atoms'][] = ['id' => "s$atom", 'element' => 'S', 'x' => $atom, 'y' => 9];
            for ($other = 0; $other < $width && $atom >= $width; $other++) {
                $from = (intdiv($atom, $width) - 1) * $width + $other;
                $answer['bonds'][] = ['from' => "s$from", 'to' => "s$atom", 'order' => 1];
            }
        }
        // Only the step with that drawing is lost.
        $this->assertSame([['unusable', 0.0], ['correct', 1.0]], $this->grade($mode, [$answer, $right]));
    }

    public function test_typical_mistakes(): void {
        $mode = $this->make_mode([
            ['task' => 'arrows', 'structures' => [$this->draw(self::RIGHT)], 'misconceptions' => [
                ['code' => 'WRONG_WAY', 'structure' => $this->draw([['from' => 'a3', 'to' => 'a1']]), 'feedback' => 'Turn it.'],
            ]],
            ['structures' => ['C[C@H](O)CC'], 'misconceptions' => [['code' => 'RETENTION', 'structure' => 'C[C@@H](O)CC']]],
        ]);
        $wrong = $this->draw([['from' => 'a3', 'to' => 'a1'], self::RIGHT[1]]);
        $this->assertSame([['m_WRONG_WAY', 0.5], ['m_RETENTION', 0.5]], $this->grade($mode, [$wrong, 'C[C@@H](O)CC']));
        $this->assertSame([['correct', 1.0], ['isomer', 0.0]], $this->grade($mode, [$this->draw(self::RIGHT), 'CCCCO']));
        $item = $mode->grade(['st_1' => json_encode($wrong)])->items['_step1'];
        $this->assertSame('Turn it.', $item->feedback);
        $this->assertSame('An arrow points the wrong way. Arrows start at the electrons.', $item->message);
        $outcome = $mode->get_outcomes()['_step2']['m_RETENTION'];
        $this->assertSame([0.5, 'Typical mistake: RETENTION'], [$outcome->fraction(), $outcome->description()]);
    }

    public function test_errors_are_carried_forward(): void {
        $steps = [
            ['structures' => ['CC(O)C'], 'reagents' => 'H3O^+'], ['structures' => ['CC(=O)C'], 'transform' => 'pcc'],
            ['structures' => ['CC(O)(C)C'], 'transform' => 'memgbr'],
        ];
        $mode = $this->make_mode($steps);
        $this->assertSame(1.0, $mode->grade($mode->get_correct_response())->fraction());
        $this->assertSame(
            [['isomer', 0.0], ['carried', 1.0], ['correct', 1.0]],
            $this->grade($mode, ['CCCO', 'CCC=O', 'CC(O)(C)C'])
        );
        $this->assertSame([['isomer', 0.0], ['carried', 1.0], ['isomer', 0.0]], $this->grade($mode, ['CCCO', 'CCC=O', 'CCCCO']));
        // Water may be drawn as well, the second error is carried on.
        $this->assertSame(
            [['isomer', 0.0], ['different', 0.0], ['carried', 1.0]],
            $this->grade($mode, ['CCCO', 'CC=O', 'CC(O)C'])
        );
        $this->assertSame([['blank', 0.0], ['isomer', 0.0], ['blank', 0.0]], $this->grade($mode, [null, 'CCC=O', null]));
        // Nothing reacts, so the answer has to be the right one.
        $this->assertSame('isomer', $this->grade($mode, ['CCOC', 'CCC=O', null])[1][0]);
        $mode = $this->make_mode($steps, ['cascadegrading' => false]);
        $this->assertSame('isomer', $this->grade($mode, ['CCCO', 'CCC=O', null])[1][0]);
    }

    public function test_errors_of_large_structures_are_not_carried_forward(): void {
        $mode = $this->make_mode([['structures' => ['CCO']], ['structures' => ['CC=O'], 'transform' => 'pcc']]);
        foreach ([59 => 'carried', 60 => 'different'] as $length => $code) {
            $chain = str_repeat('C', $length);
            $this->assertSame($code, $this->grade($mode, [$chain . 'O', substr($chain, 1) . 'C=O'])[1][0]);
        }
    }

    public function test_configuration_and_by_products_are_carried_forward(): void {
        $mode = $this->make_mode([
            ['structures' => ['C[C@@H](O)CC']], ['structures' => ['C[C@H](Br)CC'], 'transform' => 'pbr3'],
        ]);
        $this->assertSame([['enantiomer', 0.5], ['carried', 1.0]], $this->grade($mode, ['C[C@H](O)CC', 'C[C@@H](Br)CC']));
        $this->assertSame([['enantiomer', 0.5], ['carried', 1.0]], $this->grade($mode, ['C[C@H](O)CC', 'C[C@@H](Br)CC.O']));
        $this->assertSame(0.5, $this->grade($mode, ['C[C@H](O)CCC', 'C[C@H](Br)CCC'])[1][1]);
    }

    public function test_resonance(): void {
        $step = ['structures' => ['CC=C[CH2+]']];
        $this->assertSame([['isomer', 0.0]], $this->grade($this->make_mode([$step]), ['C[CH+]C=C']));
        $mode = $this->make_mode([$step + ['resonance' => true]]);
        $this->assertSame([['correct', 1.0]], $this->grade($mode, ['C[CH+]C=C']));
        $this->assertSame([['different', 0.0]], $this->grade($mode, ['CC[CH+]C']));
        $this->assertSame([['isomer', 0.0]], $this->grade($mode, ['CC(=C)[CH2+]']));
    }

    public function test_definitions(): void {
        $starter = definition::mechanism_starter();
        $this->assertSame([], $starter->errors);
        $this->assertSame(1.0, $starter->make_mode(new settings())->grade(
            $starter->make_mode(new settings())->get_correct_response()
        )->fraction());
        $arrows = $this->draw(self::RIGHT);
        $wrong = [
            5, [], [5], ['x' => []], [['structures' => ['C'], 'smiles' => 'C']], [['structures' => ['C'], 'task' => 'draw']],
            [['structures' => ['C'], 'resonance' => 1]], [['structures' => ['C'], 'name' => 5]], [['structures' => []]],
            [['structures' => ['C'], 'task' => 'arrows']],
            [['structures' => [$arrows], 'task' => 'arrows', 'initial_canvas' => $arrows]],
            [['structures' => [$this->draw([self::RIGHT[0]])], 'task' => 'arrows']],
            [['structures' => [$this->draw([['from' => 'a2', 'to' => 'a4']])], 'task' => 'both']],
            [['structures' => ['C'], 'initial_canvas' => 5]], [['structures' => ['CC=O'], 'transform' => 'pcc']],
            [['structures' => ['CCO']], ['structures' => ['CC=O'], 'transform' => 'magic']],
            [['structures' => ['CCO']], ['structures' => ['CC(=O)O'], 'transform' => 'pcc']],
            [['structures' => [$arrows], 'task' => 'arrows'], ['structures' => ['CC=O'], 'transform' => 'pcc']],
            [['structures' => ['C'], 'misconceptions' => 5]], [['structures' => ['C'], 'misconceptions' => [['code' => 'A']]]],
            [['structures' => ['C'], 'misconceptions' => [['code' => '1', 'structure' => 'C']]]],
            [['structures' => ['C'], 'misconceptions' => [['code' => 'A', 'structure' => 'C(']]]],
            [['structures' => ['C'], 'misconceptions' => [['code' => 'A', 'structure' => 'C'],
                ['code' => 'a', 'structure' => 'N']]]],
            array_fill(0, 11, ['structures' => ['C']]),
        ];
        foreach ($wrong as $steps) {
            $json = json_encode(['mode' => 'mechanism', 'steps' => $steps]);
            $this->assertCount(1, definition::from_json($json)->errors, $json);
        }
    }

    public function test_task_for_the_browser_holds_no_key(): void {
        $task = $this->make_mode([
            ['task' => 'arrows', 'structures' => [$this->draw(self::RIGHT)], 'weight' => 77, 'feedback' => 'secretfeedback',
                'misconceptions' => [['code' => 'SECRETCODE', 'structure' => $this->draw(self::RIGHT)]]],
            ['structures' => ['C[C@H](O)CF'], 'initial_canvas' => $this->draw(self::RIGHT)],
            ['structures' => ['CC(=O)CF'], 'transform' => 'pcc', 'reagents' => 'PCC in CH2Cl2'],
        ])->export_task();
        $known = ['name', 'reagents', 'field', 'id', 'initial', 'tools', 'width', 'height', 'warnvalence'];
        foreach ($task['parts'][0]['steps'] as $step) {
            $this->assertSame($known, array_keys($step));
        }
        foreach (['secret', '77', '\\"F\\"', '\\"arrows', '"pcc"', 'misconc'] as $key) {
            $this->assertStringNotContainsStringIgnoringCase($key, json_encode($task));
        }
    }
}
