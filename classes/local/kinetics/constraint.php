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

namespace qtype_unichem\local\kinetics;

/**
 * Condition for energies, such as ts1 > ts2 or ts1 - reactants > 40. It is parsed and never run as code.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class constraint {
    /** @var int Longest condition. */
    private const MAX_LENGTH = 200;

    /** @var string Pattern of a sum of names and numbers. A name can end in .y. */
    private const SUM = '[+-]?\s*(?:TERM)(?:\s*[+-]\s*(?:TERM))*';

    /** @var string Pattern of a name or a number. */
    private const TERM = '[A-Za-z][A-Za-z0-9_]*(?:\.y)?|\d+(?:\.\d+)?';

    /**
     * Constructor.
     *
     * @param array $factors Factors of the names in the left side minus the right side.
     * @param float $constant Rest of the left side minus the right side.
     * @param string $operator Comparison with 0.
     */
    private function __construct(
        /** @var array<string, float> Factors of the names. */
        private readonly array $factors,
        /** @var float Rest. */
        private readonly float $constant,
        /** @var string Comparison with 0. */
        private readonly string $operator,
    ) {
    }

    /**
     * Read a condition.
     *
     * @param string $text Two sums with <, >, <=, >= or = between them.
     * @return self|null Null if it cannot be read.
     */
    public static function parse(string $text): ?self {
        $sum = str_replace('TERM', self::TERM, self::SUM);
        if (strlen($text) > self::MAX_LENGTH || !preg_match("~^\s*($sum)\s*(<=|>=|<|>|=)\s*($sum)\s*$~D", $text, $match)) {
            return null;
        }
        $factors = [];
        $constant = 0.0;
        foreach ([[$match[1], 1], [$match[3], -1]] as [$side, $sign]) {
            preg_match_all('~([+-]?)\s*(' . self::TERM . ')~', $side, $terms, PREG_SET_ORDER);
            foreach ($terms as [, $operator, $term]) {
                $factor = $operator === '-' ? -$sign : $sign;
                if (is_numeric($term)) {
                    $constant += $factor * (float)$term;
                } else {
                    $name = preg_replace('~\.y$~', '', $term);
                    $factors[$name] = ($factors[$name] ?? 0.0) + $factor;
                }
            }
        }
        return new self($factors, $constant, $match[2]);
    }

    /**
     * Names in the condition.
     *
     * @return string[]
     */
    public function get_names(): array {
        return array_keys($this->factors);
    }

    /**
     * Whether energies meet the condition.
     *
     * @param array $energies Energies by name, null if not known.
     * @param float $tolerance Largest difference that counts as equal.
     * @return bool False if an energy is not known, or the sums are too large for a number.
     */
    public function is_met(array $energies, float $tolerance): bool {
        $difference = $this->constant;
        foreach ($this->factors as $name => $factor) {
            if (!isset($energies[$name])) {
                return false;
            }
            $difference += $factor * $energies[$name];
        }
        return is_finite($difference) && match ($this->operator) {
            '<' => $difference < 0,
            '>' => $difference > 0,
            '<=' => $difference <= $tolerance,
            '>=' => $difference >= -$tolerance,
            '=' => abs($difference) <= $tolerance,
        };
    }
}
