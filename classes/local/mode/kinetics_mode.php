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
 * Energy profiles, rate laws, temperature dependence, work of gases and phase diagrams.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class kinetics_mode extends parts_mode {
    /** @var array<string, class-string<part_base>> Parts by their key in the definition. */
    protected const PARTS = [
        'profile' => profile_part::class, 'rate_law' => rate_part::class, 'arrhenius' => arrhenius_part::class,
        'gas_path' => gas_part::class, 'phase_diagram' => phase_part::class, 'ice_table_cells' => cells_part::class,
    ];
}
