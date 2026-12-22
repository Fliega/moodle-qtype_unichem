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
 * A comparison of two calculations that a combination of values must meet.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class condition {
    /** @var float Largest relative difference of numbers that count as equal. */
    private const EPSILON = 1e-9;

    /** @var expression Left side. */
    private readonly expression $left;

    /** @var string Comparison. */
    private readonly string $operator;

    /** @var expression Right side. */
    private readonly expression $right;

    /**
     * Constructor.
     *
     * @param string $text Two calculations with <, >, <=, >=, = or != between them.
     * @throws variant_exception If it cannot be read.
     */
    public function __construct(string $text) {
        $sides = preg_split('~(<=|>=|!=|<|>|=)~', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (count($sides) !== 3) {
            throw new variant_exception('condition', $text);
        }
        $this->left = new expression($sides[0]);
        $this->operator = $sides[1];
        $this->right = new expression($sides[2]);
    }

    /**
     * Names in the condition.
     *
     * @return string[]
     */
    public function get_names(): array {
        return array_merge($this->left->get_names(), $this->right->get_names());
    }

    /**
     * Whether values meet the condition.
     *
     * @param array $values Values by name.
     * @return bool False if a side has no result.
     * @throws variant_exception If a value is a text.
     */
    public function is_met(array $values): bool {
        $left = $this->left->evaluate($values);
        $right = $this->right->evaluate($values);
        if ($left === null || $right === null) {
            return false;
        }
        $isequal = abs($left - $right) <= self::EPSILON * max(abs($left), abs($right));
        return match ($this->operator) {
            '=' => $isequal,
            '!=' => !$isequal,
            '<=' => $isequal || $left < $right,
            '>=' => $isequal || $left > $right,
            '<' => !$isequal && $left < $right,
            '>' => !$isequal && $left > $right,
        };
    }
}
