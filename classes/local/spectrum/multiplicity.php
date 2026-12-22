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

namespace qtype_unichem\local\spectrum;

/**
 * Splitting of a proton signal, such as t, dd or br s.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class multiplicity {
    /** @var float Coupling constant in Hz that is drawn if none is given. */
    private const USUAL_COUPLING = 7.0;

    /** @var array<string, int> Number of equal couplings by code. */
    private const COUNTS = [
        's' => 0, 'd' => 1, 't' => 2, 'q' => 3, 'quint' => 4, 'sext' => 5, 'sept' => 6, 'oct' => 7, 'non' => 8,
    ];

    /** @var array<string, string> Codes by their name in words. */
    private const NAMES = [
        'singlet' => 's', 'doublet' => 'd', 'triplet' => 't', 'quartet' => 'q', 'quintet' => 'quint', 'sextet' => 'sext',
        'septet' => 'sept', 'heptet' => 'sept', 'octet' => 'oct', 'nonet' => 'non', 'multiplet' => 'm',
    ];

    /**
     * Constructor.
     *
     * @param string $code Code as people write it.
     * @param int[] $counts Number of equal couplings, one entry for each coupling constant.
     * @param bool $broad Whether the signal is broad.
     */
    private function __construct(
        /** @var string Code as people write it. */
        public readonly string $code,
        /** @var int[] Number of equal couplings for each coupling constant. */
        private readonly array $counts,
        /** @var bool Whether the signal is broad. */
        public readonly bool $broad,
    ) {
    }

    /**
     * Read a code or a name.
     *
     * @param string $text Text such as t, triplet, dd or br s.
     * @return self|null Null if it is not known.
     */
    public static function parse(string $text): ?self {
        $text = strtolower(trim($text));
        $broad = (bool)preg_match('~^(?:br|broad)\.?(?:\s+|$)~', $text, $matches);
        $code = $broad ? substr($text, strlen($matches[0])) : $text;
        $code = self::NAMES[$code] ?? ($code === '' && $broad ? 's' : $code);
        $prefix = $broad ? 'br ' : '';
        if (isset(self::COUNTS[$code])) {
            return new self($prefix . $code, $code === 's' ? [] : [self::COUNTS[$code]], $broad);
        }
        if ($code === 'm') {
            return new self($prefix . 'm', [], $broad);
        }
        if (!preg_match('~^[dtq]{2,4}$~D', $code)) {
            return null;
        }
        return new self($prefix . $code, array_map(static fn(string $one): int => self::COUNTS[$one], str_split($code)), $broad);
    }

    /**
     * Number of different coupling constants.
     *
     * @return int
     */
    public function count_couplings(): int {
        return count($this->counts);
    }

    /**
     * Lines of the signal.
     *
     * @param float[] $couplings Coupling constants in Hz, possibly none.
     * @return array[] Distance from the middle in Hz and share of the area.
     */
    public function get_lines(array $couplings): array {
        $counts = $this->counts;
        if (str_ends_with($this->code, 'm')) {
            // The shape of a multiplet is not known, so a typical one is drawn.
            [$counts, $couplings] = [[2, 3], [7.0, 2.3]];
        }
        $lines = [[0.0, 1.0]];
        foreach ($counts as $index => $count) {
            $coupling = $couplings[$index] ?? self::USUAL_COUPLING;
            for ($step = 0; $step < $count; $step++) {
                $split = [];
                foreach ($lines as [$place, $share]) {
                    foreach ([-0.5, 0.5] as $side) {
                        $next = $place + $side * $coupling;
                        $key = sprintf('%.4F', $next);
                        $split[$key] = [$next, ($split[$key][1] ?? 0.0) + $share / 2];
                    }
                }
                $lines = array_values($split);
            }
        }
        return $lines;
    }
}
