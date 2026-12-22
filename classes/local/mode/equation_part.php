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

use qtype_unichem\local\equation\balancer;
use qtype_unichem\local\equation\coefficient;
use qtype_unichem\local\equation\reaction;
use qtype_unichem\local\equation\species;

/**
 * An equation to balance. In acidic or basic media, students can also add water and protons or hydroxide on either side.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class equation_part extends part_base {
    /** @var string Id of the only item. Ids of cells start with a letter, so they cannot be the same. */
    private const ID = '_equation';

    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['reaction', 'medium', 'reduced', 'weight', 'feedback'];

    /** @var reaction|null Equation once it was read. */
    private ?reaction $reaction = null;

    #[\Override]
    public static function validate(mixed $data): array {
        if (!is_array($data) || array_diff(array_keys($data), self::KEYS)) {
            return [get_string('errorequationkeys', 'qtype_unichem', implode(', ', self::KEYS))];
        }
        $medium = $data['medium'] ?? 'none';
        if (!is_string($medium) || !isset(reaction::MEDIA[$medium])) {
            return [get_string('errorequationmedium', 'qtype_unichem', implode(', ', array_keys(reaction::MEDIA)))];
        }
        $fits = is_bool($data['reduced'] ?? true) && self::is_weight($data['weight'] ?? 1)
            && self::is_text($data['feedback'] ?? '');
        if (!$fits || !is_string($data['reaction'] ?? null)) {
            return [get_string('errorequationvalues', 'qtype_unichem')];
        }
        try {
            reaction::parse($data['reaction'], $medium)->balance();
        } catch (\moodle_exception $e) {
            return [$e->getMessage()];
        }
        return [];
    }

    #[\Override]
    public function get_type(): string {
        return 'equation';
    }

    /**
     * The equation.
     *
     * @return reaction
     */
    private function get_reaction(): reaction {
        return $this->reaction ??= reaction::parse($this->data['reaction'], $this->data['medium'] ?? 'none');
    }

    /**
     * Whether only the smallest whole numbers get full marks.
     *
     * @return bool
     */
    private function needs_smallest(): bool {
        return $this->data['reduced'] ?? true;
    }

    /**
     * Species by the name of their field, first the left side.
     *
     * @return array<string, array> With species, sign (-1 on the right) and whether the species can be left out.
     */
    private function get_terms(): array {
        $reaction = $this->get_reaction();
        $terms = [];
        foreach (['l' => [$reaction->left, 1], 'r' => [$reaction->right, -1]] as $side => [$list, $sign]) {
            foreach ($list as $index => $species) {
                $terms["eq_$side" . ($index + 1)] = ['species' => $species, 'sign' => $sign, 'optional' => false];
            }
            foreach ($reaction->either as $name => $species) {
                $terms["eq_$side$name"] = ['species' => $species, 'sign' => $sign, 'optional' => true];
            }
        }
        return $terms;
    }

    #[\Override]
    public function get_correct_response(): array {
        $key = $this->get_reaction()->balance();
        $response = [];
        foreach (['l' => 'left', 'r' => 'right'] as $side => $name) {
            foreach ($key[$name] as $index => $value) {
                $response["eq_$side" . ($index + 1)] = (string)$value;
            }
            foreach ($key['either'] as $optional => $value) {
                $value = $side === 'l' ? $value : -$value;
                $response["eq_$side$optional"] = $value > 0 ? (string)$value : '';
            }
        }
        return $response;
    }

    #[\Override]
    public function grade(array $response): array {
        [$verdict, $differences] = $this->judge($response);
        $message = $verdict->description();
        if ($differences) {
            $names = array_map(
                static fn(string $name): string => $name === '' ? get_string('charge', 'qtype_unichem') : $name,
                $differences
            );
            $message = get_string('unbalancedin', 'qtype_unichem', implode(', ', $names));
        }
        return [self::ID => new item_result(
            self::ID,
            get_string('balancedequation', 'qtype_unichem'),
            (float)($this->data['weight'] ?? 1),
            $verdict->fraction(),
            $verdict !== verdict::BLANK,
            $verdict->value,
            $message,
            $verdict === verdict::BLANK ? '' : $this->write($response)
        )];
    }

    /**
     * Check the coefficients.
     *
     * @param array $response Answer.
     * @return array Verdict, and what is not balanced: symbols, and an empty text for the charge.
     */
    private function judge(array $response): array {
        $terms = $this->get_terms();
        if (!self::has_answer($response, array_keys($terms))) {
            return [verdict::BLANK, []];
        }
        $fractions = [];
        foreach ($terms as $field => $term) {
            $answer = self::read($response, $field);
            // As in printed equations, a missing coefficient is 1. Species that were not added count as 0.
            $fractions[$field] = $answer === '' ? [$term['optional'] ? 0 : 1, 1] : coefficient::parse($answer);
        }
        if (in_array(null, $fractions, true)) {
            return [verdict::UNREADABLE, []];
        }
        [$values, $denominator] = coefficient::align($fractions);
        $required = array_filter($terms, static fn(array $term): bool => !$term['optional']);
        if (min(array_intersect_key($values, $required)) === 0) {
            return [verdict::UNBALANCED, []];
        }
        $differences = reaction::get_differences(
            array_column($terms, 'species'),
            array_map(static fn(array $term, int $value): int => $term['sign'] * $value, $terms, $values)
        );
        if ($differences) {
            return [verdict::UNBALANCED, $differences];
        }
        $smallest = $denominator === 1 && balancer::get_divisor($values) === 1 && !$this->has_repeated_species($values);
        return [$smallest || !$this->needs_smallest() ? verdict::CORRECT : verdict::MULTIPLE, []];
    }

    /**
     * Whether water, protons or hydroxide were added on both sides and could be cancelled.
     *
     * @param int[] $values Coefficients by field.
     * @return bool
     */
    private function has_repeated_species(array $values): bool {
        foreach (array_keys($this->get_reaction()->either) as $name) {
            if ($values["eq_l$name"] && $values["eq_r$name"]) {
                return true;
            }
        }
        return false;
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $blank = false;
        foreach ($this->get_terms() as $field => $term) {
            $answer = self::read($response, $field);
            if ($answer === '') {
                $blank = $blank || !$term['optional'];
            } else if (coefficient::parse($answer) === null) {
                return get_string('pleasecorrectcoefficients', 'qtype_unichem');
            }
        }
        return $blank ? get_string('pleasefillcoefficients', 'qtype_unichem') : '';
    }

    /**
     * An equation with coefficients in one line.
     *
     * @param array $response Coefficients by field.
     * @param bool $short Whether coefficients of 1 are left out.
     * @return string
     */
    private function write(array $response, bool $short = false): string {
        $sides = [1 => [], -1 => []];
        foreach ($this->get_terms() as $field => $term) {
            $value = self::read($response, $field);
            if ($term['optional'] && ($value === '' || $value === '0')) {
                continue;
            }
            $value = $short && $value === '1' ? '' : $value;
            $sides[$term['sign']][] = trim($value . ' ' . $term['species']->text);
        }
        return implode(' + ', $sides[1]) . ' ' . $this->get_reaction()->arrow . ' ' . implode(' + ', $sides[-1]);
    }

    #[\Override]
    public function export_task(): array {
        $terms = [];
        foreach ($this->get_terms() as $field => $term) {
            $terms[] = ['field' => $field, 'species' => $term['species']->text, 'isleft' => $term['sign'] === 1];
        }
        return [
            'id' => self::ID,
            'terms' => $terms,
            'arrow' => $this->get_reaction()->arrow,
            'optional' => array_values(array_map(static fn(species $one): string => $one->text, $this->get_reaction()->either)),
            'smallest' => $this->needs_smallest(),
        ];
    }

    #[\Override]
    public function get_feedback(): array {
        return [self::ID => $this->data['feedback'] ?? ''];
    }

    #[\Override]
    public function export_key(): array {
        return [[
            'id' => self::ID, 'label' => get_string('balancedequation', 'qtype_unichem'),
            'answer' => $this->write($this->get_correct_response(), true),
            'isformula' => true,
        ]];
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [
            verdict::CORRECT->value => verdict::CORRECT,
            verdict::UNBALANCED->value => verdict::UNBALANCED,
            verdict::UNREADABLE->value => verdict::UNREADABLE,
        ];
        if ($this->needs_smallest()) {
            $outcomes[verdict::MULTIPLE->value] = verdict::MULTIPLE;
        }
        return [self::ID => $outcomes];
    }
}
