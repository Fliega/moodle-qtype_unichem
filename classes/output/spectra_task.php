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

/**
 * Template data of spectra with their peaks.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class spectra_task extends part_view {
    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/spectra_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        return ['spectra' => array_map(
            fn(array $spectrum): array => $this->export_spectrum($spectrum, $renderer),
            $this->task['spectra']
        )];
    }

    /**
     * Data of one spectrum.
     *
     * @param array $spectrum Spectrum from the mode, without the key.
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @return array
     */
    private function export_spectrum(array $spectrum, \qtype_unichem_renderer $renderer): array {
        $id = \html_writer::random_id('uch-spectrum');
        $rows = array_map(fn(array $peak): array => $this->export_peak($peak, $renderer), $spectrum['peaks']);
        $canvas = $spectrum['structure'] === '' ? null : canvas::export(
            $id . '-structure',
            get_string('numberedstructure', 'qtype_unichem'),
            $spectrum['structure'],
            $spectrum['width'],
            $spectrum['height'],
            null,
            true,
            false,
            '',
            step::STRUCTURE,
            true
        );
        $ylabel = match ($spectrum['plot']['kind']) {
            'bands' => get_string('transmittance', 'qtype_unichem'),
            'sticks' => get_string('relativeintensity', 'qtype_unichem'),
            default => '',
        };
        return [
            'id' => $id,
            'title' => $spectrum['title'],
            'name' => formula::to_html($spectrum['name']),
            'formula' => formula::to_html($spectrum['formula']),
            'help' => $spectrum['help'],
            'unit' => $spectrum['unit'],
            'plot' => plot::export(
                $id . '-plot',
                get_string('spectrumshown', 'qtype_unichem', $spectrum['title']),
                $spectrum['plot'],
                $spectrum['unit'],
                $ylabel
            ),
            'canvas' => $canvas,
            'haspeaks' => (bool)$rows,
            'hasfields' => $spectrum['help'] !== '',
            'hasmultiplicity' => (bool)array_filter(array_column($rows, 'multiplicity')),
            'hasintegration' => (bool)array_filter(array_column($rows, 'integration')),
            'hasintensity' => (bool)array_filter(array_column($rows, 'intensity')),
            'peaks' => $rows,
        ];
    }

    /**
     * Data of one peak.
     *
     * @param array $peak Peak from the mode.
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @return array
     */
    private function export_peak(array $peak, \qtype_unichem_renderer $renderer): array {
        $data = array_intersect_key($peak, array_flip(['letter', 'position', 'multiplicity', 'integration', 'intensity']));
        if (!isset($peak['field'])) {
            return $data + ['input' => null];
        }
        return $data + ['input' => $this->export_input($peak['field'], $peak['id']) + [
            'label' => get_string('atomsof', 'qtype_unichem', $peak['label']),
            'icon' => $this->export_icon($peak['id'], $renderer),
        ]];
    }
}
