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
 * A number with a unit as somebody typed it.
 *
 * Reading does not depend on the language of the reader, so a regrade by somebody else gives the same result.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quantity {
    /** @var int Longest text that is read. */
    public const MAX_LENGTH = 100;

    /** @var array<string, string> Characters with a plain equivalent. */
    private const PLAIN = [
        '⁰' => '0', '¹' => '1', '²' => '2', '³' => '3', '⁴' => '4', '⁵' => '5', '⁶' => '6', '⁷' => '7', '⁸' => '8',
        '⁹' => '9', '⁻' => '-', '⁺' => '+', "\u{2212}" => '-', "\u{2013}" => '-', "\u{00A0}" => ' ', "\u{202F}" => ' ',
        "\u{22C5}" => '·',
    ];

    /**
     * Constructor.
     *
     * @param float $value Value.
     * @param string $mantissa Digits as typed, with a decimal point and without a power of ten.
     * @param string $unit Unit as typed, possibly empty or unknown.
     */
    private function __construct(
        /** @var float Value. */
        public readonly float $value,
        /** @var string Digits as typed, with a decimal point and without a power of ten. */
        public readonly string $mantissa,
        /** @var string Unit as typed. */
        public readonly string $unit,
    ) {
    }

    /**
     * Read a quantity such as 0.250 M, 2.1e-3, 2.1 x 10^-3 mol/L or 0,25 M.
     *
     * @param string $text Text.
     * @return self|null Null if it does not start with a number that can be read without doubt.
     */
    public static function parse(string $text): ?self {
        if (\core_text::strlen($text) > self::MAX_LENGTH) {
            return null;
        }
        $text = self::replace_decimal_comma(trim(strtr($text, self::PLAIN)));
        $pattern = '~^([+-]?(?:\d+\.?\d*|\.\d+))'
            . '(?:[eE]([+-]?\d+)|\s*[x×*·]\s*10\s*(?:\^\s*)?\(?([+-]?\d+)\)?)?'
            // A unit can start with a 1, as in 1/s.
            . '\s*+(?:(?<=\s)(?=1\s*/)|(?![\d.,]))(.*)$~u';
        if ($text === null || !preg_match($pattern, $text, $matches)) {
            return null;
        }
        $exponent = $matches[2] !== '' ? $matches[2] : $matches[3];
        $value = (float)($matches[1] . ($exponent === '' ? '' : 'e' . $exponent));
        return is_finite($value) ? new self($value, $matches[1], trim($matches[4])) : null;
    }

    /**
     * Whether the value is written with a number of significant figures.
     *
     * Zeros at the end of a number without a decimal point may or may not be significant, so both readings count.
     *
     * @param int $wanted Number of significant figures; for logarithmic quantities, of decimal places.
     * @param int $tolerance Accepted difference.
     * @param bool $logarithmic Whether the quantity is logarithmic, such as a pH.
     * @return bool
     */
    public function has_significant_figures(int $wanted, int $tolerance = 0, bool $logarithmic = false): bool {
        [$min, $max] = $logarithmic ? $this->count_decimals() : $this->count_figures();
        return $max >= $wanted - $tolerance && $min <= $wanted + $tolerance;
    }

    /**
     * Smallest and largest number of significant figures.
     *
     * @return int[]
     */
    private function count_figures(): array {
        $digits = ltrim(str_replace('.', '', ltrim($this->mantissa, '+-')), '0');
        if ($digits === '') {
            return [0, PHP_INT_MAX];
        }
        $max = strlen($digits);
        return [str_contains($this->mantissa, '.') ? $max : strlen(rtrim($digits, '0')), $max];
    }

    /**
     * Number of decimal places, twice.
     *
     * @return int[]
     */
    private function count_decimals(): array {
        $decimals = strlen(explode('.', $this->mantissa)[1] ?? '');
        return [$decimals, $decimals];
    }

    /**
     * Turn a decimal comma into a point.
     *
     * @param string $text Text.
     * @return string|null Null if the comma could also separate thousands, as in 1,000.
     */
    private static function replace_decimal_comma(string $text): ?string {
        if (!preg_match('~^([+-]?)(\d*),(\d++)(?![.,])(.*)$~us', $text, $matches)) {
            return $text;
        }
        [, $sign, $whole, $decimals, $rest] = $matches;
        if (strlen($decimals) === 3 && strlen($whole) <= 3 && ltrim($whole, '0') !== '') {
            return null;
        }
        return $sign . $whole . '.' . $decimals . $rest;
    }
}
