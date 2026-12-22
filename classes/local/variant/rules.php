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

use qtype_unichem\local\molecule\canonicalizer;
use qtype_unichem\local\molecule\molecule_exception;
use qtype_unichem\local\molecule\reagent;
use qtype_unichem\local\molecule\smiles_parser;

/**
 * Rules for random variants: values to draw, values calculated from them, and conditions.
 *
 * The same rules always give the same variants in the same order, so authors can look at them before saving.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rules {
    /** @var int Largest rules in bytes. */
    private const MAX_SIZE = 50000;

    /** @var int Most variants. */
    public const MAX_VARIANTS = 100;

    /** @var int Usual number of variants. */
    private const DEFAULT_VARIANTS = 20;

    /** @var int Most parameters, calculated values and conditions each. */
    private const MAX_ENTRIES = 30;

    /** @var int Most combinations that are tried. */
    private const MAX_TRIES = 2000;

    /** @var int Wanted number of variants. */
    private readonly int $wanted;

    /** @var array<string, parameter> Parameters by name. */
    private array $parameters = [];

    /** @var array<string, expression> Calculated numbers by name. */
    private array $expressions = [];

    /** @var array<string, string[]> Reaction and name of the starting material by the name of the product. */
    private array $reactions = [];

    /** @var condition[] Conditions. */
    private array $conditions = [];

    /** @var array[] Variants found so far. */
    private array $variants = [];

    /** @var \Generator|null Search for further variants, null before the start. */
    private ?\Generator $search = null;

    /**
     * Constructor.
     *
     * @param array $data Decoded rules.
     * @throws variant_exception If they are not valid.
     */
    private function __construct(
        /** @var array Decoded rules. */
        private readonly array $data,
    ) {
        $unknown = array_diff(array_keys($data), ['variants', 'parameters', 'calculated', 'conditions']);
        if ($unknown) {
            throw new variant_exception('keys', implode(', ', $unknown));
        }
        $wanted = $data['variants'] ?? self::DEFAULT_VARIANTS;
        if (!is_int($wanted) || $wanted < 1 || $wanted > self::MAX_VARIANTS) {
            throw new variant_exception('number', self::MAX_VARIANTS);
        }
        $this->wanted = $wanted;
        foreach (self::get_entries($data, 'parameters') as $name => $entry) {
            $this->parameters[$name] = new parameter((string)$name, $entry);
        }
        if (!$this->parameters) {
            throw new variant_exception('noparameters');
        }
        $this->read_calculated(self::get_entries($data, 'calculated'));
        $this->read_conditions(self::get_entries($data, 'conditions'));
    }

    /**
     * Read rules.
     *
     * @param string $json JSON.
     * @return self
     * @throws variant_exception If they are not valid.
     */
    public static function from_json(string $json): self {
        if (strlen($json) > self::MAX_SIZE) {
            throw new variant_exception('toolarge');
        }
        try {
            $data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new variant_exception('json', $e->getMessage());
        }
        return new self(is_array($data) ? $data : throw new variant_exception('noparameters'));
    }

    /**
     * The rules as readable JSON.
     *
     * @return string
     */
    public function to_json(): string {
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;
        return json_encode($this->data, $flags | JSON_THROW_ON_ERROR);
    }

    /**
     * A list in the rules.
     *
     * @param array $data Rules.
     * @param string $key Its key.
     * @return array
     */
    private static function get_entries(array $data, string $key): array {
        $entries = $data[$key] ?? [];
        if (!is_array($entries) || count($entries) > self::MAX_ENTRIES) {
            throw new variant_exception('entries', ['name' => $key, 'max' => self::MAX_ENTRIES]);
        }
        return $entries;
    }

    /**
     * Names that can be used, with the values of the first combination or null for calculated ones.
     *
     * @return array<string, int|float|string|null>
     */
    private function get_known(): array {
        $known = array_fill_keys([...array_keys($this->expressions), ...array_keys($this->reactions)], null);
        foreach ($this->parameters as $parameter) {
            $known += $parameter->flatten($parameter->get(0));
        }
        return $known;
    }

    /**
     * Read the calculated values. Each can use the ones before it.
     *
     * @param array $entries Entries by name.
     */
    private function read_calculated(array $entries): void {
        foreach ($entries as $name => $entry) {
            $name = (string)$name;
            if (!preg_match(parameter::NAME, $name) || isset($this->parameters[$name])) {
                throw new variant_exception('name', $name);
            }
            if (is_array($entry)) {
                $this->reactions[$name] = $this->read_reaction($name, $entry);
                continue;
            }
            $expression = new expression(is_scalar($entry) ? (string)$entry : '');
            $this->check_names($expression->get_names());
            $this->expressions[$name] = $expression;
        }
    }

    /**
     * Read the entry of a product.
     *
     * @param string $name Name of the product.
     * @param array $entry Entry with reaction and of.
     * @return string[] Reaction and name of the starting material.
     */
    private function read_reaction(string $name, array $entry): array {
        $reaction = $entry['reaction'] ?? null;
        $source = $entry['of'] ?? null;
        if (count($entry) !== 2 || !is_string($source) || !in_array($reaction, reagent::get_names(), true)) {
            throw new variant_exception('reaction', ['name' => $name, 'reactions' => implode(', ', reagent::get_names())]);
        }
        $this->check_names([$source]);
        $isstructure = isset($this->reactions[$source]) || is_string($this->get_known()[$source]);
        return $isstructure ? [$reaction, $source] : throw new variant_exception('notext', $source);
    }

    /**
     * Read the conditions.
     *
     * @param array $entries Conditions.
     */
    private function read_conditions(array $entries): void {
        foreach ($entries as $entry) {
            $condition = new condition(is_string($entry) ? $entry : '');
            $this->check_names($condition->get_names());
            $this->conditions[] = $condition;
        }
    }

    /**
     * Check that names exist.
     *
     * @param string[] $names Names.
     * @throws variant_exception If one is not known.
     */
    public function check_names(array $names): void {
        $unknown = array_diff($names, array_keys($this->get_known()));
        if ($unknown) {
            throw new variant_exception('unknown', reset($unknown));
        }
    }

    /**
     * Number of variants. Fewer than wanted if there are not enough different ones.
     *
     * @return int
     */
    public function count_variants(): int {
        $this->find_variants($this->wanted);
        return count($this->variants);
    }

    /**
     * Values drawn for a variant.
     *
     * @param int $number Number of the variant from 1.
     * @return array<string, int|float|string|array> Values by the name of the parameter.
     * @throws variant_exception If no combination can be used.
     */
    public function draw(int $number): array {
        $this->find_variants(min(max($number, 1), $this->wanted));
        if (!$this->variants) {
            throw new variant_exception('none');
        }
        // An attempt can have a higher number if it was started with another version of the question.
        return $this->variants[$number - 1] ?? $this->variants[($number - 1) % count($this->variants)];
    }

    /**
     * Find variants until there are enough of them.
     *
     * @param int $number Number of variants needed.
     */
    private function find_variants(int $number): void {
        $this->search ??= $this->search();
        while (count($this->variants) < $number && $this->search->valid()) {
            $this->variants[] = $this->search->current();
            $this->search->next();
        }
    }

    /**
     * Go through different combinations that can be used.
     *
     * @return \Generator
     */
    private function search(): \Generator {
        $seen = [];
        foreach ($this->get_combinations() as $indices) {
            $drawn = [];
            foreach (array_values($this->parameters) as $position => $parameter) {
                $drawn[$parameter->name] = $parameter->get($indices[$position]);
            }
            $key = json_encode($drawn, JSON_THROW_ON_ERROR);
            if (!isset($seen[$key]) && $this->is_usable($drawn)) {
                $seen[$key] = true;
                yield $drawn;
            }
        }
    }

    /**
     * Combinations to try, in an order that looks random but is always the same.
     *
     * @return \Generator Positions of the values, one for each parameter.
     */
    private function get_combinations(): \Generator {
        $counts = array_values(array_map(static fn(parameter $parameter): int => $parameter->count, $this->parameters));
        $total = array_product(array_map('floatval', $counts));
        if ($total > self::MAX_TRIES) {
            for ($try = 0; $try < self::MAX_TRIES; $try++) {
                yield array_map(
                    static fn(int $count, int $position): int => self::get_noise("$try,$position") % $count,
                    $counts,
                    array_keys($counts)
                );
            }
            return;
        }
        // There are few, so all of them are tried.
        $order = array_map(static fn(int $index): int => self::get_noise((string)$index), range(0, (int)$total - 1));
        asort($order);
        foreach (array_keys($order) as $rest) {
            $indices = [];
            foreach ($counts as $count) {
                $indices[] = $rest % $count;
                $rest = intdiv($rest, $count);
            }
            yield $indices;
        }
    }

    /**
     * A number that looks random. It must never change, or variants would get other values.
     *
     * @param string $seed Text.
     * @return int Not negative.
     */
    private static function get_noise(string $seed): int {
        return (int)hexdec(substr(hash('sha256', $seed), 0, 12));
    }

    /**
     * Whether a combination can be calculated and meets the conditions.
     *
     * Conditions count only here. Attempts keep their values when a later version of the question has other conditions.
     *
     * @param array $drawn Values by the name of the parameter.
     * @return bool
     */
    private function is_usable(array $drawn): bool {
        $values = $this->calculate($drawn);
        if ($values === null) {
            return false;
        }
        foreach ($this->conditions as $condition) {
            if (!$condition->is_met($values)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Drawn values and calculated numbers.
     *
     * @param array $drawn Values by the name of the parameter.
     * @return array<string, int|float|string>|null Values by name, null if a number cannot be calculated.
     */
    private function calculate(array $drawn): ?array {
        $values = [];
        foreach ($this->parameters as $name => $parameter) {
            $values += $parameter->flatten($drawn[$name]);
        }
        foreach ($this->expressions as $name => $expression) {
            $result = $expression->evaluate($values);
            if ($result === null) {
                return null;
            }
            $values[$name] = $result;
        }
        return $values;
    }

    /**
     * All values of a variant.
     *
     * @param array $drawn Values by the name of the parameter.
     * @return array<string, int|float|string>|null Values by name, null if a number cannot be calculated.
     * @throws variant_exception If a reaction has no product.
     */
    public function complete(array $drawn): ?array {
        $values = $this->calculate($drawn);
        foreach ($values === null ? [] : $this->reactions as $name => [$reaction, $source]) {
            $values[$name] = self::react($reaction, $values[$source]);
        }
        return $values;
    }

    /**
     * Product of a reaction.
     *
     * @param string $reaction Name of the reaction.
     * @param string $smiles Starting material as SMILES.
     * @return string SMILES. If the reaction can go more than one way, one of the products.
     */
    private static function react(string $reaction, string $smiles): string {
        try {
            $products = reagent::apply($reaction, smiles_parser::parse($smiles));
            $product = $products ? canonicalizer::canonicalise($products[0][0])->smiles : null;
        } catch (molecule_exception $e) {
            throw new variant_exception('structure', ['smiles' => $smiles, 'error' => $e->getMessage()]);
        }
        return $product ?? throw new variant_exception('noproduct', ['smiles' => $smiles, 'reaction' => $reaction]);
    }

    /**
     * Whether values of another version can be used with these rules.
     *
     * @param array $drawn Values by the name of the parameter.
     * @return bool
     */
    public function accepts(array $drawn): bool {
        if (array_diff_key($drawn, $this->parameters) || array_diff_key($this->parameters, $drawn)) {
            return false;
        }
        foreach ($this->parameters as $name => $parameter) {
            if (!$parameter->accepts($drawn[$name])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Bring values of another version up to date.
     *
     * @param array $drawn Values that {@see rules::accepts()} accepts.
     * @return array
     */
    public function refresh(array $drawn): array {
        foreach ($this->parameters as $name => $parameter) {
            $drawn[$name] = $parameter->refresh($drawn[$name]);
        }
        return $drawn;
    }
}
