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

use qtype_unichem\local\kinetics\regression;
use qtype_unichem\local\quantity\quantity;
use qtype_unichem\local\quantity\unit_converter;

/**
 * Activation energy from rate constants at different temperatures. The key is calculated from the data.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class arrhenius_part extends questions_part {
    /** @var string[] What students can be asked for. */
    public const ITEMS = ['slope', 'energy', 'intercept', 'constant'];

    /** @var string[] Allowed keys in the definition. */
    private const KEYS = [
        'name', 'temperatures', 'constants', 'temperature_unit', 'constant_unit', 'at', 'show_plot', 'ask', 'tolerance',
        'feedback',
    ];

    /** @var float Gas constant in kJ/(mol K). */
    private const GAS_CONSTANT = 8.314462618e-3;

    /** @var int Largest number of temperatures. */
    private const MAX_ROWS = 30;

    /** @var regression Logarithm of the constant against the inverse temperature. */
    private readonly regression $line;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see arrhenius_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->line = self::fit($data);
    }

    #[\Override]
    public static function validate(mixed $data): array {
        $error = self::validate_frame($data, self::KEYS, self::ITEMS, ['energy' => 1]) ?: self::validate_data($data);
        return $error === '' ? [] : [get_string('errorarrhenius', 'qtype_unichem', $error)];
    }

    /**
     * Check the measurements.
     *
     * @param array $data Entry with valid keys and texts.
     * @return string Problem; empty if there is none.
     */
    private static function validate_data(array $data): string {
        $unit = $data['constant_unit'] ?? 's^-1';
        $areunits = is_string($unit) && unit_converter::is_known($unit) && !unit_converter::is_logarithmic($unit)
            && in_array($data['temperature_unit'] ?? 'K', ['K', '°C'], true) && is_bool($data['show_plot'] ?? true);
        if (!$areunits) {
            return get_string('errorarrheniusunits', 'qtype_unichem');
        }
        [$temperatures, $constants] = [$data['temperatures'] ?? null, $data['constants'] ?? null];
        $arelists = part_base::is_number_list($temperatures, 2, self::MAX_ROWS, -273, 10000)
            && part_base::is_number_list($constants, 2, self::MAX_ROWS, 1e-30, 1e30)
            && count($temperatures) === count($constants) && count(array_unique($temperatures)) === count($temperatures)
            && min(self::to_kelvin($data, $temperatures)) >= 1;
        if (!$arelists) {
            return get_string('errorarrheniusdata', 'qtype_unichem', self::MAX_ROWS);
        }
        if (self::fit($data)->slope >= 0) {
            return get_string('errorarrheniusslope', 'qtype_unichem');
        }
        $isplace = part_base::is_number($data['at'] ?? null, -273, 10000) && self::to_kelvin($data, [$data['at']])[0] >= 1;
        return isset($data['ask']['constant']) && !$isplace ? get_string('errorarrheniusat', 'qtype_unichem') : '';
    }

    /**
     * Temperatures in K.
     *
     * @param array $data Entry.
     * @param array $temperatures Temperatures in the unit of the entry.
     * @return float[]
     */
    private static function to_kelvin(array $data, array $temperatures): array {
        $unit = $data['temperature_unit'] ?? 'K';
        return array_map(static fn(mixed $one): float => unit_converter::convert((float)$one, $unit, 'K'), $temperatures);
    }

    /**
     * Line through the logarithms of the constants.
     *
     * @param array $data Valid entry.
     * @return regression
     */
    private static function fit(array $data): regression {
        $inverse = array_map(static fn(float $one): float => 1 / $one, self::to_kelvin($data, $data['temperatures']));
        return regression::fit($inverse, array_map('log', array_map('floatval', $data['constants'])));
    }

    #[\Override]
    public function get_type(): string {
        return 'dataset';
    }

    #[\Override]
    protected function make_questions(): array {
        $questions = [];
        foreach (self::sort_weights($this->data['ask'] ?? ['energy' => 1], array_flip(self::ITEMS)) as $item => $weight) {
            $at = question::format((float)($this->data['at'] ?? 0)) . ' ' . ($this->data['temperature_unit'] ?? 'K');
            [$right, $unit] = match ($item) {
                'slope' => [$this->line->slope, 'K'],
                'energy' => [-self::GAS_CONSTANT * $this->line->slope, 'kJ/mol'],
                'intercept' => [$this->line->intercept, ''],
                'constant' => [$this->predict((float)$this->data['at']), $this->data['constant_unit'] ?? 's^-1'],
            };
            $questions[] = new question(
                '_ah_' . $item,
                'ah_' . $item,
                get_string('arrhenius_' . $item, 'qtype_unichem', $at),
                $weight,
                $right,
                unit: $unit,
                relative: $this->get_fit_tolerance()
            );
        }
        return $questions;
    }

    /**
     * Rate constant at another temperature.
     *
     * @param float $temperature Temperature in the unit of the entry.
     * @return float
     */
    private function predict(float $temperature): float {
        return exp($this->line->intercept + $this->line->slope / self::to_kelvin($this->data, [$temperature])[0]);
    }

    #[\Override]
    protected function get_own_question(question $question, array $response): ?question {
        $slope = quantity::parse(self::read($response, 'ah_slope'));
        return $question->id === '_ah_energy' && $slope !== null && in_array($slope->unit, ['', 'K'], true)
            ? $question->with(-self::GAS_CONSTANT * $slope->value) : null;
    }

    /**
     * Diagram of the measurements.
     *
     * @return array
     */
    private function export_plot(): array {
        // Shown as 1000/T, because the values of 1/T are hard to read.
        $temperatures = self::to_kelvin($this->data, $this->data['temperatures']);
        return scatter::export(
            get_string('arrheniusplot', 'qtype_unichem'),
            '1000 K / T',
            'ln k',
            array_map(static fn(float $one): float => 1000 / $one, $temperatures),
            array_map('log', array_map('floatval', $this->data['constants']))
        );
    }

    #[\Override]
    public function export_task(): array {
        return [
            'name' => trim($this->data['name'] ?? ''),
            'columns' => [
                ['text' => get_string('temperature', 'qtype_unichem'), 'unit' => $this->data['temperature_unit'] ?? 'K'],
                ['text' => get_string('rate_constant', 'qtype_unichem'), 'unit' => $this->data['constant_unit'] ?? 's^-1'],
            ],
            'rows' => array_map(null, $this->data['temperatures'], $this->data['constants']),
            'plots' => $this->data['show_plot'] ?? true ? [$this->export_plot()] : [],
            'questions' => self::export_questions($this->get_questions()),
        ];
    }

    #[\Override]
    public function export_key(): array {
        $key = parent::export_key();
        $plot = $this->export_plot();
        $points = array_map(
            fn(float $x): array => [$x, $this->line->intercept + $this->line->slope * $x / 1000],
            array_map('floatval', $plot['axis'])
        );
        $key[count($key) - 1]['plot'] = ['points' => $points] + $plot;
        return $key;
    }
}
