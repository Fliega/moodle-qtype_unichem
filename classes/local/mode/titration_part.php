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

use qtype_unichem\local\quantity\outcome;
use qtype_unichem\local\titration\titration_curve;

/**
 * Titration curve to read, or points of a curve to work out.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class titration_part extends part_base {
    /** @var int Number of points of the curve that is shown. */
    private const POINTS = 401;

    /** @var int Number of rows of the table with values of the curve. */
    private const ROWS = 21;

    /** @var float Accepted difference of the volume as a share of the axis. */
    private const VOLUME_SHARE = 0.02;

    /** @var array<string, float> Accepted difference of the value by its unit. */
    private const VALUE_TOLERANCES = ['pH' => 0.5, 'V' => 0.05];

    /** @var titration_curve Curve. */
    private readonly titration_curve $curve;

    /** @var titration_point[] Points that students find. */
    private readonly array $points;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see titration_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $curve = $this->curve = titration_validator::make_curve($data);
        $tolerances = [
            (float)($data['tolerance']['volume_ml'] ?? self::VOLUME_SHARE * $data['max_volume_ml']),
            (float)($data['tolerance']['value'] ?? self::VALUE_TOLERANCES[$curve->get_unit()]),
        ];
        $this->points = array_map(
            static fn(array $point): titration_point => new titration_point($point, $curve, $tolerances),
            $data['points']
        );
    }

    #[\Override]
    public static function validate(mixed $data): array {
        $error = titration_validator::validate($data);
        return $error === '' ? [] : [get_string('errortitration', 'qtype_unichem', $error)];
    }

    #[\Override]
    public function get_type(): string {
        return 'titration';
    }

    /**
     * Answer to a point.
     *
     * @param array $response Answer.
     * @param titration_point $point Point.
     * @return array<string, string> Values by what they are.
     */
    private static function read_point(array $response, titration_point $point): array {
        return array_map(static fn(string $field): string => self::read($response, $field), $point->get_fields());
    }

    #[\Override]
    public function get_correct_response(): array {
        $response = [];
        foreach ($this->points as $point) {
            $answer = $point->get_answer();
            foreach ($point->get_fields() as $kind => $field) {
                $response[$field] = $answer[$kind];
            }
        }
        return $response;
    }

    #[\Override]
    public function grade(array $response): array {
        $items = [];
        foreach ($this->points as $point) {
            $answer = self::read_point($response, $point);
            $verdict = $point->judge($answer);
            $isanswered = $verdict !== verdict::BLANK;
            $items[$point->get_id()] = new item_result(
                $point->get_id(),
                $point->get_label(),
                $point->get_weight(),
                $verdict->fraction(),
                $isanswered,
                $verdict->value,
                $verdict->description(),
                $isanswered ? $point->write($answer) : ''
            );
        }
        return $items;
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $unreadable = [];
        foreach ($this->points as $point) {
            $problems = [outcome::UNREADABLE, outcome::WRONGUNIT];
            foreach ($point->check(self::read_point($response, $point)) as $outcome) {
                if (in_array($outcome, $problems, true)) {
                    $unreadable[$point->get_id()] = $point->get_label();
                }
            }
        }
        if ($unreadable) {
            return get_string('pleasecorrect', 'qtype_unichem', implode('; ', $unreadable));
        }
        return self::is_filled($response, $this->get_field_names()) ? '' : get_string('pleasefillall', 'qtype_unichem');
    }

    /**
     * Points of the curve at even distances.
     *
     * @param int $count Number of points.
     * @return float[][] Volumes and values.
     */
    private function sample(int $count): array {
        [$first, $last] = [$this->curve->get_first_volume(), (float)$this->data['max_volume_ml']];
        return array_map(function (int $index) use ($first, $last, $count): array {
            $volume = $first + ($last - $first) * $index / ($count - 1);
            return [round($volume, 3), round($this->curve->get_value($volume), 3)];
        }, range(0, $count - 1));
    }

    /**
     * The picture of the curve.
     *
     * @param bool $iscurveshown Whether the curve is there, and not only the axes.
     * @return array
     */
    private function export_plot(bool $iscurveshown): array {
        return [
            'kind' => 'curve',
            'axis' => [0, (float)$this->data['max_volume_ml']],
            'range' => $this->curve->get_range(),
            'points' => $iscurveshown ? $this->sample(self::POINTS) : [],
        ];
    }

    #[\Override]
    public function export_task(): array {
        $iscurveshown = $this->data['show_curve'] ?? true;
        return [
            'name' => trim($this->data['name'] ?? ''),
            'unit' => $this->curve->get_unit(),
            'plot' => $this->export_plot($iscurveshown),
            'rows' => $iscurveshown ? $this->sample(self::ROWS) : [],
            'points' => array_map(static fn(titration_point $point): array => $point->export(), $this->points),
        ];
    }

    #[\Override]
    public function get_feedback(): array {
        $feedback = [];
        foreach ($this->points as $point) {
            $feedback[$point->get_id()] = $point->get_feedback();
        }
        return $feedback;
    }

    #[\Override]
    public function export_key(): array {
        $marks = $items = [];
        foreach ($this->points as $point) {
            $marks[] = ['x' => $point->get_volume(), 'y' => $this->curve->get_value($point->get_volume())];
            $items[] = [
                'id' => $point->get_id(), 'label' => $point->get_label(),
                'answer' => $point->write($point->get_answer()), 'isformula' => false,
            ];
        }
        $items[count($items) - 1]['plot'] = $this->export_plot(true) + ['marks' => $marks, 'unit' => $this->curve->get_unit()];
        return $items;
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach ($this->points as $point) {
            $verdicts = [verdict::CORRECT, verdict::INCORRECT];
            if (count($point->get_fields()) > 1) {
                array_push($verdicts, verdict::ONLYVOLUME, verdict::ONLYVALUE);
            }
            foreach ($verdicts as $verdict) {
                $outcomes[$point->get_id()][$verdict->value] = $verdict;
            }
        }
        return $outcomes;
    }
}
