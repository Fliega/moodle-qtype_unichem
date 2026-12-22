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

/**
 * Template data of a complex and questions about it.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class complex_task extends part_view {
    #[\Override]
    public function get_template(): string {
        return 'qtype_unichem/complex_task';
    }

    #[\Override]
    public function export_for_template(\qtype_unichem_renderer $renderer): array {
        $id = \html_writer::random_id('uch-complex');
        $task = $this->task;
        $geometries = $task['geometry'] === null ? geometry::cases() : [geometry::from($task['geometry'])];
        $names = array_combine(
            array_column($geometries, 'value'),
            array_map(static fn(geometry $one): string => $one->get_name(), $geometries)
        );
        $choice = $task['geometryfield'] ? $this->export_select($task['geometryfield'], $task['id'], $names) : null;
        $current = geometry::tryFrom($task['geometry'] ?? $choice['value']);
        $known = $task['tokens'] ?: array_values(array_unique($task['given']));
        $texts = $known ? array_combine($known, array_map([complex_picture::class, 'get_label'], $known)) : [];
        $labels = array_map([geometry::class, 'get_site_label'], $current?->get_site_names() ?? []);
        $sites = [];
        foreach ($task['fields'] as $index => $field) {
            $sites[] = [
                'number' => $index + 1, 'sitename' => $labels[$index] ?? '',
                'select' => $this->export_select($field, $task['id'], $texts),
            ];
        }
        $tokens = $task['given'] ?: array_map(static fn(array $site): string => $site['select']['value'], $sites);
        $given = array_map(static fn(string $label, string $token): string => "$label: $texts[$token]", ...(
            $task['given'] ? [$labels, $task['given']] : [[], []]
        ));
        return [
            'id' => $id,
            'name' => formula::to_html($task['name']),
            'picture' => complex_picture::export($id . '-picture', $task['metal'], $geometries, $current, $known, $tokens),
            'given' => $given ? $current->get_name() . '; ' . implode(', ', $given) : '',
            'hassites' => (bool)$sites,
            'readonly' => $sites && $sites[0]['select']['readonly'],
            'tokens' => array_map(
                static fn(string $token): array => ['value' => $token, 'text' => $texts[$token]],
                $task['tokens']
            ),
            'geometry' => $choice,
            'sites' => $sites,
            'icon' => $sites ? $this->export_icon($task['id'], $renderer) : '',
            'questions' => $this->export_questions($task['questions'], $renderer),
            'hasquestions' => (bool)$task['questions'],
        ];
    }
}
