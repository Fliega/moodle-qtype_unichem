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

use qtype_unichem\local\mode\question;

/**
 * Template data of a table with values, their diagrams, and questions about them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dataset_task extends part_view {
    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/dataset_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        $id = \html_writer::random_id('uch-dataset');
        $views = array_map(
            static fn(array $plot): array => plot::export_labelled($id . '-plot', $plot),
            $this->task['plots']
        );
        $choices = [];
        foreach ($views as $index => $view) {
            $choices[] = ['value' => $index, 'text' => $view['label'], 'config' => $view['config']];
        }
        return [
            'id' => $id,
            'name' => formula::to_html($this->task['name']),
            'columns' => array_map(self::format_column(...), $this->task['columns']),
            'rows' => array_map(static fn(array $row): array => ['values' => array_map(
                static fn(mixed $value): string => is_string($value) ? $value : question::format((float)$value, 6),
                $row
            )], $this->task['rows']),
            'isfolded' => $this->task['isfolded'] ?? false,
            'plot' => $views[0] ?? null,
            'haschoices' => count($views) > 1,
            'choices' => count($views) > 1 ? $choices : [],
            'questions' => $this->export_questions($this->task['questions'], $renderer),
        ];
    }

    /**
     * Heading of a column.
     *
     * @param array $column Column with a unit, and a text or the formula of a substance.
     * @return string HTML.
     */
    private static function format_column(array $column): string {
        $name = isset($column['formula']) ? '[' . formula::to_html($column['formula']) . ']' : s($column['text']);
        $unit = preg_replace('~\^(-?\d+)~', '<sup>$1</sup>', s($column['unit']));
        return $unit === '' ? $name : "$name ($unit)";
    }
}
