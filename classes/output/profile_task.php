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
 * Template data of an energy profile.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class profile_task extends part_view {
    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/profile_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        $id = \html_writer::random_id('uch-profile');
        $points = [];
        foreach ($this->task['points'] as $index => $point) {
            $question = $point['question'];
            $points[] = [
                'number' => $index + 1,
                'label' => formula::to_html($point['label']),
                'istransition' => $point['transition'],
                'given' => $point['given'],
                'unit' => $this->task['unit'],
                'input' => $question === null ? null : $this->export_question($question, $renderer),
            ];
        }
        return [
            'id' => $id,
            'name' => formula::to_html($this->task['name']),
            'plot' => plot::export_labelled($id . '-plot', $this->task['plot']),
            'ylabel' => $this->task['plot']['ylabel'],
            'isopen' => (bool)array_filter(array_column($this->task['points'], 'question')),
            'points' => $points,
            'questions' => $this->export_questions($this->task['questions'], $renderer),
            'hasquestions' => (bool)$this->task['questions'],
        ];
    }
}
