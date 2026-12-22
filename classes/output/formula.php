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

namespace qtype_unichem\output;

/**
 * Writes formulas and equations typed as plain text with subscripts, superscripts and arrows.
 *
 * Charges of more than one need a caret, as in SO4^2-, because Fe3+ and NH4+ cannot be told apart otherwise.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class formula {
    /** @var array<string, string> Arrows. */
    private const ARROWS = ['<=>' => '⇌', '<->' => '↔', '->' => '→', '=>' => '→'];

    /** @var array<string, string> Raised characters of charges. */
    private const RAISED = [
        '0' => '⁰', '1' => '¹', '2' => '²', '3' => '³', '4' => '⁴', '5' => '⁵', '6' => '⁶', '7' => '⁷', '8' => '⁸', '9' => '⁹',
        '+' => '⁺', "\u{2212}" => '⁻',
    ];

    /**
     * Convert plain text to HTML.
     *
     * @param string $text Text such as 2 H2(g) + O2(g) -> 2 H2O(l).
     * @return string HTML, escaped.
     */
    public static function to_html(string $text): string {
        $html = '';
        foreach (preg_split('~(\s+|[,;](?=\s|$))~u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            $html .= self::ARROWS[$part] ?? self::format_species($part);
        }
        return $html;
    }

    /**
     * Convert plain text for places that cannot hold HTML, such as choices and pictures.
     *
     * @param string $text Text such as SO4^2-.
     * @return string Text with raised and lowered characters, not escaped.
     */
    public static function to_unicode(string $text): string {
        $replace = static fn(string $html, string $tag, callable $change): string =>
            preg_replace_callback("~<$tag>(.*?)</$tag>~u", static fn(array $match): string => $change($match[1]), $html);
        $lower = static fn(string $digits): string => implode('', array_map(
            static fn(string $digit): string => mb_chr(0x2080 + (int)$digit),
            str_split($digits)
        ));
        $raise = static fn(string $charge): string => strtr($charge, self::RAISED);
        $html = $replace($replace(self::to_html($text), 'sub', $lower), 'sup', $raise);
        return html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Format one formula.
     *
     * @param string $text Formula without spaces.
     * @return string HTML, escaped.
     */
    private static function format_species(string $text): string {
        $pattern = '~^(\d*)([A-Za-z(\[][^\^]*?)(?:\^(\d*[+-])|([+-]))?(\((?:s|l|g|aq)\))?$~u';
        if (!preg_match($pattern, $text, $matches)) {
            return s($text);
        }
        $charge = ($matches[3] ?? '') . ($matches[4] ?? '');
        return $matches[1]
            . preg_replace('~(?<=[A-Za-z)\]])\d+~', '<sub>$0</sub>', s($matches[2]))
            . ($charge === '' ? '' : '<sup>' . str_replace('-', "\u{2212}", $charge) . '</sup>')
            . ($matches[5] ?? '');
    }
}
