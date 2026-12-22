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

namespace qtype_unichem\local\equation;

use qtype_unichem\local\molecule\element;

/**
 * A formula in an equation: its atoms and its charge.
 *
 * Reads nested brackets, hydrates such as CuSO4.5H2O, charges such as ^2- and + at the end, states such as (aq), and the
 * electron e^-.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class species {
    /** @var int Largest number of atoms of one element. */
    private const MAX_COUNT = 100000;

    /** @var string Formula, charge and state. */
    private const PATTERN = '~^(?<body>[^\^+\-\s]+?)(?:\^(?<size>\d{0,2})(?<sign>[+-])|(?<plain>[+-]))?'
        . '(?<state>\((?:s|l|g|aq)\))?$~uD';

    /** @var string Tokens of a formula without charge. */
    private const TOKENS = '~\G(?:(?<symbol>[A-Z][a-z]?)(?<count>\d{0,4})|(?<open>[(\[])|(?<close>[)\]])(?<times>\d{0,4}))~';

    /**
     * Constructor.
     *
     * @param string $text Formula as it was written.
     * @param int[] $atoms Number of atoms by symbol.
     * @param int $charge Charge.
     */
    private function __construct(
        /** @var string Formula as it was written. */
        public readonly string $text,
        /** @var array<string, int> Number of atoms by symbol. */
        public readonly array $atoms,
        /** @var int Charge. */
        public readonly int $charge,
    ) {
    }

    /**
     * Read a formula.
     *
     * @param string $text Formula such as Fe2(SO4)3 or SO4^2-(aq).
     * @return self
     * @throws \moodle_exception If it cannot be read.
     */
    public static function parse(string $text): self {
        $text = strtr(trim($text), ["\u{2212}" => '-']);
        if (!preg_match(self::PATTERN, $text, $match, PREG_UNMATCHED_AS_NULL)) {
            throw new equation_exception('formula', $text);
        }
        $sign = $match['sign'] ?? $match['plain'];
        $size = ($match['size'] ?? '') === '' ? 1 : (int)$match['size'];
        $charge = $sign === null ? 0 : ($sign === '+' ? $size : -$size);
        if ($match['body'] === 'e' && $charge === -1) {
            return new self($text, [], -1);
        }
        // Fe3+ could be meant as Fe^3+, and O2- as O^2-.
        if ($match['plain'] !== null && preg_match('~^[A-Z][a-z]?\d+$~D', $match['body'])) {
            throw new equation_exception('charge', $text);
        }
        $atoms = [];
        foreach (preg_split('~[.\x{00B7}]~u', $match['body']) as $part) {
            preg_match('~^(\d{0,4})(.*)$~suD', $part, $split);
            self::add($atoms, self::count_atoms($split[2], $text), $split[1] === '' ? 1 : (int)$split[1], $text);
        }
        return new self($text, $atoms, $charge);
    }

    /**
     * Count the atoms of a formula without charge.
     *
     * @param string $body Formula.
     * @param string $text Whole formula, for messages.
     * @return array<string, int>
     */
    private static function count_atoms(string $body, string $text): array {
        $levels = [[]];
        $brackets = [];
        for ($place = 0; $place < strlen($body); $place += strlen($match[0])) {
            if (!preg_match(self::TOKENS, $body, $match, PREG_UNMATCHED_AS_NULL, $place)) {
                throw new equation_exception('formula', $text);
            }
            if ($match['open'] !== null) {
                $levels[] = [];
                $brackets[] = $match['open'] === '(' ? ')' : ']';
                continue;
            }
            $inner = [];
            if ($match['close'] !== null) {
                $inner = array_pop($brackets) === $match['close'] ? array_pop($levels) : [];
                $times = $match['times'];
            } else {
                element::get_number($match['symbol']);
                $inner[$match['symbol']] = 1;
                $times = $match['count'];
            }
            if (!$inner) {
                throw new equation_exception('formula', $text);
            }
            self::add($levels[count($levels) - 1], $inner, $times === '' ? 1 : (int)$times, $text);
        }
        if ($brackets || !$levels[0]) {
            throw new equation_exception('formula', $text);
        }
        return $levels[0];
    }

    /**
     * Add atoms to others.
     *
     * @param int[] $atoms Atoms by symbol, changed in place.
     * @param int[] $more Atoms to add.
     * @param int $times How many times.
     * @param string $text Whole formula, for messages.
     */
    private static function add(array &$atoms, array $more, int $times, string $text): void {
        foreach ($more as $symbol => $count) {
            $atoms[$symbol] = ($atoms[$symbol] ?? 0) + $count * $times;
            if ($times === 0 || $atoms[$symbol] > self::MAX_COUNT) {
                throw new equation_exception('formula', $text);
            }
        }
    }

    /**
     * Whether another formula has the same atoms and charge.
     *
     * @param self $other Other formula.
     * @return bool
     */
    public function equals(self $other): bool {
        return $this->atoms == $other->atoms && $this->charge === $other->charge;
    }
}
