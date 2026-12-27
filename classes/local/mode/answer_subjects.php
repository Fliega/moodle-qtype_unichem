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

namespace qtype_unichem\local\mode;

/**
 * What each answer field of a task asks about, for example a species of an equation or an atom of a Lewis structure.
 *
 * Many fields have a number instead of a name. If an author changes the order, the same field asks about something else.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class answer_subjects {
    /**
     * Whether something that both tasks ask about has another field in the second one.
     *
     * New names, corrected values and other settings do not count.
     *
     * @param mode_base $old Task.
     * @param mode_base $new Later version of the task.
     * @return bool
     */
    public static function have_moved(mode_base $old, mode_base $new): bool {
        [$oldtask, $newtask] = [$old->export_task(), $new->export_task()];
        [$before, $after] = [self::read($oldtask), self::read($newtask)];
        foreach (array_diff_assoc($before, $after) as $subject) {
            // It left its field. If it turns up at a field that had something else before, it was moved.
            if (array_diff(array_keys($after, $subject, true), array_keys($before, $subject, true))) {
                return true;
            }
        }
        return self::read_numbering($oldtask) !== self::read_numbering($newtask);
    }

    /**
     * Collect the subjects of the fields.
     *
     * @param array $node Task for the template, or a part of it.
     * @param string $subject Subject of the element around it.
     * @return string[] Subjects by field name.
     */
    private static function read(array $node, string $subject = ''): array {
        foreach (['species', 'position', 'label', 'name'] as $key) {
            if (is_string($node[$key] ?? null) && $node[$key] !== '') {
                $subject = $node[$key];
                break;
            }
        }
        if (isset($node['electrons']['field']) || isset($node['charge']['field']) || isset($node['order']['field'])) {
            // The names of atoms and bonds contain the numbers of the atoms, which say nothing about them.
            $subject = preg_replace('/\d+/', '', $subject) . ' ' . ($node['hydrogens'] ?? '');
        } else {
            $subject = preg_replace('/^\D+ \d+: /u', '', $subject);
        }
        $subjects = is_string($node['field'] ?? null) ? [$node['field'] => $subject] : [];
        foreach ($node as $child) {
            $subjects += is_array($child) ? self::read($child, $subject) : [];
        }
        return $subjects;
    }

    /**
     * The numbers of the atoms with which peaks are assigned.
     *
     * @param array $task Task for the template.
     * @return array[] Elements and bonds of the structure of each spectrum with peaks to assign.
     */
    private static function read_numbering(array $task): array {
        $numbering = [];
        foreach ($task['parts'] ?? [] as $part) {
            foreach ($part['spectra'] ?? [] as $spectrum) {
                if (!array_filter(array_column($spectrum['peaks'], 'field'))) {
                    continue;
                }
                $structure = json_decode($spectrum['structure'], true) ?? [];
                $bonds = array_map(static function (array $bond): string {
                    $atoms = [$bond['from'], $bond['to']];
                    sort($atoms, SORT_NATURAL);
                    return implode('-', $atoms);
                }, $structure['bonds'] ?? []);
                sort($bonds);
                $numbering[] = [array_column($structure['atoms'] ?? [], 'element'), $bonds];
            }
        }
        return $numbering;
    }
}
