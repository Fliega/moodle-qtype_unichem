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

namespace qtype_unichem\local\thermodynamics;

/**
 * Phases of a pure substance.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum phase: string {
    // Solid.
    case SOLID = 'solid';

    // Liquid.
    case LIQUID = 'liquid';

    // Gas.
    case GAS = 'gas';

    // Above the critical temperature and pressure.
    case SUPERCRITICAL = 'supercritical';

    /**
     * Name for students.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('phase_' . $this->value, 'qtype_unichem');
    }

    /**
     * Names of all phases.
     *
     * @return array<string, string> By value.
     */
    public static function get_names(): array {
        $names = [];
        foreach (self::cases() as $phase) {
            $names[$phase->value] = $phase->get_name();
        }
        return $names;
    }
}
