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

use qtype_unichem\local\mode\definition;
use qtype_unichem\local\mode\settings;

/**
 * A definition with placeholders and the rules that fill them. Without rules, it has a single variant.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class template {
    /** @var int Most variants whose problems are reported. */
    private const MAX_REPORTED = 3;

    /** @var array<string, bool> Results of {@see template::can_replace()} by the contents of both versions. */
    private static array $replaceable = [];

    /**
     * Constructor.
     *
     * @param array $data Decoded definition.
     * @param rules|null $rules Rules, null for a question without variants.
     */
    private function __construct(
        /** @var array Decoded definition. */
        private readonly array $data,
        /** @var rules|null Rules. */
        private readonly ?rules $rules,
    ) {
    }

    /**
     * Read a definition with its rules. The variants are not checked, see {@see template::get_errors()}.
     *
     * @param string $definition Definition as JSON.
     * @param string|null $rules Rules as JSON, empty if there are none.
     * @return self
     * @throws variant_exception If the rules are not valid.
     */
    public static function read(string $definition, ?string $rules): self {
        [$data, $error] = definition::decode($definition);
        if ($data === null) {
            throw new \coding_exception('Definition cannot be read: ' . $error);
        }
        return new self($data, trim((string)$rules) === '' ? null : rules::from_json($rules));
    }

    /**
     * Find the problems of a definition and its rules.
     *
     * @param string $definition Definition as JSON.
     * @param string|null $rules Rules as JSON, empty if there are none.
     * @return array<string, string[]> Problems in the language of the user by the name of the field; empty if there are none.
     */
    public static function find_errors(string $definition, ?string $rules): array {
        [$data, $error] = definition::decode($definition);
        if ($data === null) {
            return ['definition' => [$error]];
        }
        try {
            $template = self::read($definition, $rules);
            $errors = $template->get_errors();
        } catch (variant_exception $e) {
            return ['procedural' => [$e->getMessage()]];
        }
        return $errors ? ['definition' => $errors] : [];
    }

    /**
     * Problems of the variants. All of them are checked.
     *
     * @return string[] Problems in the language of the user; empty if there are none.
     * @throws variant_exception If the rules do not lead to a variant.
     */
    private function get_errors(): array {
        if (!$this->rules) {
            return definition::from_data($this->data)->errors;
        }
        $errors = [];
        $first = null;
        $this->rules->draw(1);
        for ($number = 1; $number <= $this->count_variants() && count($errors) < self::MAX_REPORTED; $number++) {
            $drawn = $this->draw($number);
            $definition = $this->make($drawn);
            $problems = $definition->errors;
            if (!$problems) {
                $shape = self::get_shape($definition);
                $first ??= $shape;
                $problems = $shape === $first ? [] : [get_string('errorvariantfields', 'qtype_unichem')];
            }
            if ($problems) {
                $values = self::describe($drawn);
                $a = ['number' => $number, 'values' => $values, 'error' => implode(' ', $problems)];
                $errors[] = get_string('errorvariant', 'qtype_unichem', $a);
            }
        }
        return $errors;
    }

    /**
     * What all variants must have in common: the mode, the answer fields and the items that are graded.
     *
     * @param definition $definition Definition of a variant.
     * @return array
     */
    private static function get_shape(definition $definition): array {
        $task = $definition->make_mode(new settings());
        return [$definition->get_mode(), $task->get_expected_data(), array_keys($task->get_outcomes())];
    }

    /**
     * Values in one line.
     *
     * @param array $drawn Values by the name of the parameter.
     * @return string
     */
    private static function describe(array $drawn): string {
        $texts = [];
        foreach ($drawn as $name => $value) {
            $texts[] = "$name = " . placeholder::format(is_array($value) ? reset($value) : $value);
        }
        return implode(', ', $texts);
    }

    /**
     * Problems of placeholders in the texts of a question.
     *
     * @param string $text Text.
     * @return string Problem in the language of the user, empty if there is none.
     */
    public function get_text_error(string $text): string {
        try {
            $this->rules?->check_names(placeholder::get_names($text));
        } catch (variant_exception $e) {
            return $e->getMessage();
        }
        return '';
    }

    /**
     * Name of the mode, which is the same for all variants.
     *
     * @return string
     */
    public function get_mode(): string {
        return $this->has_rules() ? $this->make($this->draw(1))->get_mode() : (string)($this->data['mode'] ?? '');
    }

    /**
     * The definition as readable JSON.
     *
     * @return string
     */
    public function get_definition_json(): string {
        return definition::encode($this->data);
    }

    /**
     * The rules as readable JSON.
     *
     * @return string|null Null if there are none.
     */
    public function get_rules_json(): ?string {
        return $this->rules?->to_json();
    }

    /**
     * Whether the question has random variants.
     *
     * @return bool
     */
    public function has_rules(): bool {
        return $this->rules !== null;
    }

    /**
     * Number of variants.
     *
     * @return int
     */
    public function count_variants(): int {
        return max(1, $this->rules?->count_variants() ?? 1);
    }

    /**
     * Values drawn for a variant.
     *
     * @param int $number Number of the variant from 1.
     * @return array<string, int|float|string|array> Values by the name of the parameter, empty without rules.
     */
    public function draw(int $number): array {
        return $this->rules?->draw($number) ?? [];
    }

    /**
     * All values of a variant, with the calculated ones.
     *
     * @param array $drawn Values from {@see template::draw()}.
     * @return array<string, int|float|string> Values by name.
     * @throws variant_exception If they cannot be used.
     */
    public function get_values(array $drawn): array {
        return $this->rules ? $this->rules->complete($drawn) ?? throw new variant_exception('none') : [];
    }

    /**
     * Definition of a variant.
     *
     * @param array $drawn Values from {@see template::draw()}.
     * @return definition
     * @throws variant_exception If the values cannot be used.
     */
    public function make(array $drawn): definition {
        $data = $this->rules ? placeholder::fill($this->data, $this->get_values($drawn)) : $this->data;
        return definition::from_data($data);
    }

    /**
     * Whether attempts at another version of the question can go on with this one.
     *
     * Every variant of the other version is tried, as the values of a single attempt are not known here.
     *
     * @param self $other Other version.
     * @return bool
     */
    public function can_replace(self $other): bool {
        if (!$this->rules || !$other->rules) {
            return $this->rules === $other->rules;
        }
        $contents = [$this->data, $this->rules->to_json(), $other->data, $other->rules->to_json()];
        $key = sha1(json_encode($contents, JSON_THROW_ON_ERROR));
        return self::$replaceable[$key] ??= $this->accepts_variants($other);
    }

    /**
     * Whether every variant of another version works with this one and has the same answer fields.
     *
     * @param self $other Other version with rules.
     * @return bool
     */
    private function accepts_variants(self $other): bool {
        $shape = null;
        for ($number = 1; $number <= $other->count_variants(); $number++) {
            $drawn = $other->draw($number);
            $shape ??= self::get_shape($other->make($drawn));
            try {
                $definition = $this->make($this->refresh($drawn));
            } catch (variant_exception $e) {
                return false;
            }
            if ($definition->errors || self::get_shape($definition) !== $shape) {
                return false;
            }
        }
        return true;
    }

    /**
     * Bring values of another version up to date.
     *
     * @param array $drawn Values by the name of the parameter.
     * @return array
     * @throws variant_exception If this version has other parameters.
     */
    public function refresh(array $drawn): array {
        if (!$this->rules) {
            return [];
        }
        return $this->rules->accepts($drawn) ? $this->rules->refresh($drawn) : throw new variant_exception('none');
    }
}
