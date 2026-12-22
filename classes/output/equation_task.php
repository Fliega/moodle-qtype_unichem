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
 * Template data of an equation with a field for each coefficient.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class equation_task extends part_view {
    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/equation_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        $sides = ['left' => [], 'right' => []];
        foreach ($this->task['terms'] as $term) {
            $side = $term['isleft'] ? 'left' : 'right';
            $species = formula::to_html($term['species']);
            $sides[$side][] = [
                'plus' => (bool)$sides[$side],
                'species' => $species,
                'input' => $this->export_input($term['field'], $this->task['id'])
                    + ['label' => get_string('coefficient' . $side, 'qtype_unichem', $species)],
            ];
        }
        $optional = array_map([formula::class, 'to_html'], $this->task['optional']);
        return $sides + [
            'arrow' => formula::to_html($this->task['arrow']),
            'smallest' => $this->task['smallest'],
            'optional' => $optional ? get_string('optionalspecies', 'qtype_unichem', implode(', ', $optional)) : '',
            'icon' => $this->export_icon($this->task['id'], $renderer),
        ];
    }
}
