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
 * Template data of a titration curve and its points.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class titration_task extends part_view {
    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/titration_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        $id = \html_writer::random_id('uch-titration');
        $unit = $this->task['unit'];
        $valuename = plot::get_value_name($unit);
        $columns = ['volume' => ['mL', get_string('volume', 'qtype_unichem')], 'value' => [$unit, $valuename]];
        $points = [];
        foreach ($this->task['points'] as $index => $point) {
            $data = [
                'number' => $index + 1, 'label' => $point['label'], 'given' => $point['given'],
                'icon' => $this->export_icon($point['id'], $renderer),
            ];
            foreach ($columns as $kind => $texts) {
                $data[$kind] = isset($point['fields'][$kind]) ? $this->export_input($point['fields'][$kind], $point['id']) + [
                    'label' => get_string('fieldlabel', 'qtype_unichem', ['field' => $point['label'], 'name' => $texts[1]]),
                    'unit' => $texts[0] === 'pH' ? '' : $texts[0],
                    'needsunit' => false,
                    'icon' => '',
                ] : null;
            }
            $points[] = $data;
        }
        return [
            'id' => $id,
            'name' => formula::to_html($this->task['name']),
            'plot' => plot::export_titration($id . '-plot', $this->task['plot'], $unit),
            'valuename' => $valuename,
            'hasrows' => (bool)$this->task['rows'],
            'rows' => array_map(static fn(array $row): array => [
                'volume' => (string)round($row[0], 2), 'value' => sprintf('%.2F', $row[1]),
            ], $this->task['rows']),
            'points' => $points,
        ];
    }
}
