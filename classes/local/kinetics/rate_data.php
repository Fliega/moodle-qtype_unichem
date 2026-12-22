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

namespace qtype_unichem\local\kinetics;

/**
 * Measurements that determine a rate law.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface rate_data {
    /**
     * Orders that fit the measurements.
     *
     * @return float[]|null Order in each reactant, null if the measurements do not determine them clearly.
     */
    public function get_orders(): ?array;

    /**
     * Rate constant that fits best with given orders.
     *
     * @param float[] $orders Order in each reactant.
     * @return float|null Null if there is none for these orders.
     */
    public function get_constant(array $orders): ?float;
}
