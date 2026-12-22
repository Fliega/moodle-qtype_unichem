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

use qtype_unichem\local\thermodynamics\phase;
use qtype_unichem\local\thermodynamics\phase_diagram;

/**
 * A phase diagram to read. Its lines are calculated from the triple point and the critical point.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class phase_part extends questions_part {
    /** @var string[] What students can be asked for. */
    public const ITEMS = ['regions', 'points', 'transition'];

    /** @var int Number of points of a line in the picture. */
    private const POINTS = 81;

    /** @var int Number of points of a line in the table. */
    private const ROWS = 6;

    /** @var int Number of places in each direction where the number of a region can stand. */
    private const GRID = 16;

    /** @var float Accepted difference of the temperature as a share of the axis. */
    private const AXIS_SHARE = 0.015;

    /** @var string[] Numbers of the regions. */
    private const NUMERALS = ['I', 'II', 'III', 'IV'];

    /** @var phase_diagram Diagram. */
    private readonly phase_diagram $diagram;

    /** @var float[][] Ends of the axes for temperature and pressure. */
    private readonly array $axes;

    /** @var array<string, float[]>|null Places of the numbers by phase, from left to right, as shares of the axes. */
    private ?array $places = null;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see phase_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->diagram = phase_validator::make_diagram($data);
        $this->axes = phase_validator::get_axes($data);
    }

    #[\Override]
    public static function validate(mixed $data): array {
        $error = self::validate_frame($data, phase_validator::KEYS, self::ITEMS, ['regions' => 1])
            ?: phase_validator::validate($data);
        return $error === '' ? [] : [get_string('errorphase', 'qtype_unichem', $error)];
    }

    #[\Override]
    public function get_type(): string {
        return 'dataset';
    }

    /**
     * Temperature and pressure at a place.
     *
     * @param float $x Share of the horizontal axis.
     * @param float $y Share of the vertical axis, which is logarithmic.
     * @return float[]
     */
    private function get_condition(float $x, float $y): array {
        [[$cold, $hot], [$low, $high]] = $this->axes;
        return [$cold + $x * ($hot - $cold), $low * ($high / $low) ** $y];
    }

    /**
     * Places in the regions that are far from all lines.
     *
     * @return array<string, float[]> By phase, from left to right.
     */
    private function get_places(): array {
        if ($this->places !== null) {
            return $this->places;
        }
        $cells = [];
        for ($i = 0; $i < self::GRID; $i++) {
            for ($j = 0; $j < self::GRID; $j++) {
                $place = [($i + 0.5) / self::GRID, ($j + 0.5) / self::GRID];
                $cells[$this->diagram->get_phase(...$this->get_condition(...$place))->value][] = $place;
            }
        }
        $places = [];
        foreach ($cells as $phase => $own) {
            $others = array_merge([], ...array_values(array_diff_key($cells, [$phase => 1])));
            $best = -1.0;
            foreach ($own as [$x, $y]) {
                // The edges of the picture count as lines.
                $distance = min($x, 1 - $x, $y, 1 - $y) ** 2;
                foreach ($others as [$otherx, $othery]) {
                    $distance = min($distance, ($x - $otherx) ** 2 + ($y - $othery) ** 2);
                }
                if ($distance > $best) {
                    [$best, $places[$phase]] = [$distance, [$x, $y]];
                }
            }
        }
        uasort($places, static fn(array $one, array $other): int => $one <=> $other);
        return $this->places = $places;
    }

    #[\Override]
    protected function make_questions(): array {
        $questions = [];
        foreach (self::sort_weights($this->data['ask'] ?? ['regions' => 1], array_flip(self::ITEMS)) as $item => $weight) {
            array_push($questions, ...match ($item) {
                'regions' => $this->make_region_questions($weight),
                'points' => $this->make_point_questions($weight),
                'transition' => [$this->make_transition_question($weight)],
            });
        }
        return $questions;
    }

    /**
     * Questions about the regions.
     *
     * @param float $weight Weight of all of them together.
     * @return question[]
     */
    private function make_region_questions(float $weight): array {
        $questions = [];
        foreach (array_keys($this->get_places()) as $index => $phase) {
            $questions[] = new question(
                '_pd_region' . ($index + 1),
                'pd_region' . ($index + 1),
                get_string('region', 'qtype_unichem', self::NUMERALS[$index]),
                $weight / count($this->get_places()),
                $phase,
                phase::get_names()
            );
        }
        return $questions;
    }

    /**
     * Questions about the phase under certain conditions.
     *
     * @param float $weight Weight of all of them together.
     * @return question[]
     */
    private function make_point_questions(float $weight): array {
        $points = $this->data['points'];
        $total = array_sum(array_map(static fn(array $point): float => (float)($point['weight'] ?? 1), $points)) ?: 1.0;
        return array_map(function (array $point) use ($weight, $total): question {
            [$temperature, $pressure] = [(float)$point['temperature_k'], (float)$point['pressure_bar']];
            return new question(
                '_pd_p_' . $point['point_id'],
                'pd_p_' . $point['point_id'],
                trim($point['label'] ?? '') ?: get_string('phaseat', 'qtype_unichem', [
                    'temperature' => question::format($temperature, 6), 'pressure' => question::format($pressure, 6),
                ]),
                $weight * ($point['weight'] ?? 1) / $total,
                $this->diagram->get_phase($temperature, $pressure)->value,
                phase::get_names(),
                feedback: $point['feedback'] ?? ''
            );
        }, $points);
    }

    /**
     * Question about the temperature at which the gas forms.
     *
     * @param float $weight Weight.
     * @return question
     */
    private function make_transition_question(float $weight): question {
        $pressure = phase_validator::get_transition_pressure($this->data);
        [$cold, $hot] = $this->axes[0];
        return new question(
            '_pd_transition',
            'pd_transition',
            get_string('transitionat', 'qtype_unichem', question::format($pressure, 6)),
            $weight,
            $this->diagram->get_vapour_temperature($pressure),
            unit: 'K',
            absolute: (float)($this->data['tolerance'] ?? self::AXIS_SHARE * ($hot - $cold))
        );
    }

    /**
     * Lines between the regions.
     *
     * @param int $count Number of points of each line.
     * @return float[][][] Lines with temperatures and pressures.
     */
    private function get_lines(int $count): array {
        [[$cold], [$low, $high]] = $this->axes;
        [$triple, $critical] = [$this->diagram->triple, $this->diagram->critical];
        $shares = array_map(static fn(int $index): float => $index / ($count - 1), range(0, $count - 1));
        // The melting line is straight, but not on a logarithmic axis.
        $pressures = array_map(static fn(float $share): float => $triple[1] * ($high / $triple[1]) ** $share, $shares);
        $first = max($cold, $this->diagram->get_vapour_temperature(min($low, $triple[1])));
        $ends = [[$first, $triple[0]], [$triple[0], $critical[0]]];
        return [
            array_map(fn(float $pressure): array => [$this->diagram->get_melting_temperature($pressure), $pressure], $pressures),
            ...array_map(fn(array $end): array => array_map(function (float $share) use ($end): array {
                $temperature = $end[0] + $share * ($end[1] - $end[0]);
                return [$temperature, $this->diagram->get_vapour_pressure($temperature)];
            }, $shares), $ends),
        ];
    }

    /**
     * The picture of the diagram.
     *
     * @param bool $isnamed Whether the regions have their names instead of numbers.
     * @return array
     */
    private function export_plot(bool $isnamed): array {
        [$temperatures, [$low, $high]] = $this->axes;
        $names = phase::get_names();
        $texts = $ticks = [];
        foreach (array_keys($this->get_places()) as $index => $phase) {
            [$temperature, $pressure] = $this->get_condition(...$this->get_places()[$phase]);
            $texts[] = [
                'x' => round($temperature, 2), 'y' => round(log10($pressure), 4),
                'text' => $isnamed ? $names[$phase] : self::NUMERALS[$index],
            ];
        }
        for ($power = (int)ceil(log10($low) - 1e-9); $power <= log10($high) + 1e-9; $power++) {
            $ticks[] = [$power, abs($power) > 3 ? "1e$power" : (string)(10 ** $power)];
        }
        return [
            'kind' => 'curve', 'axis' => $temperatures, 'range' => [log10($low), log10($high)], 'points' => [],
            'curves' => array_map(static fn(array $line): array => array_map(
                static fn(array $point): array => [round($point[0], 2), round(log10($point[1]), 4)],
                $line
            ), $this->get_lines(self::POINTS)),
            'dots' => [[$this->diagram->critical[0], round(log10($this->diagram->critical[1]), 4)]],
            'texts' => $texts, 'yticks' => $ticks, 'label' => get_string('phasediagram', 'qtype_unichem'),
            'xlabel' => get_string('withunits', 'qtype_unichem', [
                'name' => get_string('temperature', 'qtype_unichem'), 'unit' => 'K',
            ]),
            'ylabel' => get_string('pressureaxis', 'qtype_unichem'),
        ];
    }

    #[\Override]
    public function export_task(): array {
        $rows = [];
        foreach ($this->get_lines(self::ROWS) as $index => $line) {
            foreach ($line as [$temperature, $pressure]) {
                $rows[] = [
                    get_string('linenumber', 'qtype_unichem', $index + 1),
                    question::format($temperature),
                    question::format($pressure),
                ];
            }
        }
        return [
            'name' => trim($this->data['name'] ?? ''),
            'columns' => [
                ['text' => get_string('line', 'qtype_unichem'), 'unit' => ''],
                ['text' => get_string('temperature', 'qtype_unichem'), 'unit' => 'K'],
                ['text' => get_string('pressurename', 'qtype_unichem'), 'unit' => 'bar'],
            ],
            'rows' => $rows,
            'isfolded' => true,
            'plots' => [$this->export_plot(false)],
            'questions' => self::export_questions($this->get_questions()),
        ];
    }

    #[\Override]
    public function export_key(): array {
        $key = parent::export_key();
        $key[count($key) - 1]['plot'] = $this->export_plot(true);
        return $key;
    }
}
