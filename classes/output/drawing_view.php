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

use qtype_unichem\local\mode\step;
use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\molecule_exception;

/**
 * Template data of a part with drawing areas.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class drawing_view extends part_view {
    /**
     * Data of one drawing.
     *
     * @param array $task Task from the mode, without the key.
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @return array
     */
    protected function export_drawing(array $task, \qtype_unichem_renderer $renderer): array {
        $input = $this->export_input($task['field'], $task['id']);
        $value = $input['value'];
        $shown = $value === '' ? $task['initial'] : $value;
        $tools = $task['tools'] ?? step::STRUCTURE;
        $label = match (true) {
            $input['readonly'] => get_string('structureshown', 'qtype_unichem', self::get_formula($shown)),
            $tools === step::ARROWS => get_string('arrowarea', 'qtype_unichem'),
            default => get_string('drawingarea', 'qtype_unichem'),
        };
        return [
            'name' => formula::to_html($task['name']),
            'reagents' => formula::to_html($task['reagents'] ?? ''),
            'icon' => $this->export_icon($task['id'], $renderer),
            'stateclass' => $input['stateclass'],
            'canvas' => canvas::export(
                $input['id'],
                $label,
                $value,
                $task['width'],
                $task['height'],
                $input['name'],
                $input['readonly'],
                $task['warnvalence'],
                $task['initial'],
                $tools
            ),
        ];
    }

    /**
     * Molecular formula of a drawing.
     *
     * @param string $json Drawing as JSON.
     * @return string A dash if there is no molecule.
     */
    private static function get_formula(string $json): string {
        try {
            return drawing::from_json($json)->to_molecule(false)->get_formula() ?: "\u{2013}";
        } catch (molecule_exception $e) {
            return "\u{2013}";
        }
    }
}
