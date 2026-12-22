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
 * Limits the work for finding one canonical form, so that no answer can keep the server busy.
 *
 * It counts steps instead of time: a regrade on a slower server gives the same result.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class work_budget {
    /** @var int Atoms that can be looked at for one canonical form; one to a few seconds. */
    private const MAX_WORK = 2000000;

    /** @var int Atoms looked at so far. */
    private int $work = 0;

    /**
     * Count work.
     *
     * @param int $atoms Atoms that are looked at.
     * @throws molecule_exception If it is too much.
     */
    public function spend(int $atoms): void {
        $this->work += $atoms;
        if ($this->work > self::MAX_WORK) {
            throw new molecule_exception('complex');
        }
    }
}
