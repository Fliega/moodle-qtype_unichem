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
 * Template data of a Lewis structure in tables: one for the bonds and one for the atoms.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lewis_task extends part_view {
    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/lewis_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        $bonds = $atoms = [];
        foreach ($this->task['bonds'] as $bond) {
            $bonds[] = ['name' => $bond['name'], 'order' => $this->export_value($bond['order'], 'bondorder', $bond['name'])];
        }
        foreach ($this->task['atoms'] as $atom) {
            $atoms[] = [
                'name' => $atom['name'],
                'hydrogens' => $atom['hydrogens'],
                'electrons' => $this->export_value($atom['electrons'], 'nonbonding', $atom['name']),
                'charge' => $atom['charge'] ? $this->export_value($atom['charge'], 'formalcharge', $atom['name']) : null,
            ];
        }
        $electrons = $this->task['electrons'];
        $asksstructure = isset($atoms[0]['electrons']['input']);
        return [
            'name' => formula::to_html($this->task['name']),
            'electrons' => $electrons ? $this->export_input($electrons['field'], $electrons['id']) : null,
            'electronsicon' => $electrons ? $this->export_icon($electrons['id'], $renderer) : '',
            'hasbonds' => (bool)$bonds,
            'bonds' => $bonds,
            'hasatoms' => (bool)$atoms,
            'hashydrogens' => array_sum(array_column($atoms, 'hydrogens')) > 0,
            'hascharges' => (bool)array_filter(array_column($atoms, 'charge')),
            'atoms' => $atoms,
            'asksstructure' => $asksstructure,
            'structureicon' => $asksstructure ? $this->export_icon($this->task['atoms'][0]['electrons']['id'], $renderer) : '',
            'chargesicon' => isset($atoms[0]['charge'])
                ? $this->export_icon($this->task['atoms'][0]['charge']['id'], $renderer) : '',
        ];
    }

    /**
     * Data of a given value or a field.
     *
     * @param array $value Value from the mode.
     * @param string $heading Language string of the column.
     * @param string $name Atom or bond.
     * @return array
     */
    private function export_value(array $value, string $heading, string $name): array {
        if (isset($value['given'])) {
            return ['given' => $value['given']];
        }
        $label = get_string('fieldlabel', 'qtype_unichem', ['field' => get_string($heading, 'qtype_unichem'), 'name' => $name]);
        return ['input' => $this->export_input($value['field'], $value['id']) + ['label' => $label]];
    }
}
