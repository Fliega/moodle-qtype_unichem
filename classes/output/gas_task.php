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

namespace qtype_unichem\output;

/**
 * Template data of changes of a gas.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gas_task extends part_view {
    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/gas_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        $id = \html_writer::random_id('uch-gas');
        $states = $steps = [];
        foreach ($this->task['states'] as $state) {
            $cells = [];
            foreach ($state['fields'] as $kind => $question) {
                $cells[] = [
                    'kind' => $kind,
                    'given' => $state['given'][$kind] ?? '',
                    'input' => $question === null ? null : $this->export_question($question, $renderer),
                ];
            }
            $states[] = ['number' => $state['number'], 'cells' => $cells];
        }
        foreach ($this->task['steps'] as $step) {
            $question = $step['question'];
            $steps[] = [
                'label' => $step['label'], 'text' => $step['text'], 'process' => $step['process'], 'kind' => $step['kind'],
                'select' => $question === null
                    ? null : $this->export_select($question['field'], $question['id'], $question['options']),
                'icon' => $question === null ? '' : $this->export_icon($question['id'], $renderer),
            ];
        }
        return [
            'id' => $id,
            'name' => formula::to_html($this->task['name']),
            'gas' => $this->task['gas'],
            'plot' => plot::export_labelled($id . '-plot', $this->task['plot']),
            'isopen' => $this->task['isopen'],
            'isclosed' => $this->task['isclosed'],
            'states' => $states,
            'steps' => $steps,
            'questions' => $this->export_questions($this->task['questions'], $renderer),
            'hasquestions' => (bool)$this->task['questions'],
        ];
    }
}
