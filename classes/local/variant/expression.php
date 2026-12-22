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
 * A calculation with names, numbers and a few functions. It is read by a small grammar and never run as code.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class expression {
    /** @var int Longest calculation. */
    public const MAX_LENGTH = 500;

    /** @var string Pattern of a name. The part after the dot is a property of a set. */
    public const NAME = '[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)?';

    /** @var array<string, int[]> Functions with their smallest and largest number of values. */
    private const FUNCTIONS = [
        'sqrt' => [1, 1], 'exp' => [1, 1], 'ln' => [1, 1], 'log' => [1, 1], 'abs' => [1, 1], 'round' => [1, 2],
        'min' => [1, 10], 'max' => [1, 10],
    ];

    /** @var string[] Parts of the text that are not read yet. */
    private array $tokens;

    /** @var array<string, true> Names that occur. */
    private array $names = [];

    /** @var array Operator with its operands. */
    private readonly array $tree;

    /**
     * Constructor.
     *
     * @param string $text Calculation such as (-ka + sqrt(ka^2 + 4*ka*c)) / 2.
     * @throws variant_exception If it cannot be read.
     */
    public function __construct(
        /** @var string Calculation. */
        private readonly string $text,
    ) {
        $pattern = '~\s*(' . self::NAME . '|(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?|[-+*/^(),])\s*~A';
        $this->tokens = [];
        for ($offset = 0; $offset < strlen($text); $offset += strlen($match[0])) {
            if (strlen($text) > self::MAX_LENGTH || !preg_match($pattern, $text, $match, 0, $offset)) {
                throw $this->fail();
            }
            $this->tokens[] = $match[1];
        }
        $this->tree = $this->read_sum();
        if ($this->tokens) {
            throw $this->fail();
        }
    }

    /**
     * Names in the calculation.
     *
     * @return string[]
     */
    public function get_names(): array {
        return array_keys($this->names);
    }

    /**
     * Work out the result.
     *
     * @param array $values Values by name.
     * @return float|null Null if there is no result, as in a division by zero.
     * @throws variant_exception If a value is a text.
     */
    public function evaluate(array $values): ?float {
        try {
            $result = $this->calculate($this->tree, $values);
        } catch (\ArithmeticError $e) {
            return null;
        }
        return is_finite($result) ? $result : null;
    }

    /**
     * Error for a calculation that cannot be read.
     *
     * @return variant_exception
     */
    private function fail(): variant_exception {
        return new variant_exception('expression', $this->text);
    }

    /**
     * Take the next part of the text if it is one of these.
     *
     * @param string ...$wanted Operators.
     * @return string|null Null if something else follows.
     */
    private function take(string ...$wanted): ?string {
        return in_array($this->tokens[0] ?? null, $wanted, true) ? array_shift($this->tokens) : null;
    }

    /**
     * Read a sum.
     *
     * @return array
     */
    private function read_sum(): array {
        $left = $this->read_product();
        while ($operator = $this->take('+', '-')) {
            $left = [$operator, $left, $this->read_product()];
        }
        return $left;
    }

    /**
     * Read a product.
     *
     * @return array
     */
    private function read_product(): array {
        $left = $this->read_signed();
        while ($operator = $this->take('*', '/')) {
            $left = [$operator, $left, $this->read_signed()];
        }
        return $left;
    }

    /**
     * Read a power, possibly with a sign. The sign counts for the whole power.
     *
     * @return array
     */
    private function read_signed(): array {
        if ($sign = $this->take('+', '-')) {
            return [$sign, ['number', 0.0], $this->read_signed()];
        }
        $base = $this->read_operand();
        return $this->take('^') ? ['^', $base, $this->read_signed()] : $base;
    }

    /**
     * Read a number, a name, a function or something in brackets.
     *
     * @return array
     */
    private function read_operand(): array {
        if ($this->take('(')) {
            $inner = $this->read_sum();
            return $this->take(')') ? $inner : throw $this->fail();
        }
        $token = array_shift($this->tokens) ?? '';
        if (is_numeric($token)) {
            return ['number', (float)$token];
        }
        if (!preg_match('~^[A-Za-z]~', $token)) {
            throw $this->fail();
        }
        if ($this->take('(')) {
            return $this->read_function($token);
        }
        $this->names[$token] = true;
        return ['name', $token];
    }

    /**
     * Read the values of a function.
     *
     * @param string $name Function.
     * @return array
     */
    private function read_function(string $name): array {
        $values = [];
        do {
            $values[] = $this->read_sum();
        } while ($this->take(','));
        [$min, $max] = self::FUNCTIONS[$name] ?? [1, 0];
        if (!$this->take(')') || count($values) < $min || count($values) > $max) {
            throw $this->fail();
        }
        return [$name, ...$values];
    }

    /**
     * Work out a part.
     *
     * @param array $part Operator with its operands.
     * @param array $values Values by name.
     * @return float
     */
    private function calculate(array $part, array $values): float {
        $operator = array_shift($part);
        if ($operator === 'number') {
            return $part[0];
        }
        if ($operator === 'name') {
            $value = $values[$part[0]] ?? '';
            return is_string($value) ? throw new variant_exception('nonumber', $part[0]) : (float)$value;
        }
        $operands = array_map(fn(array $operand): float => $this->calculate($operand, $values), $part);
        return isset(self::FUNCTIONS[$operator])
            ? self::call($operator, $operands)
            : self::combine($operator, ...$operands);
    }

    /**
     * Combine two numbers.
     *
     * @param string $operator Operator.
     * @param float $left Left number.
     * @param float $right Right number.
     * @return float
     */
    private static function combine(string $operator, float $left, float $right): float {
        return match ($operator) {
            '+' => $left + $right,
            '-' => $left - $right,
            '*' => $left * $right,
            '/' => $left / $right,
            // A negative power of zero is a division by zero.
            '^' => $left === 0.0 && $right < 0 ? NAN : $left ** $right,
        };
    }

    /**
     * Result of a function.
     *
     * @param string $name Function.
     * @param float[] $values Values.
     * @return float
     */
    private static function call(string $name, array $values): float {
        return match ($name) {
            'ln' => log($values[0]),
            'log' => log10($values[0]),
            'round' => round($values[0], (int)max(-15, min(15, $values[1] ?? 0))),
            'min' => min($values),
            'max' => max($values),
            default => $name($values[0]),
        };
    }
}
