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
 * One atom of a molecule.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class atom {
    /**
     * Constructor.
     *
     * @param int $number Atomic number.
     * @param int $charge Formal charge.
     * @param int $hydrogens Hydrogen atoms attached that are not atoms of the graph.
     * @param int $isotope Mass number, 0 if not given.
     * @param int $source Position of the atom in the text or drawing it was read from.
     */
    public function __construct(
        /** @var int Atomic number. */
        public readonly int $number,
        /** @var int Formal charge. */
        public readonly int $charge = 0,
        /** @var int Hydrogen atoms attached that are not atoms of the graph. */
        public readonly int $hydrogens = 0,
        /** @var int Mass number, 0 if not given. */
        public readonly int $isotope = 0,
        /** @var int Position of the atom in the text or drawing it was read from. */
        public readonly int $source = 0,
    ) {
    }
}
