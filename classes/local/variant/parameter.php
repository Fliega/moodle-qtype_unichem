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

namespace qtype_unichem\local\variant;

/**
 * A value that differs between variants: from a range, from a list, or a set of values that belong together.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class parameter {
    /** @var int Most values in a range. */
    private const MAX_STEPS = 10000;

    /** @var int Most values in a list. */
    private const MAX_VALUES = 100;

    /** @var string Pattern of a name without a property. */
    public const NAME = '~^[A-Za-z][A-Za-z0-9_]{0,29}$~D';

    /** @var int Number of values. */
    public readonly int $count;

    /**
     * Constructor.
     *
     * @param string $name Name.
     * @param mixed $data Entry in the rules.
     * @throws variant_exception If the entry is not valid.
     */
    public function __construct(
        /** @var string Name. */
        public readonly string $name,
        /** @var mixed Entry in the rules. */
        private readonly mixed $data,
    ) {
        if (!preg_match(self::NAME, $name)) {
            throw new variant_exception('name', $name);
        }
        $keys = is_array($data) ? array_keys($data) : [];
        sort($keys);
        $this->count = match ($keys) {
            ['max', 'min', 'step'] => $this->count_steps(),
            ['values'] => $this->count_values(),
            default => throw new variant_exception('parameter', $name),
        };
    }

    /**
     * Number of values in the range.
     *
     * @return int
     */
    private function count_steps(): int {
        ['min' => $min, 'max' => $max, 'step' => $step] = $this->data;
        $isvalid = self::is_number($min) && self::is_number($max) && self::is_number($step) && $step > 0 && $max >= $min;
        $steps = $isvalid ? ($max - $min) / $step : INF;
        // The last value counts although 0.1 and the like are not exact.
        return $steps < self::MAX_STEPS ? (int)floor($steps + 1e-6) + 1 : throw new variant_exception('parameter', $this->name);
    }

    /**
     * Number of values in the list. They must be of the same kind.
     *
     * @return int
     */
    private function count_values(): int {
        $values = $this->data['values'];
        $isvalid = is_array($values) && $values && array_is_list($values) && count($values) <= self::MAX_VALUES;
        $kinds = $isvalid ? array_unique(array_map(self::get_kind(...), $values)) : [];
        if (count($kinds) !== 1 || reset($kinds) === '') {
            throw new variant_exception('parameter', $this->name);
        }
        return count($values);
    }

    /**
     * Whether something is a number that can be used.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_number(mixed $value): bool {
        return is_int($value) || is_float($value) && is_finite($value);
    }

    /**
     * Kind of a value. Sets are of the same kind if they have the same properties with the same kinds of values.
     *
     * @param mixed $value Value.
     * @param bool $isinner Whether it is part of a set.
     * @return string Empty if it cannot be used.
     */
    private static function get_kind(mixed $value, bool $isinner = false): string {
        if (!is_array($value)) {
            return self::is_number($value) ? 'number' : (is_string($value) ? 'text' : '');
        }
        $kinds = [];
        foreach ($isinner ? [] : $value as $name => $one) {
            $kind = preg_match(self::NAME, (string)$name) ? self::get_kind($one, true) : '';
            if ($kind === '') {
                return '';
            }
            $kinds[] = "$name:$kind";
        }
        sort($kinds);
        return implode(',', $kinds);
    }

    /**
     * One of the values.
     *
     * @param int $index Position from 0.
     * @return int|float|string|array
     */
    public function get(int $index): int|float|string|array {
        return $this->data['values'][$index] ?? round($this->data['min'] + $index * $this->data['step'], 12);
    }

    /**
     * Whether a value is of the kind of this parameter.
     *
     * @param mixed $value Value from another version of the question.
     * @return bool
     */
    public function accepts(mixed $value): bool {
        return self::get_kind($value) === self::get_kind($this->get(0));
    }

    /**
     * Bring a set from another version up to date, so that a corrected property takes effect.
     *
     * @param int|float|string|array $value Value that was drawn.
     * @return int|float|string|array The set whose first property is the same, or else the value as it was.
     */
    public function refresh(int|float|string|array $value): int|float|string|array {
        foreach (is_array($value) ? $this->data['values'] : [] as $set) {
            $first = array_key_first($set);
            if ($set[$first] === ($value[$first] ?? null)) {
                return $set;
            }
        }
        return $value;
    }

    /**
     * Names for placeholders and calculations.
     *
     * @param int|float|string|array $value Value of this parameter.
     * @return array<string, int|float|string> Values by name; for a set, as name.property.
     */
    public function flatten(int|float|string|array $value): array {
        $values = [];
        foreach (is_array($value) ? $value : [] as $key => $one) {
            $values["{$this->name}.$key"] = $one;
        }
        return $values ?: [$this->name => $value];
    }
}
