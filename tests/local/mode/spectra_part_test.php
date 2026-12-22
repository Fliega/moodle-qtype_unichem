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
use qtype_unichem\local\spectrum\spectrum_type;

#[CoversClass(spectra_part::class)]
#[CoversClass(spectrum::class)]
#[CoversClass(spectrum_validator::class)]
#[CoversClass(peak::class)]
#[CoversClass(spectroscopy_mode::class)]
/**
 * Tests for assigning spectra.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\mode\spectra_part
 * @covers     \qtype_unichem\local\mode\spectrum
 * @covers     \qtype_unichem\local\mode\spectrum_validator
 * @covers     \qtype_unichem\local\mode\peak
 * @covers     \qtype_unichem\local\mode\spectroscopy_mode
 */
final class spectra_part_test extends \basic_testcase {
    /**
     * Mode of a definition with spectra.
     *
     * @param array $spectra Spectra.
     * @param array $more Other entries of the definition.
     * @return mode_base
     */
    private function make_mode(array $spectra, array $more = []): mode_base {
        $definition = definition::from_json(json_encode(['mode' => 'spectroscopy', 'spectra' => $spectra] + $more));
        $this->assertSame([], $definition->errors);
        return $definition->make_mode(new settings());
    }

    public function test_starter(): void {
        $starter = definition::spectroscopy_starter();
        $this->assertSame([], $starter->errors);
        $mode = $starter->make_mode(new settings());
        // The peaks get their letters from left to right.
        $this->assertSame(['pk1_p1' => 'C2', 'pk1_p2' => 'C6', 'pk1_p3' => 'C1'], $mode->get_correct_response());
        $this->assertSame(array_keys($mode->get_expected_data()), array_keys($mode->get_correct_response()));
        $this->assertSame(1.0, $mode->grade($mode->get_correct_response())->fraction());
        $this->assertSame('1H NMR, peak A at 4.12 ppm', $mode->export_key()[0]['label']);
        $this->assertSame(array_keys($mode->grade([])->items), array_keys($mode->get_outcomes()));
    }

    public function test_results(): void {
        $mode = $this->make_mode([
            ['type' => '13C_NMR', 'structure' => 'Cc1ccccc1', 'peaks' => [
                ['peak_id' => 'a', 'position' => 129.1, 'atoms' => [3, 4], 'weight' => 2, 'feedback' => 'Overlap.'],
            ]],
            ['type' => 'IR', 'structure' => 'CC(=O)C', 'peaks' => [['peak_id' => 'a', 'position' => 1715, 'atoms' => [2, 3]]]],
            ['type' => 'MS', 'structure' => 'CC(=O)C', 'peaks' => [['peak_id' => 'a', 'position' => 43, 'atoms' => [1, 2, 3]]]],
        ]);
        $expected = [
            ['pk1_a', 'C7, C6', 1.0, 'correct'], ['pk1_a', 'C3', 0.5, 'partial'], ['pk1_a', 'C1', 0.0, 'atoms'],
            ['pk1_a', 'O1', 0.0, 'noatoms'], ['pk2_a', 'O3-C2', 1.0, 'correct'], ['pk2_a', 'O3', 0.0, 'atoms'],
            ['pk3_a', '2 3 4', 1.0, 'correct'], ['pk3_a', '1 3 4', 0.0, 'atoms'],
        ];
        foreach ($expected as [$field, $answer, $fraction, $code]) {
            $item = $mode->grade([$field => $answer])->items["_$field"];
            $this->assertSame([$fraction, $code, true], [$item->fraction, $item->code, $item->answered], "$field $answer");
            $this->assertArrayHasKey($code, $mode->get_outcomes()["_$field"]);
        }
        $this->assertSame(0.25, $mode->grade(['pk1_a' => '3'])->fraction());
        $this->assertSame('Overlap.', $mode->get_feedback()['_pk1_a']);
        $summary = 'IR, peak A at 1715 ' . spectrum_type::INFRARED->get_unit() . ': C2, O3';
        $this->assertSame($summary, $mode->summarise(['pk2_a' => 'C2, O3']));
        $this->assertStringContainsString('all fields', $mode->get_validation_error(['pk2_a' => '2']));
        $this->assertStringContainsString('peak A at m/z 43', $mode->get_validation_error(['pk3_a' => 'C9']));
        $this->assertSame('', $mode->get_validation_error($mode->get_correct_response()));
    }

    public function test_structure_to_find(): void {
        $spectrum = ['type' => 'MS', 'peaks' => [['peak_id' => 'm', 'position' => 74]]];
        $mode = $this->make_mode([$spectrum], [
            'drawing' => ['structures' => ['CCOCC']], 'ice_table_cells' => [['cell_id' => 'x', 'label' => 'x', 'expected' => '0']],
        ]);
        $this->assertSame(['c_x', 'answer'], array_keys($mode->get_expected_data()));
        $this->assertSame(1.0, $mode->grade($mode->get_correct_response())->fraction());
        // A structure next to the spectrum must not be the one to find.
        $data = ['mode' => 'spectroscopy', 'spectra' => [$spectrum + ['structure' => 'C(C)OCC']]];
        $data['drawing'] = ['structures' => ['CCOCC']];
        $this->assertCount(1, definition::from_json(json_encode($data))->errors);
        $this->assertCount(1, definition::from_json(json_encode(['mode' => 'spectroscopy', 'spectra' => [$spectrum]]))->errors);
    }

    public function test_definitions(): void {
        $peak = ['peak_id' => 'a', 'position' => 2.1, 'atoms' => [1]];
        $valid = ['type' => '1H_NMR', 'structure' => 'CC(=O)CO', 'peaks' => [$peak]];
        $this->make_mode([$valid]);
        $this->make_mode([['peaks' => [['multiplicity' => 'dd', 'j_hz' => [10, 2.5]] + $peak]] + $valid]);
        $wrong = [
            5, ['type' => 'UV'], ['smiles' => 'C'], ['name' => 5], ['frequency_mhz' => '400'], ['frequency_mhz' => 0],
            ['structure' => 'C('], ['structure' => str_repeat('C', 61)], ['trace' => 'x'], ['peaks' => []], ['peaks' => 5],
            ['peaks' => [$peak, ['peak_id' => 'A'] + $peak]], ['peaks' => array_fill(0, 61, $peak)], ['structure' => null],
        ];
        $wrongpeaks = [
            5, ['peak_id' => '1'], ['peak_id' => str_repeat('a', 21)], ['ppm' => 2], ['position' => '2.1'], ['position' => 900],
            ['multiplicity' => 'x'], ['multiplicity' => 5], ['multiplicity' => 't', 'j_hz' => [7, 2]], ['j_hz' => 'x'],
            ['integration' => -1], ['intensity' => 101], ['weight' => 'x'], ['feedback' => 5], ['atoms' => []],
            ['atoms' => ['1']], ['atoms' => [9]], ['atoms' => [2]], ['atoms' => 1],
        ];
        foreach ($wrongpeaks as $change) {
            $wrong[] = ['peaks' => [is_array($change) ? $change + $peak : $change]];
        }
        $wrong[] = ['type' => '13C_NMR', 'peaks' => [['atoms' => [3]] + $peak]];
        $wrong[] = ['type' => '13C_NMR', 'peaks' => [['multiplicity' => 't'] + $peak]];
        foreach ($wrong as $change) {
            $data = ['mode' => 'spectroscopy', 'spectra' => [is_array($change) ? $change + $valid : $change]];
            $this->assertCount(1, definition::from_json(json_encode($data))->errors, json_encode($change));
        }
        foreach ([5, [], ['a' => $valid], array_fill(0, 7, $valid)] as $spectra) {
            $data = ['mode' => 'spectroscopy', 'spectra' => $spectra];
            $this->assertCount(1, definition::from_json(json_encode($data))->errors);
        }
    }

    public function test_pictures(): void {
        $trace = ['from' => 500, 'to' => 4000, 'values' => '900 100 900'];
        $spectra = $this->make_mode([
            ['type' => '1H_NMR', 'structure' => 'CC', 'peaks' => [
                ['peak_id' => 'a', 'position' => 12.5, 'atoms' => [1]],
                ['peak_id' => 'b', 'position' => 1, 'multiplicity' => 'br s'],
            ]],
            ['type' => 'IR', 'trace' => $trace],
            ['type' => 'MS', 'peaks' => [['peak_id' => 'a', 'position' => 100]]],
        ])->export_task()['parts'][0]['spectra'];
        $this->assertSame(['lines', 'trace', 'sticks'], array_column(array_column($spectra, 'plot'), 'kind'));
        $this->assertSame([[13.0, 0.0], [4000.0, 500.0], [0.0, 108.0]], array_column(array_column($spectra, 'plot'), 'axis'));
        $this->assertSame(['A', ''], array_column($spectra[0]['peaks'], 'letter'));
    }

    public function test_task_for_the_browser_holds_no_key(): void {
        $task = $this->make_mode([[
            'type' => '1H_NMR', 'structure' => 'CCO',
            'peaks' => [['peak_id' => 'a', 'position' => 3.7, 'atoms' => [2], 'weight' => 77, 'feedback' => 'secretfeedback']],
        ]])->export_task()['parts'][0];
        $this->assertSame(['type', 'spectra'], array_keys($task));
        $known = ['letter', 'x', 'position', 'multiplicity', 'integration', 'intensity', 'field', 'id', 'label'];
        $this->assertSame($known, array_keys($task['spectra'][0]['peaks'][0]));
        $this->assertDoesNotMatchRegularExpression('~secret|77|"atoms":\[2~', json_encode($task));
    }
}
