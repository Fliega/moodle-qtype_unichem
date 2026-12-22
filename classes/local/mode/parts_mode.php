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
 * A mode whose tasks are put together from parts.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class parts_mode extends mode_base {
    /** @var array<string, class-string<part_base>> Parts by their key in the definition, in the order they are shown. */
    protected const PARTS = [];

    /** @var string[] Other allowed keys in the definition. */
    private const KEYS = ['mode', 'subtype', 'reaction_display', 'given_params'];

    /** @var part_base[]|null Parts once they were made. */
    private ?array $parts = null;

    /**
     * Keys of the parts in the definition, in the order in which they are shown.
     *
     * @return string[]
     */
    public static function get_part_names(): array {
        return array_keys(static::PARTS);
    }

    #[\Override]
    public static function validate(array $definition): array {
        $errors = [];
        $unknown = array_diff(array_keys($definition), self::KEYS, array_keys(static::PARTS));
        if ($unknown) {
            $errors[] = get_string('errorkeys', 'qtype_unichem', implode(', ', $unknown));
        }
        if (!is_string($definition['reaction_display'] ?? '') || !is_string($definition['subtype'] ?? '')) {
            $errors[] = get_string('errorreaction', 'qtype_unichem');
        }
        $parts = array_intersect_key(static::PARTS, $definition);
        if (!$parts) {
            $errors[] = get_string('errornoparts', 'qtype_unichem', implode(', ', array_keys(static::PARTS)));
        }
        foreach ($parts as $name => $class) {
            array_push($errors, ...$class::validate($definition[$name]));
        }
        return $errors ?: self::validate_weights($definition);
    }

    /**
     * Check that something can be earned.
     *
     * @param array $definition Definition whose parts are valid.
     * @return string[] Problems.
     */
    private static function validate_weights(array $definition): array {
        $mode = new static($definition, new settings());
        $weights = array_map(static fn(item_result $item): float => $item->weight, $mode->grade([])->items);
        return array_sum($weights) > 0 ? [] : [get_string('errornoweight', 'qtype_unichem')];
    }

    /**
     * Parts of the task.
     *
     * @return part_base[]
     */
    private function get_parts(): array {
        if ($this->parts === null) {
            $this->parts = [];
            foreach (array_intersect_key(static::PARTS, $this->definition) as $name => $class) {
                $this->parts[] = new $class($this->definition[$name], $this->settings);
            }
        }
        return $this->parts;
    }

    /**
     * Put the lists of all parts together.
     *
     * @param callable $get Function that returns the list of a part.
     * @return array
     */
    private function collect(callable $get): array {
        return array_merge([], ...array_map($get, $this->get_parts()));
    }

    #[\Override]
    public function get_expected_data(): array {
        $fields = $this->collect(static fn(part_base $part): array => $part->get_field_names());
        return array_fill_keys($fields, PARAM_RAW_TRIMMED);
    }

    #[\Override]
    public function get_correct_response(): array {
        return $this->collect(static fn(part_base $part): array => $part->get_correct_response());
    }

    #[\Override]
    public function grade(array $response): result {
        $items = $this->collect(static fn(part_base $part): array => $part->grade($response));
        return new result($items, $this->settings->negativepenalty);
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $errors = array_map(static fn(part_base $part): string => $part->get_validation_error($response), $this->get_parts());
        return implode(' ', array_unique(array_filter($errors, static fn(string $error): bool => $error !== '')));
    }

    #[\Override]
    public function summarise(array $response): ?string {
        $texts = [];
        foreach ($this->grade($response)->items as $item) {
            if ($item->answered) {
                $texts[] = $item->label . ': ' . $item->answer;
            }
        }
        return $texts ? implode('; ', $texts) : null;
    }

    #[\Override]
    public function export_task(): array {
        return [
            'reaction' => $this->definition['reaction_display'] ?? '',
            'parts' => array_map(
                static fn(part_base $part): array => ['type' => $part->get_type()] + $part->export_task(),
                $this->get_parts()
            ),
        ];
    }

    #[\Override]
    public function get_feedback(): array {
        return $this->collect(static fn(part_base $part): array => $part->get_feedback());
    }

    #[\Override]
    public function export_comparison(array $response): array {
        return $this->collect(static fn(part_base $part): array => $part->export_comparison($response));
    }

    #[\Override]
    public function export_key(): array {
        return $this->collect(static fn(part_base $part): array => $part->export_key());
    }

    #[\Override]
    public function get_outcomes(): array {
        return $this->collect(static fn(part_base $part): array => $part->get_outcomes());
    }
}
