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
 * Small working examples of tasks with the mode "kinetics".
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class kinetics_starter {
    /**
     * Definition with one part.
     *
     * @param string $name Key of the part.
     * @param array $part Entry.
     * @return definition
     */
    private static function make(string $name, array $part): definition {
        return definition::from_json(json_encode(['mode' => 'kinetics', $name => $part], JSON_THROW_ON_ERROR));
    }

    /**
     * An energy profile with an intermediate.
     *
     * @return definition
     */
    public static function profile(): definition {
        $point = static fn(string $id, string $label, float $energy, array $rest = []): array =>
            ['point_id' => $id, 'label' => $label, 'energy' => $energy] + $rest;
        $text = static fn(string $name): string => get_string('starter' . $name, 'qtype_unichem');
        return self::make('profile', [
            'points' => [
                $point('reactants', $text('reactants'), 50, ['locked' => true]),
                $point('ts1', $text('transition') . ' 1', 145, ['transition' => true]),
                $point('intermediate', $text('intermediate'), 85),
                $point('ts2', $text('transition') . ' 2', 115, ['transition' => true]),
                $point('products', $text('products'), 20),
            ],
            'constraints' => ['ts1 > ts2', 'intermediate > reactants', 'products < reactants'],
            'ask' => ['points' => 4, 'order' => 1, 'barrier' => 1],
            'feedback' => '',
        ]);
    }

    /**
     * A decay of first order with its rate constant.
     *
     * @return definition
     */
    public static function rate_law(): definition {
        return self::make('rate_law', [
            'reactants' => ['N2O5'],
            'series' => [
                'times' => [0, 100, 200, 300, 400, 600],
                'concentrations' => [0.1, 0.0706, 0.0498, 0.0351, 0.0248, 0.0123],
            ],
            'concentration_unit' => 'M',
            'time_unit' => 's',
            'ask' => ['orders' => 1, 'plot' => 1, 'constant' => 2, 'half_life' => 1],
            'feedback' => '',
        ]);
    }

    /**
     * A cycle of an ideal gas.
     *
     * @return definition
     */
    public static function gas_path(): definition {
        return self::make('gas_path', [
            'gas' => 'monatomic',
            'start' => ['volume_l' => 10, 'pressure_bar' => 4],
            'steps' => [
                ['process' => 'isothermal', 'volume_l' => 20], ['process' => 'isobaric', 'volume_l' => 10],
                ['process' => 'isochoric', 'to_start' => true],
            ],
            'ask' => ['processes' => 3, 'work' => 1, 'efficiency' => 1],
            'feedback' => '',
        ]);
    }

    /**
     * The phase diagram of carbon dioxide.
     *
     * @return definition
     */
    public static function phase_diagram(): definition {
        return self::make('phase_diagram', [
            'name' => 'CO2',
            'triple' => ['temperature_k' => 216.6, 'pressure_bar' => 5.18],
            'critical' => ['temperature_k' => 304.1, 'pressure_bar' => 73.8],
            'melting_slope' => 48,
            'sublimation_heat' => 25.2,
            'points' => [['point_id' => 'room', 'temperature_k' => 298, 'pressure_bar' => 1, 'weight' => 1]],
            'ask' => ['regions' => 4, 'points' => 1, 'transition' => 1],
            'feedback' => '',
        ]);
    }
}
