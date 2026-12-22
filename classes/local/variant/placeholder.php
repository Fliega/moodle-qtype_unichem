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

use qtype_unichem\output\formula;

/**
 * Puts values in the place of {{name}}, {{name:3}} (significant figures), {{name:.2}} (decimal places) and
 * {{name:formula}}.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class placeholder {
    /** @var string Pattern of a placeholder. */
    private const PATTERN = '~\{\{\s*(' . expression::NAME . ')\s*(?::\s*(\.?\d{1,2}|formula)\s*)?\}\}~';

    /** @var string[] Properties of a definition that are always text, so a number alone must not stay a number. */
    private const TEXTS = [
        'given', 'label', 'row', 'column', 'name', 'feedback', 'reagents', 'reaction_display', 'solvent', 'molecular_formula',
        'code',
    ];

    /** @var string[] Raised digits. */
    private const RAISED = [
        '-' => '⁻', '0' => '⁰', '1' => '¹', '2' => '²', '3' => '³', '4' => '⁴', '5' => '⁵', '6' => '⁶', '7' => '⁷', '8' => '⁸',
        '9' => '⁹',
    ];

    /**
     * Names in a text.
     *
     * @param string $text Text.
     * @return string[]
     */
    public static function get_names(string $text): array {
        preg_match_all(self::PATTERN, $text, $matches);
        return array_values(array_unique($matches[1]));
    }

    /**
     * Fill in a text with HTML or Markdown.
     *
     * @param string $text Text.
     * @param array $values Values by name.
     * @return string Placeholders with other names stay as they are.
     */
    public static function fill_text(string $text, array $values): string {
        return preg_replace_callback(self::PATTERN, static function (array $match) use ($values): string {
            $value = $values[$match[1]] ?? null;
            if ($value === null) {
                return $match[0];
            }
            $text = self::format($value, $match[2] ?? '');
            return ($match[2] ?? '') === 'formula' ? formula::to_html($text) : s($text);
        }, $text);
    }

    /**
     * Fill in a definition.
     *
     * @param mixed $data Definition or a part of it.
     * @param array $values Values by name.
     * @param string|int $key Key of the part.
     * @return mixed
     * @throws variant_exception If a name is not known.
     */
    public static function fill(mixed $data, array $values, string|int $key = ''): mixed {
        if (is_array($data)) {
            foreach ($data as $name => $part) {
                $data[$name] = self::fill($part, $values, $name);
            }
            return $data;
        }
        if (!is_string($data) || !str_contains($data, '{{')) {
            return $data;
        }
        if (preg_match(self::PATTERN, $data, $match) && $match[0] === $data && !isset($match[2])) {
            $value = $values[$match[1]] ?? throw new variant_exception('unknown', $match[1]);
            if (!is_string($value) && !in_array($key, self::TEXTS, true)) {
                return self::to_number($value);
            }
        }
        return preg_replace_callback(
            self::PATTERN,
            static fn(array $match): string => self::format(
                $values[$match[1]] ?? throw new variant_exception('unknown', $match[1]),
                $match[2] ?? ''
            ),
            $data
        );
    }

    /**
     * A number without the noise of calculations. Whole numbers become integers, as some properties need them.
     *
     * @param int|float $value Number.
     * @return int|float
     */
    private static function to_number(int|float $value): int|float {
        $value = (float)sprintf('%.12e', $value);
        return $value === floor($value) && abs($value) < 1e15 ? (int)$value : $value;
    }

    /**
     * Write a value.
     *
     * @param int|float|string $value Value.
     * @param string $format Number of significant figures, decimal places after a point, or something else for neither.
     * @return string
     */
    public static function format(int|float|string $value, string $format = ''): string {
        if (is_string($value)) {
            return $value;
        }
        if (preg_match('~^\.\d+$~D', $format)) {
            return self::drop_sign(sprintf('%.' . min(15, (int)substr($format, 1)) . 'F', $value));
        }
        $figures = is_numeric($format) ? max(1, min(15, (int)$format)) : null;
        [$digits, $exponent] = explode('e', sprintf('%.' . (($figures ?? 12) - 1) . 'e', $value));
        $exponent = (int)$exponent;
        if ($exponent < -4 || $exponent > 5) {
            $digits = $figures === null ? self::drop_zeros($digits) : $digits;
            return $digits . ' × 10' . strtr((string)$exponent, self::RAISED);
        }
        // Rounded first, as 1234 with three figures is 1230.
        $text = sprintf('%.' . max(0, ($figures ?? 12) - 1 - $exponent) . 'F', (float)"{$digits}e$exponent");
        return self::drop_sign($figures === null ? self::drop_zeros($text) : $text);
    }

    /**
     * Remove zeros at the end of the decimal places.
     *
     * @param string $text Number.
     * @return string
     */
    private static function drop_zeros(string $text): string {
        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    /**
     * Remove the sign of zero.
     *
     * @param string $text Number.
     * @return string
     */
    private static function drop_sign(string $text): string {
        return (float)$text === 0.0 ? ltrim($text, '-') : $text;
    }
}
