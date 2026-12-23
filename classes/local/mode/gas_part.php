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

use qtype_unichem\local\quantity\quantity;
use qtype_unichem\local\quantity\unit_converter;
use qtype_unichem\local\thermodynamics\gas_path;

/**
 * Changes of an ideal gas in a diagram of pressure and volume. States, work and heat are calculated.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gas_part extends questions_part {
    /** @var string[] What students can be asked for. */
    public const ITEMS = ['states', 'processes', 'work', 'heat', 'energy', 'efficiency'];

    /** @var string[] Units of volume and pressure. */
    private const UNITS = ['L', 'bar'];

    /** @var float Accepted difference of volume and pressure as a share of the axis. */
    private const AXIS_SHARE = 0.02;

    /** @var gas_path Right path. */
    private readonly gas_path $path;

    /** @var float[] Ends of the axes for volume and pressure. */
    private readonly array $axes;

    /** @var array<string, float> Weights of what students are asked for. */
    private readonly array $weights;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see gas_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->path = gas_validator::make_path($data);
        $this->axes = gas_validator::get_axes($data, $this->path);
        $this->weights = self::sort_weights($data['ask'] ?? ['states' => 1], array_flip(self::ITEMS));
    }

    #[\Override]
    public static function validate(mixed $data): array {
        $error = self::validate_frame($data, gas_validator::KEYS, self::ITEMS, ['states' => 1]) ?: gas_validator::validate($data);
        return $error === '' ? [] : [get_string('errorgas', 'qtype_unichem', $error)];
    }

    #[\Override]
    public function get_type(): string {
        return 'gas';
    }

    /**
     * Names of the kinds of changes.
     *
     * @return array<string, string>
     */
    private static function get_processes(): array {
        $names = [];
        foreach (gas_path::PROCESSES as $process) {
            $names[$process] = get_string('process_' . $process, 'qtype_unichem');
        }
        return $names;
    }

    /**
     * Number of different states. The last one of a cycle is the first one again.
     *
     * @return int
     */
    private function count_states(): int {
        return count($this->path->states) - ($this->path->is_closed() ? 1 : 0);
    }

    #[\Override]
    protected function make_questions(): array {
        $questions = [];
        foreach ($this->weights as $item => $weight) {
            array_push($questions, ...match ($item) {
                'states' => $this->make_state_questions($weight),
                'processes' => $this->make_process_questions($weight),
                default => [$this->make_energy_question($item, $weight)],
            });
        }
        return $questions;
    }

    /**
     * Questions about the states after the first one.
     *
     * @param float $weight Weight of all of them together.
     * @return question[]
     */
    private function make_state_questions(float $weight): array {
        $questions = [];
        $count = $this->count_states();
        for ($number = 2; $number <= $count; $number++) {
            foreach (['volume', 'pressure'] as $i => $kind) {
                $questions[] = new question(
                    "_gp_{$number}_$kind",
                    "gp_{$number}_$kind",
                    get_string('fieldlabel', 'qtype_unichem', [
                        'field' => get_string('statenumber', 'qtype_unichem', $number),
                        'name' => get_string($kind, 'qtype_unichem'),
                    ]),
                    $weight / (2 * ($count - 1)),
                    $this->path->states[$number - 1][$i],
                    unit: self::UNITS[$i],
                    absolute: self::AXIS_SHARE * $this->axes[$i]
                );
            }
        }
        return $questions;
    }

    /**
     * Questions about the kinds of the changes.
     *
     * @param float $weight Weight of all of them together.
     * @return question[]
     */
    private function make_process_questions(float $weight): array {
        $questions = [];
        foreach ($this->path->processes as $index => $process) {
            $questions[] = new question(
                '_gp_process' . ($index + 1),
                'gp_process' . ($index + 1),
                $this->get_step_label($index),
                $weight / count($this->path->processes),
                $process,
                self::get_processes()
            );
        }
        return $questions;
    }

    /**
     * Question about the energy on the whole path.
     *
     * @param string $item Name of the question.
     * @param float $weight Weight.
     * @return question
     */
    private function make_energy_question(string $item, float $weight): question {
        return new question(
            '_gp_' . $item,
            'gp_' . $item,
            get_string('gas_' . $item, 'qtype_unichem'),
            $weight,
            self::solve($item, $this->path),
            unit: $item === 'efficiency' ? '' : 'kJ',
            relative: $this->get_fit_tolerance()
        );
    }

    /**
     * Right answer to a question about the energy.
     *
     * @param string $item Name of the question.
     * @param gas_path $path Path.
     * @return float|null Energy in kJ, or the efficiency; null if there is none.
     */
    private static function solve(string $item, gas_path $path): ?float {
        return match ($item) {
            'work' => $path->get_work() / 1000,
            'heat' => $path->get_heat() / 1000,
            'energy' => $path->get_energy() / 1000,
            'efficiency' => $path->get_efficiency(),
        };
    }

    /**
     * Name of a change with its states.
     *
     * @param int $index Number of the change, from 0.
     * @return string
     */
    private function get_step_label(int $index): string {
        $to = $index + 2 > $this->count_states() ? 1 : $index + 2;
        return get_string('changelabel', 'qtype_unichem', ['from' => $index + 1, 'to' => $to]);
    }

    /**
     * Path that the student entered.
     *
     * @param array $response Answer.
     * @return gas_path|null Null if a value is missing or impossible.
     */
    private function read_path(array $response): ?gas_path {
        [$states, $processes] = [$this->path->states, $this->path->processes];
        foreach (isset($this->weights['states']) ? range(1, $this->count_states() - 1) : [] as $index) {
            foreach (['volume', 'pressure'] as $i => $kind) {
                $quantity = quantity::parse(self::read($response, 'gp_' . ($index + 1) . "_$kind"));
                $value = $quantity === null
                    ? null : unit_converter::convert($quantity->value, $quantity->unit ?: self::UNITS[$i], self::UNITS[$i]);
                if ($value === null || $value <= 0 || !is_finite($value)) {
                    return null;
                }
                $states[$index][$i] = $value;
            }
        }
        foreach (isset($this->weights['processes']) ? array_keys($processes) : [] as $index) {
            $processes[$index] = self::read_choice($response, 'gp_process' . ($index + 1), gas_path::PROCESSES);
        }
        return in_array('', $processes, true) ? null : $this->path->with($states, $processes);
    }

    #[\Override]
    protected function get_own_question(question $question, array $response): ?question {
        $item = substr($question->id, strlen('_gp_'));
        $path = in_array($item, ['work', 'heat', 'energy', 'efficiency'], true) ? $this->read_path($response) : null;
        $right = $path === null ? null : self::solve($item, $path);
        return $right === null ? null : $question->with($right);
    }

    /**
     * The picture of the path.
     *
     * @param bool $isshown Whether the states are there, and not only the axes.
     * @return array
     */
    private function export_plot(bool $isshown): array {
        $legs = $marks = [];
        foreach ($isshown ? $this->path->processes : [] as $index => $process) {
            $legs[] = [
                'from' => $this->path->states[$index], 'to' => $this->path->states[$index + 1],
                'bent' => in_array($process, [gas_path::ISOTHERMAL, gas_path::ADIABATIC], true),
            ];
        }
        foreach ($isshown ? array_slice($this->path->states, 0, $this->count_states()) : [] as [$volume, $pressure]) {
            $marks[] = ['x' => $volume, 'y' => $pressure];
        }
        return [
            'kind' => 'curve', 'axis' => [0, $this->axes[0]], 'range' => [0, $this->axes[1]], 'points' => [],
            'legs' => $legs, 'marks' => $marks,
            'label' => get_string($isshown ? 'gasplot' : 'gasaxes', 'qtype_unichem'),
            'xlabel' => get_string('volumeaxis', 'qtype_unichem'), 'ylabel' => get_string('pressureaxis', 'qtype_unichem'),
        ];
    }

    #[\Override]
    public function export_task(): array {
        $questions = $this->get_questions();
        $take = static function (string $id) use (&$questions): ?array {
            $question = $questions[$id] ?? null;
            unset($questions[$id]);
            return $question?->export();
        };
        $states = $steps = [];
        for ($number = 1; $number <= $this->count_states(); $number++) {
            $fields = ['volume' => $take("_gp_{$number}_volume"), 'pressure' => $take("_gp_{$number}_pressure")];
            $given = array_combine(array_keys($fields), array_map(question::format(...), $this->path->states[$number - 1]));
            $states[] = [
                'number' => $number, 'fields' => $fields, 'given' => $fields['volume'] === null ? $given : null,
            ];
        }
        foreach ($this->path->processes as $index => $process) {
            $question = $take('_gp_process' . ($index + 1));
            $steps[] = [
                'label' => $this->get_step_label($index), 'text' => trim($this->data['steps'][$index]['label'] ?? ''),
                'question' => $question, 'process' => $question === null ? self::get_processes()[$process] : '',
                // The picture needs to know which line to draw between the points of the student.
                'kind' => $question === null ? $process : '',
            ];
        }
        return [
            'name' => trim($this->data['name'] ?? ''), 'gas' => gas_validator::describe_gas($this->data),
            'plot' => $this->export_plot(!isset($this->weights['states'])), 'isopen' => isset($this->weights['states']),
            'isclosed' => $this->path->is_closed(), 'states' => $states, 'steps' => $steps,
            'questions' => self::export_questions($questions),
        ];
    }

    #[\Override]
    public function export_key(): array {
        $key = parent::export_key();
        $key[count($key) - 1]['plot'] = $this->export_plot(true);
        return $key;
    }
}
