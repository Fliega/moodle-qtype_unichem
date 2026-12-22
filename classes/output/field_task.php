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

use qtype_unichem\local\complex\geometry;
use qtype_unichem\local\mode\field_part;

/**
 * Template data of a crystal field diagram and questions about it.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class field_task extends part_view {
    /** @var array<string, string> Indexes of the orbitals as HTML. */
    private const ORBITALS = [
        'xy' => 'xy', 'xz' => 'xz', 'yz' => 'yz', 'z2' => 'z²', 'x2y2' => "x²\u{2212}y²",
    ];

    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/field_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        $task = $this->task;
        $levels = [];
        foreach (array_reverse($task['levels']) as $level) {
            $orbitals = [];
            foreach ($level['fields'] as $orbital => $field) {
                $orbitals[] = [
                    'orbital' => 'd<sub>' . self::ORBITALS[$orbital] . '</sub>',
                    'select' => $this->export_select($field, $task['id'], field_part::CONTENTS, 'emptyorbital'),
                ];
            }
            $levels[] = ['name' => self::format_level($level['name']), 'label' => $level['name'], 'orbitals' => $orbitals];
        }
        return [
            'name' => formula::to_html($task['name']),
            'geometry' => geometry::from($task['geometry'])->get_name(),
            'haslevels' => (bool)$levels,
            'levels' => $levels,
            'icon' => $levels ? $this->export_icon($task['id'], $renderer) : '',
            'questions' => $this->export_questions($task['questions'], $renderer),
            'hasquestions' => (bool)$task['questions'],
        ];
    }

    /**
     * Name of a level with its index.
     *
     * @param string $level Name such as t2g or e'.
     * @return string HTML.
     */
    private static function format_level(string $level): string {
        [, $letter, $index, $primes] = [...preg_match("~^([a-z])([0-9gu]*)('*)$~", $level, $match) ? $match : ['', $level, '', '']];
        return $letter . str_replace("'", "\u{2032}", $primes) . ($index === '' ? '' : "<sub>$index</sub>");
    }
}
