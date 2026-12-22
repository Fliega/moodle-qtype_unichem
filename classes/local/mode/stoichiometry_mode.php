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

use qtype_unichem\local\quantity\outcome;
use qtype_unichem\local\quantity\quantity;
use qtype_unichem\local\quantity\unit_converter;

/**
 * ICE tables and calculations with units.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class stoichiometry_mode extends mode_base {
    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['mode', 'subtype', 'reaction_display', 'given_params', 'ice_table_cells'];

    /** @var int Largest number of cells. */
    private const MAX_CELLS = 100;

    #[\Override]
    public static function validate(array $definition): array {
        $errors = [];
        $unknown = array_diff(array_keys($definition), self::KEYS);
        if ($unknown) {
            $errors[] = get_string('errorkeys', 'qtype_unichem', implode(', ', $unknown));
        }
        if (!is_string($definition['reaction_display'] ?? '') || !is_string($definition['subtype'] ?? '')) {
            $errors[] = get_string('errorreaction', 'qtype_unichem');
        }
        $cells = $definition['ice_table_cells'] ?? null;
        if (!is_array($cells) || !$cells || count($cells) > self::MAX_CELLS) {
            $errors[] = get_string('errorcells', 'qtype_unichem', self::MAX_CELLS);
            return $errors;
        }
        foreach (array_values($cells) as $i => $cell) {
            foreach (cell::validate($cell) as $error) {
                $name = is_array($cell) && is_string($cell['cell_id'] ?? null) ? $cell['cell_id'] : (string)($i + 1);
                $errors[] = get_string($error, 'qtype_unichem', $name);
            }
        }
        return $errors ?: self::validate_table($cells);
    }

    /**
     * Check cells that are valid on their own against each other.
     *
     * @param array $cells Entries.
     * @return string[] Problems.
     */
    private static function validate_table(array $cells): array {
        $errors = [];
        $ids = [];
        $places = [];
        $weight = 0.0;
        foreach ($cells as $data) {
            $cell = new cell($data);
            $ids[] = strtolower($cell->get_id());
            if ($cell->get_row() !== '') {
                $places[] = $cell->get_row() . "\n" . $cell->get_column();
            }
            $weight += $cell->get_given() === null ? $cell->get_weight() : 0;
        }
        if (count($ids) !== count(array_unique($ids))) {
            $errors[] = get_string('errorduplicateid', 'qtype_unichem');
        }
        if (count($places) !== count(array_unique($places))) {
            $errors[] = get_string('errorduplicateplace', 'qtype_unichem');
        }
        if ($weight <= 0) {
            $errors[] = get_string('errornoweight', 'qtype_unichem');
        }
        return $errors;
    }

    /**
     * All cells in the order of the definition.
     *
     * @return cell[]
     */
    private function get_cells(): array {
        return array_map(static fn(array $data): cell => new cell($data), array_values($this->definition['ice_table_cells']));
    }

    /**
     * Cells that students fill in.
     *
     * @return cell[]
     */
    public function get_fields(): array {
        return array_values(array_filter($this->get_cells(), static fn(cell $cell): bool => $cell->get_given() === null));
    }

    #[\Override]
    public function get_expected_data(): array {
        $expected = [];
        foreach ($this->get_fields() as $cell) {
            $expected[$cell->get_field()] = PARAM_RAW_TRIMMED;
        }
        return $expected;
    }

    #[\Override]
    public function get_correct_response(): array {
        $response = [];
        foreach ($this->get_fields() as $cell) {
            $response[$cell->get_field()] = $cell->get_correct_answer();
        }
        return $response;
    }

    #[\Override]
    public function grade(array $response): result {
        $items = [];
        foreach ($this->get_fields() as $cell) {
            $outcome = $cell->get_key($this->settings)->check((string)($response[$cell->get_field()] ?? ''));
            $items[$cell->get_id()] = new item_result(
                $cell->get_id(),
                $cell->get_label(),
                $cell->get_weight(),
                $outcome->fraction(),
                $outcome !== outcome::BLANK,
                $outcome->value,
                $outcome->description()
            );
        }
        return new result($items, $this->settings->negativepenalty);
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $unreadable = [];
        $blank = false;
        foreach ($this->get_fields() as $cell) {
            $answer = trim((string)($response[$cell->get_field()] ?? ''));
            $quantity = quantity::parse($answer);
            if ($answer === '') {
                $blank = true;
            } else if ($quantity === null || !unit_converter::is_known($quantity->unit)) {
                $unreadable[] = $cell->get_label();
            }
        }
        if ($unreadable) {
            return get_string('pleasecorrect', 'qtype_unichem', implode('; ', $unreadable));
        }
        return $blank ? get_string('pleasefillall', 'qtype_unichem') : '';
    }

    #[\Override]
    public function summarise(array $response): ?string {
        $parts = [];
        foreach ($this->get_fields() as $cell) {
            $answer = trim((string)($response[$cell->get_field()] ?? ''));
            if ($answer !== '') {
                $unit = quantity::parse($answer)?->unit === '' ? $cell->get_shown_unit() : '';
                $parts[] = $cell->get_label() . ': ' . trim($answer . ' ' . $unit);
            }
        }
        return $parts ? implode('; ', $parts) : null;
    }

    #[\Override]
    public function export_task(): array {
        $cells = [];
        foreach ($this->get_cells() as $cell) {
            $given = $cell->get_given();
            $cells[] = ['label' => $cell->get_label(), 'row' => $cell->get_row(), 'column' => $cell->get_column()]
                + ($given !== null ? ['given' => $given] : [
                    'field' => $cell->get_field(),
                    'id' => $cell->get_id(),
                    'unit' => $cell->get_shown_unit(),
                    'needsunit' => $cell->needs_unit(),
                ]);
        }
        return ['reaction' => $this->definition['reaction_display'] ?? '', 'cells' => $cells];
    }

    #[\Override]
    public function get_feedback(): array {
        $feedback = [];
        foreach ($this->get_fields() as $cell) {
            $feedback[$cell->get_id()] = $cell->get_feedback();
        }
        return $feedback;
    }

    #[\Override]
    public function export_key(): array {
        $key = [];
        foreach ($this->get_fields() as $cell) {
            $key[$cell->get_label()] = trim($cell->get_correct_answer() . ' ' . $cell->get_shown_unit());
        }
        return $key;
    }
}
