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

namespace qtype_unichem\local\studio;

use qtype_unichem\local\complex\crystal_field;
use qtype_unichem\local\complex\geometry;
use qtype_unichem\local\mode\definition;
use qtype_unichem\local\molecule\reagent;
use qtype_unichem\local\spectrum\spectrum_type;
use qtype_unichem\local\thermodynamics\gas_path;

/**
 * Describes the fields of all parts for the visual editor.
 *
 * The validators of the modes stay in charge. Properties that are not described here are kept as they are.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class schema {
    /** @var array<string, string> Entry of the library that a new part is taken from. */
    private const STARTS = [
        'ice_table_cells' => 'dilution', 'equation' => 'redox_acidic', 'lewis' => 'lewis_co2', 'drawing' => 'stereocentre',
        'steps' => 'substitution', 'spectra' => 'proton_spectrum', 'titration' => 'titration', 'complex' => 'octahedral_complex',
        'crystal_field' => 'octahedral_complex', 'profile' => 'energy_profile', 'rate_law' => 'rate_law',
        'arrhenius' => 'arrhenius', 'gas_path' => 'gas_cycle', 'phase_diagram' => 'phase_diagram',
    ];

    /**
     * Name of a part for authors.
     *
     * @param string $part Key of the part.
     * @return string
     */
    public static function get_part_label(string $part): string {
        return get_string('studio_' . $part, 'qtype_unichem');
    }

    /**
     * Texts of choices.
     *
     * @param string $prefix Start of the names of the language strings.
     * @param string[] $values Values, the ends of these names.
     * @return array<string, string>
     */
    private static function texts(string $prefix, array $values): array {
        return array_combine($values, array_map(
            static fn(string $value): string => get_string($prefix . $value, 'qtype_unichem'),
            $values
        ));
    }

    /**
     * Description of all modes and parts.
     *
     * @return array Modes with label and the names of their parts, parts by name with field and start, sites, and reaction,
     *     a label.
     */
    public static function export(): array {
        $modes = [];
        foreach (definition::get_modes() as $mode => $parts) {
            $modes[$mode] = ['label' => get_string('mode_' . $mode, 'qtype_unichem'), 'parts' => $parts];
        }
        $parts = [];
        foreach (self::STARTS as $part => $entry) {
            $example = json_decode(library::get($entry)->get_definition_json(), true);
            $parts[$part] = ['field' => self::describe($part), 'start' => $example[$part]];
        }
        return [
            'modes' => $modes, 'parts' => $parts, 'sites' => self::export_sites(),
            'reaction' => get_string('studio_reaction_display', 'qtype_unichem'),
        ];
    }

    /**
     * Positions of all geometries.
     *
     * @return array<string, array[]> Positions with value and text by geometry.
     */
    private static function export_sites(): array {
        $sites = [];
        foreach (geometry::cases() as $geometry) {
            $sites[$geometry->value] = array_map(
                static fn(string $site): array => ['value' => $site, 'text' => geometry::get_site_label($site)],
                $geometry->get_site_names()
            );
        }
        return $sites;
    }

    /**
     * The field of a part.
     *
     * @param string $part Key of the part.
     * @return array
     */
    private static function describe(string $part): array {
        return match ($part) {
            'ice_table_cells' => self::describe_cells(),
            'equation' => field::group($part, self::describe_equation()),
            'lewis' => field::group($part, self::describe_lewis()),
            'drawing' => field::group($part, [...self::describe_drawing(), ...self::describe_mistakes()]),
            'steps' => self::describe_steps(),
            'spectra' => self::describe_spectra(),
            'titration' => field::group($part, self::describe_titration()),
            'complex' => field::group($part, self::describe_complex()),
            'crystal_field' => field::group($part, self::describe_crystal_field()),
            'profile' => field::group($part, self::describe_profile()),
            'rate_law' => field::group($part, self::describe_rate_law()),
            'arrhenius' => field::group($part, self::describe_arrhenius()),
            'gas_path' => field::group($part, self::describe_gas_path()),
            'phase_diagram' => field::group($part, self::describe_phase_diagram()),
        };
    }

    /**
     * Cells of a table and single results.
     *
     * @return array
     */
    private static function describe_cells(): array {
        $fields = [
            ...field::all('text', 'cell_id', 'label', 'row', 'column', 'given', 'expected', 'unit'), field::flag('unit_shown'),
            ...field::all('number', 'sigfigs', 'weight', 'tolerance'), field::make('area', 'feedback'),
        ];
        $start = [
            'cell_id' => 'result', 'label' => get_string('studio_newresult', 'qtype_unichem'), 'expected' => '', 'unit' => '',
        ];
        return ['kind' => 'cells'] + field::entries(
            'ice_table_cells',
            $fields,
            $start,
            ['row', 'column', 'label', 'given', 'expected', 'unit'],
            'cell_id'
        );
    }

    /**
     * Equation to balance.
     *
     * @return array[]
     */
    private static function describe_equation(): array {
        return [
            field::make('text', 'reaction'), field::choice('medium', self::texts('medium_', ['none', 'acidic', 'basic']), 'none'),
            field::flag('reduced', true), field::make('number', 'weight'), field::make('area', 'feedback'),
        ];
    }

    /**
     * Lewis structure.
     *
     * @return array[]
     */
    private static function describe_lewis(): array {
        return [
            field::make('text', 'name'), field::make('smiles', 'structures'),
            field::ask(self::texts('lewis', ['electrons', 'structure', 'charges']), 'structure'), field::make('area', 'feedback'),
        ];
    }

    /**
     * What all structures to draw have in common.
     *
     * @return array[]
     */
    private static function describe_drawing(): array {
        return [
            field::make('text', 'name'), field::make('structures', 'structures'), field::make('drawing', 'initial_canvas'),
            field::flag('resonance'), field::make('number', 'weight'), field::make('area', 'feedback'),
        ];
    }

    /**
     * Typical mistakes.
     *
     * @return array[] One field.
     */
    private static function describe_mistakes(): array {
        $fields = [field::make('text', 'code'), field::make('structure', 'structure'), field::make('area', 'feedback')];
        return [field::entries('misconceptions', $fields, ['code' => 'MISTAKE', 'structure' => ''], ['code'], 'code')];
    }

    /**
     * Steps of a mechanism or synthesis.
     *
     * @return array
     */
    private static function describe_steps(): array {
        $reagents = array_combine(reagent::get_names(), reagent::get_names());
        $fields = [
            field::choice('task', self::texts('task_', ['arrows', 'structure', 'both']), 'structure'),
            field::make('text', 'reagents'), ...self::describe_drawing(), field::choice('transform', $reagents),
            ...self::describe_mistakes(),
        ];
        return field::entries('steps', $fields, ['name' => '', 'structures' => ['']], ['name', 'reagents']);
    }

    /**
     * Spectra with their peaks.
     *
     * @return array
     */
    private static function describe_spectra(): array {
        $types = [];
        foreach (spectrum_type::cases() as $type) {
            $types[$type->value] = $type->get_name();
        }
        $proton = static fn(array $field): array => field::when($field, 'type', spectrum_type::PROTON->value, true);
        $peak = [
            field::make('text', 'peak_id'), field::make('number', 'position'), $proton(field::make('text', 'multiplicity')),
            $proton(field::make('numbers', 'j_hz', ['single' => true])), $proton(field::make('number', 'integration')),
            field::make('number', 'intensity'), field::make('numbers', 'atoms'), field::make('number', 'weight'),
            field::make('area', 'feedback'),
        ];
        $fields = [
            field::choice('type', $types, null, true), field::make('text', 'name'), field::make('structure', 'structure'),
            ...field::all('text', 'molecular_formula', 'solvent'), field::make('number', 'frequency_mhz'),
            field::make('trace', 'trace'),
            field::entries(
                'peaks',
                $peak,
                ['peak_id' => 'p1', 'position' => '', 'weight' => 1],
                ['position', 'multiplicity'],
                'peak_id'
            ),
        ];
        return field::entries('spectra', $fields, ['type' => 'IR', 'peaks' => []], ['type', 'name']);
    }

    /**
     * Titration curve.
     *
     * @return array[]
     */
    private static function describe_titration(): array {
        $acidbase = static fn(array $field): array => field::when($field, 'type', 'acid_base');
        $redox = static fn(array $field): array => field::when($field, 'type', 'redox');
        $solution = array_map($redox, field::all('number', 'e0', 'electrons'));
        $places = self::texts('at_', ['start', 'half_equivalence', 'equivalence']);
        $point = [
            field::make('text', 'point_id'), field::choice('at', $places), ...field::all('number', 'number', 'volume_ml'),
            field::make('text', 'label'), field::make('number', 'weight'), field::make('area', 'feedback'),
        ];
        return [
            field::choice('type', self::texts('titration_', ['acid_base', 'redox']), null, true), field::make('text', 'name'),
            field::group('analyte', [
                $acidbase(field::choice('kind', self::texts('kind_', ['acid', 'base']))), $acidbase(field::make('numbers', 'pka')),
                ...$solution, ...field::all('number', 'concentration', 'volume_ml'),
            ]),
            field::group('titrant', [...$solution, field::make('number', 'concentration')]),
            field::make('number', 'max_volume_ml'), field::flag('show_curve', true),
            field::entries(
                'points',
                $point,
                ['point_id' => 'p1', 'at' => 'equivalence', 'weight' => 1],
                ['label', 'at', 'volume_ml'],
                'point_id'
            ),
            field::group('tolerance', field::all('number', 'volume_ml', 'value')),
        ];
    }

    /**
     * Complex.
     *
     * @return array[]
     */
    private static function describe_complex(): array {
        $geometries = self::texts('geometry_', array_column(geometry::cases(), 'value'));
        return [
            ...field::all('text', 'name', 'metal'), field::choice('geometry', $geometries, null, true),
            field::flag('choose_geometry'), field::make('ligands', 'ligands'), field::make('positions', 'positions'),
            field::ask(self::texts('complex_', ['structure', 'isomer', 'isomers', 'chirality', 'point_group']), 'structure'),
            field::make('area', 'feedback'),
        ];
    }

    /**
     * Crystal field diagram.
     *
     * @return array[]
     */
    private static function describe_crystal_field(): array {
        return [
            ...field::all('text', 'name', 'metal'), field::make('number', 'oxidation_state'),
            field::choice('geometry', self::texts('geometry_', crystal_field::get_geometries())),
            field::choice('spin_state', [
                'high' => get_string('highspin', 'qtype_unichem'), 'low' => get_string('lowspin', 'qtype_unichem'),
            ]),
            field::ask(self::texts('field_', ['diagram', 'spin', 'unpaired', 'cfse', 'moment']), 'diagram'),
            field::make('area', 'feedback'),
        ];
    }

    /**
     * Energy profile.
     *
     * @return array[]
     */
    private static function describe_profile(): array {
        $point = [
            ...field::all('text', 'point_id', 'label'), field::make('number', 'energy'), field::flag('transition'),
            field::flag('locked'), ...field::all('number', 'tolerance', 'weight'), field::make('area', 'feedback'),
        ];
        $items = ['points' => get_string('studio_askpoints', 'qtype_unichem')]
            + self::texts('profile_', ['order', 'barrier', 'reverse_barrier', 'change', 'rate_step', 'intermediates']);
        return [
            field::make('text', 'name'),
            field::choice('quantity', self::texts('quantity_', ['energy', 'enthalpy', 'gibbs']), 'energy'),
            field::make('text', 'unit'),
            field::entries('points', $point, ['point_id' => 'p1', 'label' => '', 'energy' => 0], ['label', 'energy'], 'point_id'),
            field::make('lines', 'constraints'), field::make('numbers', 'range'), field::ask($items, 'points'),
            field::make('number', 'tolerance'), field::make('area', 'feedback'),
        ];
    }

    /**
     * Rate law.
     *
     * @return array[]
     */
    private static function describe_rate_law(): array {
        $experiment = [field::make('numbers', 'concentrations'), field::make('number', 'rate')];
        $series = field::group('series', field::all('numbers', 'times', 'concentrations'));
        $experiments = field::entries(
            'experiments',
            $experiment,
            ['concentrations' => [], 'rate' => ''],
            ['concentrations', 'rate']
        );
        $row = static fn(float $first, float $second, float $rate): array =>
            ['concentrations' => [$first, $second], 'rate' => $rate];
        $items = self::texts('studio_ask_', ['orders']) + self::texts('rate_', ['constant', 'half_life'])
            + ['plot' => get_string('rate_plot', 'qtype_unichem')];
        return [
            field::make('text', 'name'), field::make('lines', 'reactants'),
            field::make('either', 'measurements', ['fields' => [
                $series + ['initial' => ['times' => [0, 100, 200], 'concentrations' => [0.1, 0.05, 0.025]]],
                $experiments + ['initial' => [$row(0.01, 0.01, 0.001), $row(0.02, 0.01, 0.002), $row(0.01, 0.02, 0.002)]],
            ]]),
            ...field::all('text', 'concentration_unit', 'time_unit'), field::ask($items, 'orders'),
            field::make('number', 'tolerance'), field::make('area', 'feedback'),
        ];
    }

    /**
     * Arrhenius plot.
     *
     * @return array[]
     */
    private static function describe_arrhenius(): array {
        $items = self::texts('arrhenius_', ['slope', 'energy', 'intercept'])
            + ['constant' => get_string('studio_askconstant', 'qtype_unichem')];
        return [
            field::make('text', 'name'), field::make('numbers', 'temperatures'),
            field::choice('temperature_unit', ['K' => 'K', '°C' => '°C'], 'K'), field::make('numbers', 'constants'),
            field::make('text', 'constant_unit'), field::flag('show_plot', true), field::ask($items, 'energy'),
            ...field::all('number', 'at', 'tolerance'), field::make('area', 'feedback'),
        ];
    }

    /**
     * Path of a gas.
     *
     * @return array[]
     */
    private static function describe_gas_path(): array {
        $step = [
            field::choice('process', self::texts('process_', gas_path::PROCESSES)),
            ...field::all('number', 'volume_l', 'pressure_bar'),
            field::flag('to_start'), field::make('text', 'label'),
        ];
        $items = self::texts('studio_ask_', ['states', 'processes'])
            + self::texts('gas_', ['work', 'heat', 'energy', 'efficiency']);
        return [
            field::make('text', 'name'), field::choice('gas', self::texts('gas_', ['monatomic', 'diatomic']), 'monatomic'),
            field::group('start', field::all('number', 'volume_l', 'pressure_bar')),
            ['label' => get_string('studio_changes', 'qtype_unichem')]
                + field::entries('steps', $step, ['process' => 'isothermal'], ['process', 'volume_l', 'pressure_bar']),
            field::group('axes', field::all('number', 'volume_l', 'pressure_bar')), field::ask($items, 'states'),
            field::make('number', 'tolerance'), field::make('area', 'feedback'),
        ];
    }

    /**
     * Phase diagram.
     *
     * @return array[]
     */
    private static function describe_phase_diagram(): array {
        $condition = field::all('number', 'temperature_k', 'pressure_bar');
        $point = [
            field::make('text', 'point_id'), ...$condition, field::make('text', 'label'), field::make('number', 'weight'),
            field::make('area', 'feedback'),
        ];
        return [
            field::make('text', 'name'), field::group('triple', $condition), field::group('critical', $condition),
            ...field::all('number', 'boiling_point', 'melting_slope', 'sublimation_heat'),
            field::entries(
                'points',
                $point,
                ['point_id' => 'p1', 'weight' => 1],
                ['label', 'temperature_k', 'pressure_bar'],
                'point_id'
            ),
            field::make('number', 'transition_pressure'),
            field::group('axes', field::all('numbers', 'temperature_k', 'pressure_bar')),
            field::ask(self::texts('studio_ask_', ['regions', 'points', 'transition']), 'regions'),
            field::make('number', 'tolerance'), field::make('area', 'feedback'),
        ];
    }
}
