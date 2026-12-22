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

use qtype_unichem\local\kinetics\concentration_series;
use qtype_unichem\local\kinetics\rate_data;
use qtype_unichem\local\quantity\quantity;

/**
 * A rate law to find from initial rates, or from concentrations at different times. The key is calculated from the data.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rate_part extends questions_part {
    /** @var string[] What students can be asked for. */
    public const ITEMS = ['orders', 'plot', 'constant', 'half_life'];

    /** @var array<string, int> Plots of a series that can give a line, with the order they belong to. */
    private const PLOTS = ['linear' => 0, 'logarithm' => 1, 'inverse' => 2];

    /** @var float Accepted difference of an order. */
    private const ORDER_TOLERANCE = 0.1;

    /** @var rate_data Measurements. */
    private readonly rate_data $measurements;

    /** @var float[] Right orders. */
    private readonly array $orders;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see rate_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->measurements = rate_validator::make_data($data);
        $this->orders = $this->measurements->get_orders();
    }

    #[\Override]
    public static function validate(mixed $data): array {
        $error = self::validate_frame($data, rate_validator::KEYS, self::ITEMS, ['orders' => 1])
            ?: rate_validator::validate($data);
        return $error === '' ? [] : [get_string('errorrate', 'qtype_unichem', $error)];
    }

    #[\Override]
    public function get_type(): string {
        return 'dataset';
    }

    /**
     * Unit of a rate constant.
     *
     * @param float[] $orders Order in each reactant.
     * @return string|null Null if the exponents are not whole numbers.
     */
    private function get_constant_unit(array $orders): ?string {
        $exponent = 1 - array_sum($orders);
        if (abs($exponent - round($exponent)) > 1e-9) {
            return null;
        }
        [$concentration, $time] = rate_validator::get_units($this->data);
        // Units such as mol/L need brackets before an exponent.
        $concentration = preg_match('~^\w+$~', $concentration) ? $concentration : "($concentration)";
        return match ((int)round($exponent)) {
            0 => '',
            1 => $concentration . ' ',
            default => $concentration . '^' . (int)round($exponent) . ' ',
        } . "$time^-1";
    }

    #[\Override]
    protected function make_questions(): array {
        $weights = self::sort_weights($this->data['ask'] ?? ['orders' => 1], array_flip(self::ITEMS));
        $questions = [];
        foreach ($weights as $item => $weight) {
            if ($item === 'orders') {
                array_push($questions, ...$this->make_order_questions($weight));
                continue;
            }
            $questions[] = new question(
                '_rl_' . $item,
                'rl_' . $item,
                get_string('rate_' . $item, 'qtype_unichem'),
                $weight,
                $this->solve($item, $this->orders),
                $item === 'plot' ? $this->get_plot_names() : null,
                match ($item) {
                    'constant' => (string)$this->get_constant_unit($this->orders),
                    'half_life' => rate_validator::get_units($this->data)[1],
                    default => '',
                },
                // The unit of the constant would show the order.
                $item !== 'constant',
                $this->get_fit_tolerance()
            );
        }
        return $questions;
    }

    /**
     * Questions about the orders.
     *
     * @param float $weight Weight of all of them together.
     * @return question[]
     */
    private function make_order_questions(float $weight): array {
        $questions = [];
        foreach ($this->data['reactants'] as $index => $name) {
            $questions[] = new question(
                '_rl_order' . ($index + 1),
                'rl_order' . ($index + 1),
                get_string('rate_order', 'qtype_unichem', $name),
                $weight / count($this->orders),
                $this->orders[$index],
                absolute: self::ORDER_TOLERANCE
            );
        }
        return $questions;
    }

    /**
     * Names of the plots of a series.
     *
     * @return array<string, string>
     */
    private function get_plot_names(): array {
        $names = [];
        foreach (array_keys(self::PLOTS) as $plot) {
            $names[$plot] = get_string('rateplot_' . $plot, 'qtype_unichem', $this->data['reactants'][0]);
        }
        return $names;
    }

    /**
     * Right answer to a question for given orders.
     *
     * @param string $item Name of the question.
     * @param float[] $orders Order in each reactant.
     * @return float|string|null Null if there is none.
     */
    private function solve(string $item, array $orders): float|string|null {
        return match ($item) {
            'plot' => array_search((int)$orders[0], self::PLOTS) ?: null,
            'constant' => $this->measurements->get_constant($orders),
            'half_life' => $this->measurements instanceof concentration_series
                ? $this->measurements->get_half_life($orders[0]) : null,
        };
    }

    /**
     * Orders in the answer of the student.
     *
     * @param array $response Answer.
     * @return float[]|null Null if one is missing or impossible.
     */
    private function read_orders(array $response): ?array {
        $orders = [];
        foreach (array_keys($this->orders) as $index) {
            $quantity = quantity::parse(self::read($response, 'rl_order' . ($index + 1)));
            if ($quantity === null || $quantity->unit !== '' || abs($quantity->value) > rate_validator::MAX_ORDER) {
                return null;
            }
            $orders[] = $quantity->value;
        }
        $isseries = $this->measurements instanceof concentration_series;
        return $isseries && !in_array($orders[0], array_map('floatval', concentration_series::ORDERS), true) ? null : $orders;
    }

    #[\Override]
    protected function get_own_question(question $question, array $response): ?question {
        $item = substr($question->id, strlen('_rl_'));
        $orders = in_array($item, ['plot', 'constant', 'half_life'], true) ? $this->read_orders($response) : null;
        if ($orders === null) {
            return null;
        }
        $right = $this->solve($item, $orders);
        $unit = $item === 'constant' ? $this->get_constant_unit($orders) : null;
        return $right === null || ($item === 'constant' && $unit === null) ? null : $question->with($right, $unit);
    }

    /**
     * Table of the measurements.
     *
     * @return array With columns and rows.
     */
    private function export_table(): array {
        [$concentration, $time] = rate_validator::get_units($this->data);
        $columns = array_map(
            static fn(string $name): array => ['formula' => $name, 'unit' => $concentration],
            $this->data['reactants']
        );
        if (isset($this->data['series'])) {
            return [
                'columns' => [['text' => get_string('time', 'qtype_unichem'), 'unit' => $time], ...$columns],
                'rows' => array_map(null, $this->data['series']['times'], $this->data['series']['concentrations']),
            ];
        }
        $unit = "$concentration/$time";
        return [
            'columns' => [...$columns, ['text' => get_string('initialrate', 'qtype_unichem'), 'unit' => $unit]],
            'rows' => array_map(
                static fn(array $experiment): array => [...$experiment['concentrations'], $experiment['rate']],
                $this->data['experiments']
            ),
        ];
    }

    /**
     * Diagrams of a series, with the line for the right order or without.
     *
     * @return array[]
     */
    private function export_plots(): array {
        if (!$this->measurements instanceof concentration_series) {
            return [];
        }
        [$concentration, $time] = rate_validator::get_units($this->data);
        $times = $this->data['series']['times'];
        $plots = [];
        foreach ($this->get_plot_names() as $plot => $name) {
            $order = self::PLOTS[$plot];
            $axis = $this->data['reactants'][0];
            $plots[] = scatter::export(
                $name,
                get_string('withunits', 'qtype_unichem', ['name' => get_string('time', 'qtype_unichem'), 'unit' => $time]),
                ["[$axis] ($concentration)", "ln [$axis]", "1 / [$axis] (1/$concentration)"][$order],
                $times,
                $this->measurements->transform($order)
            );
        }
        return $plots;
    }

    #[\Override]
    public function export_task(): array {
        return [
            'name' => trim($this->data['name'] ?? ''), 'plots' => $this->export_plots(),
            'questions' => self::export_questions($this->get_questions()),
        ] + $this->export_table();
    }

    #[\Override]
    public function export_key(): array {
        $key = parent::export_key();
        if ($this->measurements instanceof concentration_series) {
            $order = (int)$this->orders[0];
            $plot = $this->export_plots()[array_search($order, array_values(self::PLOTS), true)];
            $key[count($key) - 1]['plot'] = scatter::add_line($plot, $this->measurements->fit($order));
        }
        return $key;
    }
}
