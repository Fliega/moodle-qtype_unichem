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

namespace qtype_unichem\local\molecule;

/**
 * A curved arrow that shows where electrons go.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class arrow {
    /** @var int Largest number of arrows in a drawing. */
    public const MAX_ARROWS = 8;

    /**
     * Constructor.
     *
     * @param bool $half Whether it has half a head and moves one electron instead of two.
     * @param int[] $source Atom whose nonbonding electrons move, or both atoms of the bond whose electrons move.
     * @param int[] $sink Atom the electrons go to, or both atoms of the bond they strengthen.
     */
    public function __construct(
        /** @var bool Whether it moves one electron instead of two. */
        public readonly bool $half,
        /** @var int[] One atom, or both atoms of a bond. */
        public readonly array $source,
        /** @var int[] One atom, or both atoms of a bond. */
        public readonly array $sink,
    ) {
    }

    /**
     * The arrow in the other direction.
     *
     * @return self
     */
    public function reverse(): self {
        return new self($this->half, $this->sink, $this->source);
    }

    /**
     * The arrow with another end.
     *
     * @param int[] $sink One atom, or both atoms of a bond.
     * @return self
     */
    public function with_sink(array $sink): self {
        return new self($this->half, $this->source, $sink);
    }
}
