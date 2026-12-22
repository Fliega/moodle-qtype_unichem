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

namespace qtype_unichem\local\quantity;

/**
 * Reads units such as kJ/mol, J mol-1 K-1, mol·L^-1 or J/(mol K).
 *
 * Multiplication binds tighter than division: J/mol K is read as J/(mol K), which is what people mean by it.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class unit_parser {
    /** @var int Longest unit that is read. */
    private const MAX_LENGTH = 60;

    /** @var int Largest exponent. */
    private const MAX_POWER = 9;

    /** @var array<string, array> Units with their factor to SI and the exponents of m, kg, s, A, K and mol. */
    private const UNITS = [
        'm' => [1, [1, 0, 0, 0, 0, 0]],
        'g' => [1e-3, [0, 1, 0, 0, 0, 0]],
        's' => [1, [0, 0, 1, 0, 0, 0]],
        'A' => [1, [0, 0, 0, 1, 0, 0]],
        'K' => [1, [0, 0, 0, 0, 1, 0]],
        'mol' => [1, [0, 0, 0, 0, 0, 1]],
        'L' => [1e-3, [3, 0, 0, 0, 0, 0]],
        'l' => [1e-3, [3, 0, 0, 0, 0, 0]],
        'M' => [1e3, [-3, 0, 0, 0, 0, 1]],
        'J' => [1, [2, 1, -2, 0, 0, 0]],
        'cal' => [4.184, [2, 1, -2, 0, 0, 0]],
        'eV' => [1.602176634e-19, [2, 1, -2, 0, 0, 0]],
        'Pa' => [1, [-1, 1, -2, 0, 0, 0]],
        'bar' => [1e5, [-1, 1, -2, 0, 0, 0]],
        'N' => [1, [1, 1, -2, 0, 0, 0]],
        'W' => [1, [2, 1, -3, 0, 0, 0]],
        'C' => [1, [0, 0, 1, 1, 0, 0]],
        'V' => [1, [2, 1, -3, -1, 0, 0]],
        'S' => [1, [-2, -1, 3, 2, 0, 0]],
        'Hz' => [1, [0, 0, -1, 0, 0, 0]],
        'Da' => [1.66053906660e-27, [0, 1, 0, 0, 0, 0]],
    ];

    /** @var array<string, array> Units that take no prefix. */
    private const PLAIN_UNITS = [
        'u' => [1.66053906660e-27, [0, 1, 0, 0, 0, 0]],
        'min' => [60, [0, 0, 1, 0, 0, 0]],
        'h' => [3600, [0, 0, 1, 0, 0, 0]],
        'd' => [86400, [0, 0, 1, 0, 0, 0]],
        'atm' => [101325, [-1, 1, -2, 0, 0, 0]],
        'Torr' => [101325 / 760, [-1, 1, -2, 0, 0, 0]],
        'torr' => [101325 / 760, [-1, 1, -2, 0, 0, 0]],
        'mmHg' => [133.322387415, [-1, 1, -2, 0, 0, 0]],
        '%' => [1e-2, [0, 0, 0, 0, 0, 0]],
        'ppm' => [1e-6, [0, 0, 0, 0, 0, 0]],
        'ppb' => [1e-9, [0, 0, 0, 0, 0, 0]],
    ];

    /** @var array<string, float> Prefixes. */
    private const PREFIXES = [
        'T' => 1e12, 'G' => 1e9, 'M' => 1e6, 'k' => 1e3, 'h' => 1e2, 'd' => 1e-1, 'c' => 1e-2, 'm' => 1e-3, 'µ' => 1e-6,
        'u' => 1e-6, 'n' => 1e-9, 'p' => 1e-12, 'f' => 1e-15,
    ];

    /** @var string[] Remaining tokens. */
    private array $tokens;

    /**
     * Constructor.
     *
     * @param string[] $tokens Tokens.
     */
    private function __construct(array $tokens) {
        $this->tokens = $tokens;
    }

    /**
     * Read a unit.
     *
     * @param string $text Unit; empty for a plain number.
     * @return unit|null Null if it is not a known unit.
     */
    public static function parse(string $text): ?unit {
        $text = trim(str_replace("\u{03BC}", "\u{00B5}", $text));
        if ($text === '') {
            return self::one();
        }
        if ($text === '°C' || $text === 'degC') {
            return new unit(1.0, self::UNITS['K'][1], 273.15);
        }
        $tokens = self::tokenise($text);
        if ($tokens === null) {
            return null;
        }
        $parser = new self($tokens);
        $unit = $parser->read_quotient();
        return $parser->tokens ? null : $unit;
    }

    /**
     * Split a unit into tokens.
     *
     * @param string $text Unit.
     * @return string[]|null Null if there are characters that cannot be part of a unit.
     */
    private static function tokenise(string $text): ?array {
        if (\core_text::strlen($text) > self::MAX_LENGTH) {
            return null;
        }
        $pattern = '[A-Za-zµ%]+|[+-]?\d+|[/()^·*.]';
        if (!preg_match("~^(?:\s*(?:$pattern))+\s*$~u", $text)) {
            return null;
        }
        preg_match_all("~$pattern~u", $text, $matches);
        return $matches[0];
    }

    /**
     * Read products separated by slashes.
     *
     * @return unit|null
     */
    private function read_quotient(): ?unit {
        $unit = $this->read_product();
        while ($unit !== null && $this->accept('/')) {
            $divisor = $this->read_product();
            $unit = $divisor === null ? null : $unit->times($divisor, -1);
        }
        return $unit;
    }

    /**
     * Read factors separated by spaces, dots or stars.
     *
     * @return unit|null
     */
    private function read_product(): ?unit {
        $unit = $this->read_factor();
        while ($unit !== null && $this->tokens && !in_array($this->tokens[0], ['/', ')'], true)) {
            $this->accept('·', '*', '.');
            $factor = $this->read_factor();
            $unit = $factor === null ? null : $unit->times($factor, 1);
        }
        return $unit;
    }

    /**
     * Read a unit symbol or a bracket, with its exponent.
     *
     * @return unit|null
     */
    private function read_factor(): ?unit {
        if ($this->accept('1')) {
            return self::one();
        }
        if ($this->accept('(')) {
            $unit = $this->read_quotient();
            if (!$this->accept(')')) {
                return null;
            }
        } else {
            $unit = self::find((string)array_shift($this->tokens));
        }
        $power = $this->read_power();
        return $unit === null || $power === null ? null : self::one()->times($unit, $power);
    }

    /**
     * Read an exponent.
     *
     * @return int|null 1 if there is none, null if it is not valid.
     */
    private function read_power(): ?int {
        $marked = $this->accept('^');
        $bracket = $marked && $this->accept('(');
        if (!preg_match('~^[+-]?\d+$~', $this->tokens[0] ?? '')) {
            return $marked ? null : 1;
        }
        $power = (int)array_shift($this->tokens);
        if ($bracket && !$this->accept(')')) {
            return null;
        }
        return abs($power) > self::MAX_POWER ? null : $power;
    }

    /**
     * Take the next token if it is one of those given.
     *
     * @param string ...$tokens Tokens.
     * @return bool Whether it was taken.
     */
    private function accept(string ...$tokens): bool {
        if (!in_array($this->tokens[0] ?? null, $tokens, true)) {
            return false;
        }
        array_shift($this->tokens);
        return true;
    }

    /**
     * Find a unit symbol, with or without a prefix.
     *
     * @param string $symbol Symbol.
     * @return unit|null
     */
    private static function find(string $symbol): ?unit {
        $unit = self::UNITS[$symbol] ?? self::PLAIN_UNITS[$symbol] ?? null;
        if ($unit !== null) {
            return new unit((float)$unit[0], $unit[1]);
        }
        $prefix = self::PREFIXES[\core_text::substr($symbol, 0, 1)] ?? null;
        $unit = self::UNITS[\core_text::substr($symbol, 1)] ?? null;
        return $prefix === null || $unit === null ? null : new unit($prefix * $unit[0], $unit[1]);
    }

    /**
     * The unit of plain numbers.
     *
     * @return unit
     */
    private static function one(): unit {
        return new unit(1.0, [0, 0, 0, 0, 0, 0]);
    }
}
