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
 * Results of all parts of an answer.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class result {
    /**
     * Constructor.
     *
     * @param item_result[] $items Results by the id of the part.
     * @param float $negativepenalty Share of the weight of a part taken off for a wrong answer.
     */
    public function __construct(
        /** @var array<string, item_result> Results by the id of the part. */
        public readonly array $items,
        /** @var float Share of the weight of a part taken off for a wrong answer. */
        private readonly float $negativepenalty = 0.0,
    ) {
    }

    /**
     * Fraction earned for the whole answer.
     *
     * @return float From 0 to 1.
     */
    public function fraction(): float {
        $total = 0.0;
        $earned = 0.0;
        foreach ($this->items as $item) {
            $total += $item->weight;
            $earned += $item->weight * $item->fraction;
            if ($item->answered && $item->fraction <= 0) {
                $earned -= $item->weight * $this->negativepenalty;
            }
        }
        // Rounding keeps sums such as 0.1 + 0.2 + 0.7 from missing full marks.
        return $total > 0 ? max(0.0, min(1.0, round($earned / $total, 7))) : 0.0;
    }
}
