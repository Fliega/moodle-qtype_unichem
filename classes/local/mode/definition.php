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

use qtype_unichem\local\molecule\drawing_maker;

/**
 * Reads and checks the JSON definition of a question.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class definition {
    /** @var int Largest definition in bytes. */
    public const MAX_SIZE = 200000;

    /** @var array<string, class-string<parts_mode>> Modes that can be used. */
    private const MODES = [
        'stoichiometry' => stoichiometry_mode::class, 'structure' => structure_mode::class, 'mechanism' => mechanism_mode::class,
        'spectroscopy' => spectroscopy_mode::class, 'inorganic' => inorganic_mode::class, 'kinetics' => kinetics_mode::class,
    ];

    /**
     * Constructor.
     *
     * @param array|null $data Decoded definition.
     * @param string[] $errors Problems.
     */
    private function __construct(
        /** @var array|null Decoded definition, null if it cannot be read. */
        private readonly ?array $data,
        /** @var string[] Problems found. */
        public readonly array $errors,
    ) {
    }

    /**
     * Read a definition.
     *
     * @param string $json JSON.
     * @return self
     */
    public static function from_json(string $json): self {
        [$data, $error] = self::decode($json);
        return $data === null ? new self(null, [$error]) : self::from_data($data);
    }

    /**
     * Decode a definition without checking it.
     *
     * @param string $json JSON.
     * @return array Decoded definition or null, and the problem in the language of the user or an empty text.
     */
    public static function decode(string $json): array {
        if (strlen($json) > self::MAX_SIZE) {
            return [null, get_string('errortoolarge', 'qtype_unichem')];
        }
        try {
            $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return [null, get_string('errorjson', 'qtype_unichem', $e->getMessage())];
        }
        return is_array($data) ? [$data, ''] : [null, self::get_mode_error()];
    }

    /**
     * Check a decoded definition.
     *
     * @param array $data Decoded definition.
     * @return self
     */
    public static function from_data(array $data): self {
        $mode = $data['mode'] ?? null;
        if (!is_string($mode) || !isset(self::MODES[$mode])) {
            return new self(null, [self::get_mode_error()]);
        }
        return new self($data, self::MODES[$mode]::validate($data));
    }

    /**
     * All modes with the keys of their parts.
     *
     * @return array<string, string[]>
     */
    public static function get_modes(): array {
        return array_map(static fn(string $class): array => $class::get_part_names(), self::MODES);
    }

    /**
     * Problem of a definition without a known mode.
     *
     * @return string
     */
    private static function get_mode_error(): string {
        return get_string('errormode', 'qtype_unichem', implode(', ', array_keys(self::MODES)));
    }

    /**
     * Name of the mode.
     *
     * @return string
     */
    public function get_mode(): string {
        return $this->data['mode'] ?? '';
    }

    /**
     * The definition as readable JSON.
     *
     * @return string
     */
    public function to_json(): string {
        return self::encode($this->data ?? []);
    }

    /**
     * Write a definition as readable JSON.
     *
     * @param array $data Decoded definition.
     * @return string
     */
    public static function encode(array $data): string {
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;
        return json_encode($data, $flags | JSON_THROW_ON_ERROR);
    }

    /**
     * The task described by the definition.
     *
     * @param settings $settings Grading settings.
     * @return mode_base
     */
    public function make_mode(settings $settings): mode_base {
        if ($this->errors) {
            throw new \coding_exception('Definition is not valid: ' . implode(' ', $this->errors));
        }
        $class = self::MODES[$this->get_mode()];
        return new $class($this->data, $settings);
    }

    /**
     * A small working example of a structure to draw.
     *
     * @return self
     */
    public static function structure_starter(): self {
        return self::from_json(json_encode([
            'mode' => 'structure',
            'drawing' => ['name' => '(R)-butan-2-ol', 'structures' => ['C[C@@H](O)CC'], 'weight' => 1, 'feedback' => ''],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * A small working example of a mechanism.
     *
     * @return self
     */
    public static function mechanism_starter(): self {
        $start = drawing_maker::read('[OH-].C[C@@H](Br)CC')->to_data();
        $draw = static fn(array ...$arrows): array => $start + ['arrows' => array_map(
            static fn(array $arrow): array => ['type' => 'full', 'from' => $arrow[0], 'to' => $arrow[1]],
            $arrows
        )];
        $text = static fn(string $name): string => get_string('starter' . $name, 'qtype_unichem');
        return self::from_json(json_encode([
            'mode' => 'mechanism',
            'steps' => [
                [
                    'name' => $text('arrows'),
                    'task' => step::ARROWS,
                    'structures' => [$draw(['a1', 'a3'], [['a3', 'a4'], 'a4'])],
                    'weight' => 1,
                    'feedback' => '',
                    'misconceptions' => [
                        ['code' => 'ELECTROPHILE_ATTACKS', 'structure' => $draw(['a3', 'a1']), 'feedback' => $text('reversed')],
                    ],
                ],
                [
                    'name' => $text('product'),
                    'task' => step::STRUCTURE,
                    'structures' => ['C[C@H](O)CC'],
                    'weight' => 1,
                    'feedback' => '',
                    'misconceptions' => [
                        ['code' => 'RETENTION', 'structure' => 'C[C@@H](O)CC', 'feedback' => $text('retention')],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * A small working example of an NMR spectrum.
     *
     * @return self
     */
    public static function spectroscopy_starter(): self {
        $peak = static fn(string $id, float $position, string $multiplicity, int $integration, int $atom): array => [
            'peak_id' => $id, 'position' => $position, 'multiplicity' => $multiplicity, 'j_hz' => $multiplicity === 's' ? 0 : 7.1,
            'integration' => $integration, 'atoms' => [$atom], 'weight' => 1, 'feedback' => '',
        ];
        return self::from_json(json_encode([
            'mode' => 'spectroscopy',
            'spectra' => [[
                'type' => '1H_NMR', 'frequency_mhz' => 400, 'solvent' => 'CDCl3', 'molecular_formula' => 'C4H8O2',
                'structure' => 'CCOC(=O)C',
                'peaks' => [$peak('p1', 4.12, 'q', 2, 2), $peak('p2', 2.04, 's', 3, 6), $peak('p3', 1.26, 't', 3, 1)],
            ]],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * A small working example of a titration.
     *
     * @return self
     */
    public static function titration_starter(): self {
        return self::from_json(json_encode([
            'mode' => 'spectroscopy',
            'titration' => [
                'type' => 'acid_base',
                'analyte' => ['kind' => 'acid', 'pka' => [4.76], 'concentration' => 0.1, 'volume_ml' => 25],
                'titrant' => ['concentration' => 0.1],
                'max_volume_ml' => 50,
                'show_curve' => true,
                'points' => [
                    ['point_id' => 'half', 'at' => 'half_equivalence', 'weight' => 1, 'feedback' => ''],
                    ['point_id' => 'eq', 'at' => 'equivalence', 'weight' => 1, 'feedback' => ''],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * A small working example of a complex with its crystal field diagram.
     *
     * @return self
     */
    public static function inorganic_starter(): self {
        return self::from_json(json_encode([
            'mode' => 'inorganic',
            'complex' => [
                'name' => 'trans-[Co(NH3)4Cl2]^+',
                'metal' => 'Co',
                'geometry' => 'octahedral',
                'ligands' => ['NH3', 'Cl^-', 'H2O', ['name' => 'en', 'donors' => ['N', 'N']]],
                'positions' => [
                    'top' => 'Cl^-', 'bottom' => 'Cl^-', 'frontleft' => 'NH3', 'frontright' => 'NH3', 'backright' => 'NH3',
                    'backleft' => 'NH3',
                ],
                'ask' => ['structure' => 2, 'point_group' => 1],
                'feedback' => '',
            ],
            'crystal_field' => [
                'metal' => 'Co',
                'oxidation_state' => 3,
                'geometry' => 'octahedral',
                'spin_state' => 'low',
                'ask' => ['diagram' => 2, 'unpaired' => 1],
                'feedback' => '',
            ],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * A small working example for new questions.
     *
     * @return self
     */
    public static function starter(): self {
        $cell = static fn(string $id, string $row, string $column, array $rest): array =>
            ['cell_id' => $id, 'row' => $row, 'column' => $column] + $rest;
        $key = static fn(string $expected): array =>
            ['expected' => $expected, 'unit' => 'M', 'unit_shown' => true, 'sigfigs' => 3, 'weight' => 1];
        [$acid, $base, $proton] = ['CH3COOH', 'CH3COO^-', 'H3O^+'];
        $row = static fn(string $name): string => get_string('row_' . $name, 'qtype_unichem');
        return self::from_json(json_encode([
            'mode' => 'stoichiometry',
            'subtype' => 'ice_table',
            'reaction_display' => 'CH3COOH(aq) + H2O(l) <=> CH3COO^-(aq) + H3O^+(aq)',
            'given_params' => ['initial_acid_M' => 0.25, 'ka' => 1.8e-5],
            'ice_table_cells' => [
                $cell('I_acid', $row('initial'), $acid, ['given' => '0.250 M']),
                $cell('I_base', $row('initial'), $base, ['given' => '0']),
                $cell('I_h3o', $row('initial'), $proton, ['given' => '0']),
                $cell('C_acid', $row('change'), $acid, $key('-0.00211')),
                $cell('C_base', $row('change'), $base, $key('0.00211')),
                $cell('C_h3o', $row('change'), $proton, $key('0.00211')),
                $cell('E_acid', $row('equilibrium'), $acid, $key('0.248')),
                $cell('E_base', $row('equilibrium'), $base, $key('0.00211')),
                $cell('E_h3o', $row('equilibrium'), $proton, $key('0.00211')),
                ['cell_id' => 'final_ph', 'label' => 'pH', 'expected' => '2.68', 'unit' => 'pH', 'sigfigs' => 2, 'weight' => 2],
            ],
        ], JSON_THROW_ON_ERROR));
    }
}
