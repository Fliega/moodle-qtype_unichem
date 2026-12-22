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

namespace qtype_unichem\local\variant;

use qtype_unichem\local\mode\definition;

/**
 * Working examples of random variants, one for each mode.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class variant_starter {
    /** @var string[] Names of the examples. */
    public const NAMES = ['acid', 'structure', 'synthesis', 'titration', 'field', 'rate'];

    /**
     * An example.
     *
     * @param string $name One of the names.
     * @return template
     */
    public static function get(string $name): template {
        [$definition, $rules] = match ($name) {
            'acid' => self::acid(),
            'structure' => self::structure(),
            'synthesis' => self::synthesis(),
            'titration' => self::titration(),
            'field' => self::field(),
            'rate' => self::rate(),
        };
        return template::read(definition::encode($definition), json_encode($rules, JSON_THROW_ON_ERROR));
    }

    /**
     * Text of an example.
     *
     * @param string $name Name of the language string.
     * @return string
     */
    private static function text(string $name): string {
        return get_string($name, 'qtype_unichem');
    }

    /**
     * An ICE table with different acids and concentrations.
     *
     * @return array[] Definition and rules.
     */
    private static function acid(): array {
        $columns = ['acid' => '{{acid.formula}}', 'base' => '{{acid.base}}', 'h3o' => 'H3O^+'];
        $rows = [
            'initial' => ['acid' => '{{c:3}} M', 'base' => '0', 'h3o' => '0'],
            'change' => ['acid' => '-{{x:3}}', 'base' => '{{x:3}}', 'h3o' => '{{x:3}}'],
            'equilibrium' => ['acid' => '{{rest:3}}', 'base' => '{{x:3}}', 'h3o' => '{{x:3}}'],
        ];
        $cells = [['cell_id' => 'ka', 'label' => 'Ka', 'given' => '{{acid.ka:2}}']];
        foreach ($rows as $row => $values) {
            foreach ($values as $column => $value) {
                $cells[] = ['cell_id' => "{$row}_$column", 'row' => self::text("row_$row"), 'column' => $columns[$column]]
                    + ($row === 'initial' ? ['given' => $value]
                        : ['expected' => $value, 'unit' => 'M', 'unit_shown' => true, 'sigfigs' => 3, 'weight' => 1]);
            }
        }
        $cells[] = ['cell_id' => 'ph', 'label' => 'pH', 'expected' => '{{ph:.2}}', 'unit' => 'pH', 'sigfigs' => 2, 'weight' => 2];
        $acid = static fn(string $formula, string $base, float $ka): array => ['formula' => $formula, 'base' => $base, 'ka' => $ka];
        return [
            [
                'mode' => 'stoichiometry',
                'reaction_display' => '{{acid.formula}}(aq) + H2O(l) <=> {{acid.base}}(aq) + H3O^+(aq)',
                'ice_table_cells' => $cells,
            ],
            [
                'variants' => 20,
                'parameters' => [
                    'acid' => ['values' => [
                        $acid('CH3COOH', 'CH3COO^-', 1.8e-5), $acid('HCOOH', 'HCOO^-', 1.8e-4),
                        $acid('C6H5COOH', 'C6H5COO^-', 6.3e-5),
                    ]],
                    'c' => ['min' => 0.1, 'max' => 0.5, 'step' => 0.05],
                ],
                'calculated' => [
                    'x' => '(-acid.ka + sqrt(acid.ka^2 + 4*acid.ka*c)) / 2',
                    'rest' => 'c - x',
                    'ph' => '-log(x)',
                ],
                'conditions' => ['x < 0.05*c'],
            ],
        ];
    }

    /**
     * Different molecules to draw.
     *
     * @return array[] Definition and rules.
     */
    private static function structure(): array {
        $molecule = static fn(string $name, string $smiles): array => ['name' => $name, 'smiles' => $smiles];
        return [
            [
                'mode' => 'structure',
                'drawing' => [
                    'name' => '{{molecule.name}}', 'structures' => ['{{molecule.smiles}}'], 'weight' => 1, 'feedback' => '',
                ],
            ],
            [
                'variants' => 6,
                'parameters' => ['molecule' => ['values' => [
                    $molecule('(R)-butan-2-ol', 'C[C@@H](O)CC'), $molecule('(S)-butan-2-ol', 'C[C@H](O)CC'),
                    $molecule('(E)-but-2-ene', 'C/C=C/C'), $molecule('(Z)-but-2-ene', 'C/C=C\C'),
                    $molecule('cyclohexanol', 'OC1CCCCC1'), $molecule('propan-2-ol', 'CC(O)C'),
                ]]],
            ],
        ];
    }

    /**
     * A synthesis whose products follow from the starting material.
     *
     * @return array[] Definition and rules.
     */
    private static function synthesis(): array {
        $alkene = static fn(string $name, string $smiles): array => ['name' => $name, 'smiles' => $smiles];
        return [
            [
                'mode' => 'mechanism',
                'steps' => [
                    [
                        'name' => self::text('startervariantfirst'), 'reagents' => '1. BH3, THF; 2. H2O2, NaOH',
                        'structures' => ['{{alcohol}}'], 'weight' => 1, 'feedback' => '',
                    ],
                    [
                        'name' => self::text('startervariantsecond'), 'reagents' => 'PCC', 'structures' => ['{{aldehyde}}'],
                        'transform' => 'pcc', 'weight' => 1, 'feedback' => '',
                    ],
                ],
                'reaction_display' => '{{alkene.name}}',
            ],
            [
                'variants' => 5,
                'parameters' => ['alkene' => ['values' => [
                    $alkene('propene', 'C=CC'), $alkene('but-1-ene', 'C=CCC'), $alkene('2-methylpropene', 'C=C(C)C'),
                    $alkene('3-methylbut-1-ene', 'C=CC(C)C'), $alkene('hex-1-ene', 'C=CCCCC'),
                ]]],
                'calculated' => [
                    'alcohol' => ['reaction' => 'hydroboration', 'of' => 'alkene.smiles'],
                    'aldehyde' => ['reaction' => 'pcc', 'of' => 'alcohol'],
                ],
            ],
        ];
    }

    /**
     * A titration curve with different acids and concentrations.
     *
     * @return array[] Definition and rules.
     */
    private static function titration(): array {
        $acid = static fn(string $formula, float $pka): array => ['formula' => $formula, 'pka' => $pka];
        return [
            [
                'mode' => 'spectroscopy',
                'titration' => [
                    'type' => 'acid_base',
                    'name' => '{{acid.formula}}',
                    'analyte' => [
                        'kind' => 'acid', 'pka' => ['{{acid.pka}}'], 'concentration' => '{{c}}', 'volume_ml' => '{{volume}}',
                    ],
                    'titrant' => ['concentration' => 0.1],
                    'max_volume_ml' => '{{end}}',
                    'show_curve' => true,
                    'points' => [
                        ['point_id' => 'half', 'at' => 'half_equivalence', 'weight' => 1, 'feedback' => ''],
                        ['point_id' => 'eq', 'at' => 'equivalence', 'weight' => 1, 'feedback' => ''],
                    ],
                ],
            ],
            [
                'variants' => 20,
                'parameters' => [
                    'acid' => ['values' => [
                        $acid('CH3COOH', 4.76), $acid('HCOOH', 3.75), $acid('C6H5COOH', 4.2), $acid('HOCl', 7.53),
                    ]],
                    'c' => ['min' => 0.08, 'max' => 0.12, 'step' => 0.01],
                    'volume' => ['values' => [20, 25, 30]],
                ],
                'calculated' => ['end' => '20*c*volume'],
            ],
        ];
    }

    /**
     * Crystal field diagrams of different ions.
     *
     * @return array[] Definition and rules.
     */
    private static function field(): array {
        $ion = static fn(string $metal, int $charge, string $spin): array =>
            ['metal' => $metal, 'charge' => $charge, 'spin' => $spin];
        return [
            [
                'mode' => 'inorganic',
                'crystal_field' => [
                    'metal' => '{{ion.metal}}', 'oxidation_state' => '{{ion.charge}}', 'geometry' => 'octahedral',
                    'spin_state' => '{{ion.spin}}', 'ask' => ['diagram' => 2, 'unpaired' => 1], 'feedback' => '',
                ],
            ],
            [
                'variants' => 6,
                'parameters' => ['ion' => ['values' => [
                    $ion('Co', 3, 'low'), $ion('Fe', 2, 'high'), $ion('Fe', 3, 'low'), $ion('Mn', 2, 'high'), $ion('Cr', 2, 'high'),
                    $ion('Co', 2, 'high'),
                ]]],
            ],
        ];
    }

    /**
     * Measured concentrations with different rate constants.
     *
     * @return array[] Definition and rules.
     */
    private static function rate(): array {
        $times = [0, 100, 200, 300, 400, 600];
        $calculated = [];
        foreach ($times as $time) {
            $calculated["c$time"] = "round(start*exp(-k*$time), 5)";
        }
        return [
            [
                'mode' => 'kinetics',
                'rate_law' => [
                    'reactants' => ['N2O5'],
                    'series' => [
                        'times' => $times,
                        'concentrations' => array_map(static fn(string $name): string => "{{{$name}}}", array_keys($calculated)),
                    ],
                    'concentration_unit' => 'M',
                    'time_unit' => 's',
                    'ask' => ['orders' => 1, 'plot' => 1, 'constant' => 2, 'half_life' => 1],
                    'feedback' => '',
                ],
            ],
            [
                'variants' => 20,
                'parameters' => [
                    'k' => ['min' => 0.002, 'max' => 0.005, 'step' => 0.0005],
                    'start' => ['min' => 0.1, 'max' => 0.2, 'step' => 0.02],
                ],
                'calculated' => $calculated,
            ],
        ];
    }
}
