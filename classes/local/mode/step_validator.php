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

use qtype_unichem\local\molecule\arrow_graph;
use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\electrons;
use qtype_unichem\local\molecule\molecule_exception;
use qtype_unichem\local\molecule\reagent;

/**
 * Checks a step of a mechanism or a synthesis in a definition.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class step_validator {
    /** @var string[] Allowed keys in the definition. */
    private const KEYS = [
        'name', 'reagents', 'task', 'structures', 'initial_canvas', 'resonance', 'transform',
        'weight', 'feedback', 'misconceptions',
    ];

    /** @var string[] What students can do in a step. */
    private const TASKS = [step::ARROWS, step::STRUCTURE, step::BOTH];

    /**
     * Check a step.
     *
     * @param mixed $data Entry.
     * @param array|null $before Entry of the step before if it is valid.
     * @return string Problem; empty if there is none.
     */
    public static function validate(mixed $data, ?array $before): string {
        if (!is_array($data) || array_diff(array_keys($data), self::KEYS)) {
            return get_string('errorstepkeys', 'qtype_unichem', implode(', ', self::KEYS));
        }
        if (!self::has_valid_values($data)) {
            return get_string('errorstepvalues', 'qtype_unichem', implode(', ', self::TASKS));
        }
        return structure_judge::validate_list($data['structures'] ?? null)
            ?: structure_judge::validate_misconceptions($data['misconceptions'] ?? [])
            ?: self::validate_initial($data)
            ?: (($data['task'] ?? step::STRUCTURE) === step::STRUCTURE ? '' : self::validate_arrows($data))
            ?: (isset($data['transform']) ? self::validate_transform($data, $before) : '');
    }

    /**
     * Whether texts, numbers and switches are valid.
     *
     * @param array $data Entry.
     * @return bool
     */
    private static function has_valid_values(array $data): bool {
        foreach (['name', 'reagents', 'feedback'] as $name) {
            if (!part_base::is_text($data[$name] ?? '')) {
                return false;
            }
        }
        return in_array($data['task'] ?? step::STRUCTURE, self::TASKS, true) && part_base::is_weight($data['weight'] ?? 1)
            && is_bool($data['resonance'] ?? false);
    }

    /**
     * Check the drawing that students start with.
     *
     * @param array $data Entry.
     * @return string Problem; empty if there is none.
     */
    private static function validate_initial(array $data): string {
        if (!isset($data['initial_canvas'])) {
            return '';
        }
        if (($data['task'] ?? '') === step::ARROWS) {
            return get_string('errorstepinitial', 'qtype_unichem');
        }
        try {
            drawing::from_data($data['initial_canvas'])->to_molecule(false);
        } catch (molecule_exception $e) {
            return get_string('errordrawinginitial', 'qtype_unichem', $e->getMessage());
        }
        return '';
    }

    /**
     * Check the right arrows.
     *
     * @param array $data Entry with valid structures.
     * @return string Problem; empty if there is none.
     */
    private static function validate_arrows(array $data): string {
        try {
            foreach ($data['structures'] as $index => $structure) {
                $drawing = structure_judge::read_drawing($structure);
                $problem = $drawing->arrows ? electrons::check_arrows($drawing) : 'missing';
                if ($problem !== null) {
                    return get_string('errorarrows' . $problem, 'qtype_unichem', $index + 1);
                }
                $graph = new arrow_graph($drawing);
                if ($graph->count_common($graph) !== count($drawing->arrows)) {
                    return get_string('errormoleculedrawing', 'qtype_unichem');
                }
            }
        } catch (molecule_exception $e) {
            return $e->getMessage();
        }
        return '';
    }

    /**
     * Check that the reaction turns the right structure of the step before into the one of this step.
     *
     * @param array $data Entry with valid structures.
     * @param array|null $before Entry of the step before if it is valid.
     * @return string Problem; empty if there is none.
     */
    private static function validate_transform(array $data, ?array $before): string {
        if (!in_array($data['transform'], reagent::get_names(), true)) {
            return get_string('errorsteptransform', 'qtype_unichem', implode(', ', reagent::get_names()));
        }
        $tasks = [$data['task'] ?? step::STRUCTURE, $before['task'] ?? step::STRUCTURE];
        if ($before === null || in_array(step::ARROWS, $tasks, true) || $tasks[0] === step::BOTH) {
            return get_string('errorsteptransformplace', 'qtype_unichem');
        }
        try {
            $verdict = step::compare_product(
                $data['transform'],
                structure_judge::read_molecule($before['structures'][0]),
                structure_judge::read_molecule($data['structures'][0]),
                new settings()
            );
        } catch (molecule_exception $e) {
            return $e->getMessage();
        }
        return $verdict?->fraction() ? '' : get_string('errorsteptransformproduct', 'qtype_unichem', $data['transform']);
    }
}
