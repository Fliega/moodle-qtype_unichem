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
 * A bond between two atoms.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class bond {
    /** @var int Type of a delocalised bond. Molecules hold whole orders; this appears only while reading and comparing. */
    public const AROMATIC = 4;

    /**
     * Constructor.
     *
     * @param int $from Index of the first atom.
     * @param int $to Index of the second atom.
     * @param int $order Bond order from 1 to 3.
     */
    public function __construct(
        /** @var int Index of the first atom. */
        public readonly int $from,
        /** @var int Index of the second atom. */
        public readonly int $to,
        /** @var int Bond order from 1 to 3. */
        public readonly int $order,
    ) {
    }
}
