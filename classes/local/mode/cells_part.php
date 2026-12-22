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
 * Cells of a table and single results, filled in with numbers and units.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class cells_part extends part_base {
    /** @var int Largest number of cells. */
    private const MAX_CELLS = 100;

    #[\Override]
    public static function validate(mixed $data): array {
        if (!is_array($data) || !$data || count($data) > self::MAX_CELLS) {
            return [get_string('errorcells', 'qtype_unichem', self::MAX_CELLS)];
        }
        $errors = [];
        foreach (array_values($data) as $i => $cell) {
            foreach (cell::validate($cell) as $error) {
                $name = is_array($cell) && is_string($cell['cell_id'] ?? null) ? $cell['cell_id'] : (string)($i + 1);
                $errors[] = get_string($error, 'qtype_unichem', $name);
            }
        }
        return $errors ?: self::validate_table($data);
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
        foreach ($cells as $data) {
            $cell = new cell($data);
            $ids[] = strtolower($cell->get_id());
            if ($cell->get_row() !== '') {
                $places[] = $cell->get_row() . "\n" . $cell->get_column();
            }
        }
        if (count($ids) !== count(array_unique($ids))) {
            $errors[] = get_string('errorduplicateid', 'qtype_unichem');
        }
        if (count($places) !== count(array_unique($places))) {
            $errors[] = get_string('errorduplicateplace', 'qtype_unichem');
        }
        return $errors;
    }

    #[\Override]
    public function get_type(): string {
        return 'cells';
    }

    /**
     * All cells in the order of the definition.
     *
     * @return cell[]
     */
    private function get_cells(): array {
        return array_map(static fn(array $data): cell => new cell($data), array_values($this->data));
    }

    /**
     * Cells that students fill in.
     *
     * @return cell[]
     */
    private function get_fields(): array {
        return array_values(array_filter($this->get_cells(), static fn(cell $cell): bool => $cell->get_given() === null));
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
    public function grade(array $response): array {
        $items = [];
        foreach ($this->get_fields() as $cell) {
            $answer = self::read($response, $cell->get_field());
            $outcome = $cell->get_key($this->settings)->check($answer);
            $unit = quantity::parse($answer)?->unit === '' ? $cell->get_shown_unit() : '';
            $items[$cell->get_id()] = new item_result(
                $cell->get_id(),
                $cell->get_label(),
                $cell->get_weight(),
                $outcome->fraction(),
                $outcome !== outcome::BLANK,
                $outcome->value,
                $outcome->description(),
                trim($answer . ' ' . $unit)
            );
        }
        return $items;
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $unreadable = [];
        $blank = false;
        foreach ($this->get_fields() as $cell) {
            $answer = self::read($response, $cell->get_field());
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
        return ['cells' => $cells];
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
        return array_map(static fn(cell $cell): array => [
            'id' => $cell->get_id(), 'label' => $cell->get_label(),
            'answer' => trim($cell->get_correct_answer() . ' ' . $cell->get_shown_unit()),
            'isformula' => false,
        ], $this->get_fields());
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach (outcome::cases() as $outcome) {
            if ($outcome !== outcome::BLANK) {
                $outcomes[$outcome->value] = $outcome;
            }
        }
        $ids = array_map(static fn(cell $cell): string => $cell->get_id(), $this->get_fields());
        return array_fill_keys($ids, $outcomes);
    }
}
