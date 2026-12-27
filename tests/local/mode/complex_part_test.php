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

#[CoversClass(complex_part::class)]
#[CoversClass(complex_validator::class)]
#[CoversClass(inorganic_mode::class)]
/**
 * Tests for complexes to build and questions about them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\complex_part
 * @covers     \qtype_unichem\local\mode\complex_validator
 * @covers     \qtype_unichem\local\mode\inorganic_mode
 */
final class complex_part_test extends \basic_testcase {
    /** @var array A chiral complex with two chelates. */
    private const CIS = [
        'metal' => 'Co', 'geometry' => 'octahedral',
        'ligands' => ['Cl^-', 'NH3', ['name' => 'en', 'donors' => ['N', 'N']]],
        'positions' => [
            'top' => 'Cl^-', 'bottom' => 'en a', 'frontleft' => 'en a', 'frontright' => 'Cl^-', 'backright' => 'en b',
            'backleft' => 'en b',
        ],
        'ask' => ['point_group' => 1, 'chirality' => 1, 'isomers' => 1, 'isomer' => 1, 'structure' => 2],
    ];

    /**
     * Mode of a definition with a complex.
     *
     * @param array $complex Entry of the complex.
     * @param settings $settings Settings.
     * @return mode_base
     */
    private function make_mode(array $complex, settings $settings = new settings()): mode_base {
        $definition = definition::from_json(json_encode(['mode' => 'inorganic', 'complex' => $complex]));
        $this->assertSame([], $definition->errors);
        return $definition->make_mode($settings);
    }

    /**
     * Answer with a complex.
     *
     * @param string ...$tokens What sits at the positions.
     * @return array
     */
    private function build(string ...$tokens): array {
        return array_combine(array_map(static fn(int $index): string => 'cx_' . ($index + 1), array_keys($tokens)), $tokens);
    }

    public function test_starter(): void {
        $starter = definition::inorganic_starter();
        $this->assertSame([], $starter->errors);
        $mode = $starter->make_mode(new settings());
        $right = $mode->get_correct_response();
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame('', $mode->get_validation_error($right));
        $this->assertSame(array_keys($mode->grade([])->items), array_keys($mode->get_outcomes()));
        $this->assertNull($mode->summarise([]));
    }

    public function test_right_answers_are_calculated(): void {
        $mode = $this->make_mode(self::CIS);
        $right = $mode->get_correct_response();
        $questions = ['cx_isomer' => 'cis', 'cx_isomers' => '3', 'cx_chirality' => 'chiral', 'cx_group' => 'C2'];
        $this->assertSame($this->build(...array_values(self::CIS['positions'])) + $questions, $right);
        $this->assertSame(1.0, $mode->grade($right)->fraction());
        $this->assertSame(
            'top: Cl^-, bottom: en (a), front left: en (a), front right: Cl^-, back right: en (b), back left: en (b)',
            $mode->export_key()[0]['answer']
        );
    }

    public function test_results_of_the_complex(): void {
        $mode = $this->make_mode(self::CIS);
        $results = [
            // The same complex upside down, with other letters.
            [['en b', 'Cl^-', 'Cl^-', 'en b', 'en a', 'en a'], 1.0, 'correct'],
            [['Cl^-', 'en a', 'Cl^-', 'en a', 'en b', 'en b'], 0.5, 'enantiomer'],
            [['Cl^-', 'Cl^-', 'en a', 'en a', 'en b', 'en b'], 0.5, 'stereo'],
            [['Cl^-', 'NH3', 'Cl^-', 'NH3', 'en b', 'en b'], 0.0, 'ligands'],
            [['en a', 'en a', 'Cl^-', 'Cl^-', 'en b', 'en b'], 0.0, 'chelate'],
            [['Cl^-', 'en a', 'en a', 'Cl^-', 'en b', ''], 0.0, 'vacant'],
            [['Cl^-', 'en a', 'en a', 'Cl^-', 'en b', '<b>'], 0.0, 'vacant'],
            [['', '', '', '', '', 'x'], 0.0, 'blank'],
        ];
        foreach ($results as [$tokens, $fraction, $code]) {
            $response = $this->build(...$tokens);
            $item = $mode->grade($response)->items['_cx_structure'];
            $this->assertSame([$fraction, $code], [$item->fraction, $item->code], implode('|', $tokens));
            $this->assertSame($code !== 'blank', $item->answered);
            $this->assertNotSame('', $mode->get_validation_error($response));
            if ($item->answered) {
                $this->assertArrayHasKey($code, $mode->get_outcomes()['_cx_structure']);
            }
        }
        $mirror = $this->build('Cl^-', 'en a', 'Cl^-', 'en a', 'en b', 'en b');
        $relaxed = $this->make_mode(self::CIS, new settings(enforcestereo: false));
        $this->assertSame('correct', $relaxed->grade($mirror)->items['_cx_structure']->code);
    }

    public function test_answers_can_follow_from_the_own_isomer(): void {
        $trans = $this->build('Cl^-', 'Cl^-', 'en a', 'en a', 'en b', 'en b')
            + ['cx_isomer' => 'trans', 'cx_isomers' => '3', 'cx_chirality' => 'achiral', 'cx_group' => 'D4h'];
        $codes = static fn(mode_base $mode, array $response): array =>
            array_values(array_map(static fn(item_result $item): string => $item->code, $mode->grade($response)->items));
        $mode = $this->make_mode(self::CIS);
        $this->assertSame(['stereo', 'follows', 'correct', 'follows', 'incorrect'], $codes($mode, $trans));
        $strict = $this->make_mode(self::CIS, new settings(cascadegrading: false));
        $this->assertSame(['stereo', 'incorrect', 'correct', 'incorrect', 'incorrect'], $codes($strict, $trans));
        // Another complex is not enough.
        $simple = $this->build(...array_fill(0, 6, 'NH3')) + ['cx_group' => 'Oh', 'cx_isomers' => 'x'];
        $this->assertSame(['ligands', 'blank', 'unreadable', 'blank', 'incorrect'], $codes($mode, $simple));
        $this->assertStringContainsString('Number of stereoisomers', $mode->get_validation_error($simple));
    }

    public function test_geometry_can_be_open(): void {
        $complex = [
            'metal' => 'Pt', 'geometry' => 'square_planar', 'choose_geometry' => true, 'ligands' => ['NH3', 'Cl^-'],
            'positions' => ['frontleft' => 'NH3', 'frontright' => 'NH3', 'backright' => 'Cl^-', 'backleft' => 'Cl^-'],
        ];
        $mode = $this->make_mode($complex);
        $right = $mode->get_correct_response();
        $this->assertSame(['cx_geometry', 'cx_1', 'cx_2', 'cx_3', 'cx_4', 'cx_5', 'cx_6'], array_keys($mode->get_expected_data()));
        $this->assertSame([1.0, ''], [$mode->grade($right)->fraction(), $mode->get_validation_error($right)]);
        // What is left in the fields of a larger geometry does not count.
        $this->assertSame(1.0, $mode->grade(['cx_6' => 'NH3'] + $right)->fraction());
        $codes = [
            'geometry' => ['cx_geometry' => 'tetrahedral'] + $right, 'vacant' => ['cx_geometry' => 'square_planar'],
            'blank' => ['cx_geometry' => 'x'],
        ];
        foreach ($codes as $code => $response) {
            $this->assertSame($code, $mode->grade($response)->items['_cx_structure']->code);
        }
        $this->assertSame('geometry', $mode->grade(['cx_geometry' => ''] + $right)->items['_cx_structure']->code);
        $answer = $mode->grade($codes['geometry'])->items['_cx_structure']->answer;
        $this->assertStringStartsWith('tetrahedral; top: NH3, left: NH3', $answer);
        $task = json_encode($mode->export_task());
        $this->assertDoesNotMatchRegularExpression('~square|positions|weight~', $task);
    }

    public function test_a_shown_complex_and_the_browser(): void {
        $mode = $this->make_mode(['ask' => ['point_group' => 1]] + self::CIS);
        $task = $mode->export_task()['parts'][0];
        $this->assertSame(array_values(self::CIS['positions']), $task['given']);
        $this->assertSame([[], []], [$task['fields'], $task['tokens']]);
        $this->assertSame(['cx_group'], array_keys($mode->get_expected_data()));
        $task = $this->make_mode(['feedback' => 'secret'] + self::CIS)->export_task()['parts'][0];
        $this->assertSame([], $task['given']);
        $this->assertSame(['Cl^-', 'en a', 'en b', 'en c', 'NH3'], $task['tokens']);
        $this->assertDoesNotMatchRegularExpression('~secret|weight|positions~', json_encode($task));
    }

    /**
     * The list of ligands does not show which ones the author added as wrong choices at its end.
     */
    public function test_ligands_are_listed_by_text(): void {
        $ligands = ['NH3', ['name' => 'en', 'donors' => ['N', 'N']], 'Cl^-', 'OH2', 'Br^-'];
        $mode = $this->make_mode(['ligands' => $ligands] + self::CIS);
        $tokens = $mode->export_task()['parts'][0]['tokens'];
        $this->assertSame(['Br^-', 'Cl^-', 'en a', 'en b', 'en c', 'NH3', 'OH2'], $tokens);
        $this->assertEqualsWithDelta(1.0, $mode->grade($mode->get_correct_response())->fraction(), 1e-9);
    }

    public function test_definitions(): void {
        $en = self::CIS['ligands'][2];
        $wrong = [
            ['x' => 1], ['ask' => []], ['ask' => ['x' => 1]], ['ask' => ['structure' => -1]], ['name' => 5], ['feedback' => []],
            ['metal' => 'Xx'], ['metal' => 27], ['geometry' => 'cubic'], ['geometry' => null], ['geometry' => 'square_planar'],
            ['choose_geometry' => 1], ['ligands' => []], ['ligands' => 'NH3'], ['ligands' => ['Cl^-', 'Cl^-', $en]],
            ['ligands' => ['Cl^-']], ['ligands' => ['Cl^-', 'a b', $en]], ['positions' => null],
            ['positions' => array_values(self::CIS['positions'])],
            ['positions' => ['top' => 'NH3'] + self::CIS['positions'] + ['x' => 1]],
            ['positions' => ['top' => ['Cl^-']] + self::CIS['positions']],
            ['positions' => ['top' => 'en a', 'frontleft' => 'Cl^-'] + self::CIS['positions']],
            ['positions' => ['top' => 'NH3'] + self::CIS['positions']],
        ];
        foreach ($wrong as $change) {
            $data = ['mode' => 'inorganic', 'complex' => $change + self::CIS];
            $this->assertCount(1, definition::from_json(json_encode($data))->errors, json_encode($change));
        }
        $this->assertCount(1, definition::from_json('{"mode": "inorganic", "complex": 5}')->errors);
    }
}
