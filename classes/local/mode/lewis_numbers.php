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
 * Reads and writes the numbers in a Lewis structure.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lewis_numbers {
    /** @var string Bond orders. */
    public const ORDER = '~^[123]$~D';

    /** @var string Numbers of electrons at an atom. */
    public const COUNT = '~^\d{1,2}$~D';

    /** @var string Number of valence electrons of a molecule. */
    public const TOTAL = '~^\d{1,4}$~D';

    /** @var string Formal charges, with the sign before or after the number. */
    private const CHARGE = '~^(?:(?<before>[+-]?)(?<size>\d)|(?<number>\d?)(?<after>[+-]))$~D';

    /**
     * Write a formal charge.
     *
     * @param int $charge Charge.
     * @return string
     */
    public static function write_charge(int $charge): string {
        return ($charge > 0 ? '+' : '') . $charge;
    }

    /**
     * Read a formal charge.
     *
     * @param string $text Text such as +1, 1+, - or 0.
     * @return int|null Null if it cannot be read.
     */
    public static function read_charge(string $text): ?int {
        if (!preg_match(self::CHARGE, strtr($text, ["\u{2212}" => '-']), $match, PREG_UNMATCHED_AS_NULL)) {
            return null;
        }
        $size = (int)($match['size'] ?? ($match['number'] === '' ? 1 : $match['number']));
        return ($match['before'] ?? $match['after']) === '-' ? -$size : $size;
    }

    /**
     * Read whole numbers. Empty texts get a default value.
     *
     * @param string[] $texts Texts.
     * @param string $pattern Pattern of a number, one of the constants.
     * @param int $default Value of an empty text.
     * @return int[]|null Null if one cannot be read.
     */
    public static function read_all(array $texts, string $pattern, int $default): ?array {
        $numbers = [];
        foreach ($texts as $index => $text) {
            if ($text !== '' && !preg_match($pattern, $text)) {
                return null;
            }
            $numbers[$index] = $text === '' ? $default : (int)$text;
        }
        return $numbers;
    }
}
