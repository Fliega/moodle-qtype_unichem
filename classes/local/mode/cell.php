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

use qtype_unichem\local\quantity\quantity;
use qtype_unichem\local\quantity\quantity_key;
use qtype_unichem\local\quantity\unit_converter;

/**
 * One cell of a table or one single result: either a given value or a field to fill in.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class cell {
    /** @var string[] Allowed keys in the definition. */
    private const KEYS = [
        'cell_id', 'label', 'row', 'column', 'given', 'expected', 'unit', 'unit_shown', 'sigfigs', 'weight', 'tolerance',
        'feedback',
    ];

    /** @var string[] Keys that hold text. */
    private const TEXTS = ['label', 'row', 'column', 'given', 'unit', 'feedback'];

    /** @var int Longest text. */
    private const MAX_TEXT = 500;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition.
     */
    public function __construct(
        /** @var array Entry in the definition. */
        private readonly array $data,
    ) {
    }

    /**
     * Check an entry.
     *
     * @param mixed $data Entry.
     * @return string[] Problems as language string names.
     */
    public static function validate(mixed $data): array {
        $id = is_array($data) ? $data['cell_id'] ?? null : null;
        if (!is_string($id) || !preg_match('~^[A-Za-z][A-Za-z0-9_]{0,27}$~D', $id)) {
            return ['errorcellid'];
        }
        $errors = array_diff(array_keys($data), self::KEYS) ? ['errorcellkeys'] : [];
        foreach (self::TEXTS as $key) {
            if (!is_string($data[$key] ?? '') || \core_text::strlen(self::text($data, $key)) > self::MAX_TEXT) {
                return [...$errors, 'errorcelltext'];
            }
        }
        if ((self::text($data, 'row') === '') !== (self::text($data, 'column') === '')) {
            $errors[] = 'errorcellposition';
        }
        if (self::text($data, 'row') === '' && self::text($data, 'label') === '') {
            $errors[] = 'errorcelllabel';
        }
        if (isset($data['given']) === isset($data['expected'])) {
            return [...$errors, 'errorcellvalue'];
        }
        return isset($data['given']) ? $errors : [...$errors, ...self::validate_key($data)];
    }

    /**
     * Check the key of an entry.
     *
     * @param array $data Entry.
     * @return string[] Problems as language string names.
     */
    private static function validate_key(array $data): array {
        $errors = [];
        $expected = is_scalar($data['expected']) ? quantity::parse((string)$data['expected']) : null;
        if ($expected === null || $expected->unit !== '') {
            $errors[] = 'errorcellexpected';
        }
        if (!unit_converter::is_known($data['unit'] ?? '')) {
            $errors[] = 'errorcellunit';
        }
        if (!is_bool($data['unit_shown'] ?? false)) {
            $errors[] = 'errorcellunitshown';
        }
        foreach (['weight', 'tolerance'] as $name) {
            $number = $data[$name] ?? 1;
            if ((!is_int($number) && !is_float($number)) || $number < 0 || $number > 1000000) {
                $errors[] = 'errorcell' . $name;
            }
        }
        if (isset($data['sigfigs']) && !self::is_key_precise($data, $expected)) {
            $errors[] = 'errorcellsigfigs';
        }
        return $errors;
    }

    /**
     * Whether the key itself is written with the significant figures it asks for.
     *
     * @param array $data Entry.
     * @param quantity|null $expected Key.
     * @return bool
     */
    private static function is_key_precise(array $data, ?quantity $expected): bool {
        $figures = $data['sigfigs'];
        if (!is_int($figures) || $figures < 1 || $figures > 15 || !is_string($data['expected'])) {
            return false;
        }
        $logarithmic = unit_converter::is_logarithmic($data['unit'] ?? '');
        return $expected === null || $expected->has_significant_figures($figures, 0, $logarithmic);
    }

    /**
     * Text of an entry.
     *
     * @param array $data Entry.
     * @param string $key Key.
     * @return string Empty if missing or not a string.
     */
    private static function text(array $data, string $key): string {
        $value = $data[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /**
     * Id of the cell.
     *
     * @return string
     */
    public function get_id(): string {
        return $this->data['cell_id'];
    }

    /**
     * Name of the answer field. Step data allows 32 characters.
     *
     * @return string
     */
    public function get_field(): string {
        return 'c_' . $this->get_id();
    }

    /**
     * Row in the table, empty for single results.
     *
     * @return string
     */
    public function get_row(): string {
        return self::text($this->data, 'row');
    }

    /**
     * Column in the table, empty for single results.
     *
     * @return string
     */
    public function get_column(): string {
        return self::text($this->data, 'column');
    }

    /**
     * Name of the cell for students.
     *
     * @return string
     */
    public function get_label(): string {
        $label = self::text($this->data, 'label');
        return $label !== '' ? $label : $this->get_row() . ', ' . $this->get_column();
    }

    /**
     * Value shown instead of a field.
     *
     * @return string|null Null if students fill in the cell.
     */
    public function get_given(): ?string {
        return $this->data['given'] ?? null;
    }

    /**
     * Weight relative to the other cells.
     *
     * @return float
     */
    public function get_weight(): float {
        return (float)($this->data['weight'] ?? 1);
    }

    /**
     * Unit printed next to the field.
     *
     * @return string Empty if students have to give the unit.
     */
    public function get_shown_unit(): string {
        $unit = self::text($this->data, 'unit');
        return !empty($this->data['unit_shown']) && !unit_converter::is_logarithmic($unit) ? $unit : '';
    }

    /**
     * Whether an answer needs a unit.
     *
     * @return bool
     */
    public function needs_unit(): bool {
        return $this->get_shown_unit() === '' && !unit_converter::is_dimensionless(self::text($this->data, 'unit'));
    }

    /**
     * Feedback of the author for answers that are not right.
     *
     * @return string
     */
    public function get_feedback(): string {
        return self::text($this->data, 'feedback');
    }

    /**
     * An answer that earns full marks.
     *
     * @return string
     */
    public function get_correct_answer(): string {
        $unit = $this->needs_unit() ? ' ' . self::text($this->data, 'unit') : '';
        return trim((string)$this->data['expected']) . $unit;
    }

    /**
     * The key for comparing answers.
     *
     * @param settings $settings Grading settings.
     * @return quantity_key
     */
    public function get_key(settings $settings): quantity_key {
        return new quantity_key(
            quantity::parse((string)$this->data['expected'])->value,
            self::text($this->data, 'unit'),
            !empty($this->data['unit_shown']),
            $settings->numerictolerance / 100,
            isset($this->data['tolerance']) ? (float)$this->data['tolerance'] : null,
            $settings->enforcesigfigs ? ($this->data['sigfigs'] ?? null) : null,
            $settings->sigfigtolerance
        );
    }
}
