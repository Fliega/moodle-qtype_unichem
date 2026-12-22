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

use qtype_unichem\local\mode\result;

/**
 * Template data of a table with single results below it.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quantity_task {
    /**
     * Constructor.
     *
     * @param array $task Task from the mode, without the key.
     * @param \question_attempt $qa Question attempt.
     * @param bool $readonly Whether the fields are locked.
     * @param result|null $result Result, if students may see which answers are right.
     */
    public function __construct(
        /** @var array Task from the mode. */
        private readonly array $task,
        /** @var \question_attempt Question attempt. */
        private readonly \question_attempt $qa,
        /** @var bool Whether the fields are locked. */
        private readonly bool $readonly,
        /** @var result|null Result, if it may be shown. */
        private readonly ?result $result,
    ) {
    }

    /**
     * Data for the template.
     *
     * @param \qtype_renderer $renderer Renderer.
     * @return array
     */
    public function export_for_template(\qtype_renderer $renderer): array {
        $table = [];
        $columns = [];
        $singles = [];
        foreach ($this->task['cells'] as $cell) {
            $data = $this->export_cell($cell, $renderer);
            if ($cell['row'] === '') {
                $singles[] = $data;
                continue;
            }
            $columns[$cell['column']] = true;
            $table[$cell['row']][$cell['column']] = $data;
        }
        // Array keys that look like numbers become integers.
        $columns = array_map('strval', array_keys($columns));
        $rows = [];
        foreach ($table as $name => $cells) {
            $rows[] = [
                'label' => formula::to_html((string)$name),
                'cells' => array_map(static fn(string $column): array => $cells[$column] ?? ['empty' => true], $columns),
            ];
        }
        return [
            'reaction' => formula::to_html($this->task['reaction']),
            'hastable' => (bool)$rows,
            'columns' => array_map(static fn(string $column): array => ['label' => formula::to_html($column)], $columns),
            'rows' => $rows,
            'hassingles' => (bool)$singles,
            'singles' => $singles,
        ];
    }

    /**
     * Data of one cell.
     *
     * @param array $cell Cell from the mode.
     * @param \qtype_renderer $renderer Renderer.
     * @return array
     */
    private function export_cell(array $cell, \qtype_renderer $renderer): array {
        $data = ['label' => formula::to_html($cell['label'])];
        if (isset($cell['given'])) {
            return $data + ['given' => formula::to_html($cell['given'])];
        }
        $name = $this->qa->get_qt_field_name($cell['field']);
        $data['input'] = [
            'name' => $name,
            'id' => $name . '_id',
            'value' => (string)$this->qa->get_last_qt_var($cell['field'], ''),
            'readonly' => $this->readonly,
            'unit' => $cell['unit'],
            'needsunit' => $cell['needsunit'],
        ];
        $item = $this->result?->items[$cell['id']] ?? null;
        if ($item !== null) {
            $data['input']['stateclass'] = \question_state::graded_state_for_fraction($item->fraction)->get_feedback_class();
            $data['input']['icon'] = $renderer->feedback_icon($item->fraction);
        }
        return $data;
    }
}
