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

    /** @var array<string, class-string<mode_base>> Modes that can be used. */
    private const MODES = [
        'stoichiometry' => stoichiometry_mode::class, 'structure' => structure_mode::class, 'mechanism' => mechanism_mode::class,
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
        if (strlen($json) > self::MAX_SIZE) {
            return new self(null, [get_string('errortoolarge', 'qtype_unichem')]);
        }
        try {
            $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return new self(null, [get_string('errorjson', 'qtype_unichem', $e->getMessage())]);
        }
        $mode = is_array($data) ? ($data['mode'] ?? null) : null;
        if (!is_string($mode) || !isset(self::MODES[$mode])) {
            return new self(null, [get_string('errormode', 'qtype_unichem', implode(', ', array_keys(self::MODES)))]);
        }
        return new self($data, self::MODES[$mode]::validate($data));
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
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;
        return json_encode($this->data, $flags | JSON_THROW_ON_ERROR);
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
