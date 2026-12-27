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

use qtype_unichem\local\mode\answer_subjects;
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

    /** @var array<string, string|null> Results of {@see template::find_conflict()} by the contents of both versions. */
    private static array $conflicts = [];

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
        return definition::from_data($this->fill($drawn));
    }

    /**
     * Decoded definition of a variant.
     *
     * @param array $drawn Values from {@see template::draw()}.
     * @return array
     * @throws variant_exception If the values cannot be used.
     */
    private function fill(array $drawn): array {
        return $this->rules ? placeholder::fill($this->data, $this->get_values($drawn)) : $this->data;
    }

    /**
     * Why attempts at another version of the question cannot go on with this one.
     *
     * Every variant of the other version is tried, as the values of a single attempt are not known here.
     *
     * @param self $other Other version.
     * @return string|null Name of a language string, null if they can go on.
     */
    public function find_conflict(self $other): ?string {
        if (!$this->rules !== !$other->rules) {
            return 'regradevariantsdiffer';
        }
        $contents = [$this->data, $this->get_rules_json(), $other->data, $other->get_rules_json()];
        $key = sha1(json_encode($contents, JSON_THROW_ON_ERROR));
        // A regrade asks for each attempt.
        if (!array_key_exists($key, self::$conflicts)) {
            self::$conflicts[$key] = $this->compare_variants($other);
        }
        return self::$conflicts[$key];
    }

    /**
     * Compare every variant of another version with the same values in this one.
     *
     * @param self $other Other version, which has rules if this one has.
     * @return string|null Name of a language string, null if all answers still fit.
     */
    private function compare_variants(self $other): ?string {
        $shape = null;
        for ($number = 1; $number <= $other->count_variants(); $number++) {
            $drawn = $other->draw($number);
            try {
                [$before, $after] = [$other->fill($drawn), $this->fill($this->refresh($drawn))];
            } catch (variant_exception $e) {
                return 'regradevariantsdiffer';
            }
            if ($before === $after) {
                continue;
            }
            [$before, $after] = [definition::from_data($before), definition::from_data($after)];
            if ($this->rules) {
                $shape ??= self::get_shape($before);
                if ($after->errors || self::get_shape($after) !== $shape) {
                    return 'regradevariantsdiffer';
                }
            }
            if (answer_subjects::have_moved($before->make_mode(new settings()), $after->make_mode(new settings()))) {
                return 'regradefieldsmoved';
            }
        }
        return null;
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
