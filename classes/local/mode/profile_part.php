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

use qtype_unichem\local\kinetics\constraint;
use qtype_unichem\local\kinetics\energy_profile;
use qtype_unichem\local\quantity\quantity;
use qtype_unichem\local\quantity\unit_converter;

/**
 * An energy profile to draw or to read.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class profile_part extends questions_part {
    /** @var string[] What students can be asked for. */
    public const ITEMS = ['points', 'order', 'barrier', 'reverse_barrier', 'change', 'rate_step', 'intermediates'];

    /** @var string Id of the item for the order of the energies. */
    private const ORDER = '_ep_order';

    /** @var float Accepted difference of an energy as a share of the axis. */
    private const AXIS_SHARE = 0.03;

    /** @var energy_profile Right energies. */
    private readonly energy_profile $profile;

    /** @var float[] Ends of the vertical axis. */
    private readonly array $range;

    /** @var string Unit of the energies. */
    private readonly string $unit;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see profile_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->profile = profile_validator::make_profile($data['points']);
        $this->range = profile_validator::get_range($data);
        $this->unit = $data['unit'] ?? 'kJ/mol';
    }

    #[\Override]
    public static function validate(mixed $data): array {
        $error = self::validate_frame($data, profile_validator::KEYS, self::ITEMS, ['points' => 1])
            ?: profile_validator::validate($data);
        return $error === '' ? [] : [get_string('errorprofile', 'qtype_unichem', $error)];
    }

    #[\Override]
    public function get_type(): string {
        return 'profile';
    }

    /**
     * Weights of what students are asked for.
     *
     * @return array<string, float> By name, see {@see profile_part::ITEMS}.
     */
    private function get_weights(): array {
        return self::sort_weights($this->data['ask'] ?? ['points' => 1], array_flip(self::ITEMS));
    }

    /**
     * Whether students draw the profile.
     *
     * @return bool
     */
    private function is_drawn(): bool {
        return (bool)array_intersect_key($this->get_weights(), ['points' => 1, 'order' => 1]);
    }

    /**
     * Id of the item of a point, also the name of its field after the underscore.
     *
     * @param array $point Entry of the point.
     * @return string
     */
    private static function get_point_id(array $point): string {
        // Names of other items have no second underscore after the prefix.
        return '_ep_p_' . $point['point_id'];
    }

    /**
     * Name of a point for students.
     *
     * @param array $point Entry of the point.
     * @return string
     */
    private static function get_point_label(array $point): string {
        return trim($point['label'] ?? '') ?: $point['point_id'];
    }

    /**
     * Points that students place.
     *
     * @return array[] Entries.
     */
    private function get_open_points(): array {
        return $this->is_drawn()
            ? array_filter($this->data['points'], static fn(array $point): bool => !($point['locked'] ?? false)) : [];
    }

    /**
     * Accepted difference of energies.
     *
     * @return float
     */
    private function get_tolerance(): float {
        return (float)($this->data['tolerance'] ?? self::AXIS_SHARE * ($this->range[1] - $this->range[0]));
    }

    #[\Override]
    protected function make_questions(): array {
        $weights = $this->get_weights();
        $points = $this->get_open_points();
        $total = array_sum(array_map(static fn(array $point): float => (float)($point['weight'] ?? 1), $points)) ?: 1.0;
        $questions = [];
        foreach ($points as $point) {
            $id = self::get_point_id($point);
            $questions[] = new question(
                $id,
                substr($id, 1),
                self::get_point_label($point),
                ($weights['points'] ?? 0) * ($point['weight'] ?? 1) / $total,
                (float)$point['energy'],
                unit: $this->unit,
                absolute: (float)($point['tolerance'] ?? $this->get_tolerance()),
                feedback: $point['feedback'] ?? ''
            );
        }
        foreach (array_diff_key($weights, ['points' => 1, 'order' => 1]) as $item => $weight) {
            $questions[] = new question(
                '_ep_' . $item,
                'ep_' . $item,
                get_string('profile_' . $item, 'qtype_unichem'),
                $weight,
                $this->solve($item, $this->profile),
                $item === 'rate_step' ? $this->get_transitions() : null,
                in_array($item, ['rate_step', 'intermediates'], true) ? '' : $this->unit,
                absolute: $item === 'intermediates' ? 0.0 : $this->get_tolerance()
            );
        }
        return $questions;
    }

    /**
     * Names of the transition states.
     *
     * @return array<string, string> By the id of the point.
     */
    private function get_transitions(): array {
        $transitions = array_filter($this->data['points'], static fn(array $point): bool => $point['transition'] ?? false);
        return array_combine(array_column($transitions, 'point_id'), array_map(self::get_point_label(...), $transitions));
    }

    /**
     * Right answer to a question about a profile.
     *
     * @param string $item Name of the question.
     * @param energy_profile $profile Energies.
     * @return float|string|null Null if there is none.
     */
    private function solve(string $item, energy_profile $profile): float|string|null {
        return match ($item) {
            'barrier' => $profile->get_barrier(true),
            'reverse_barrier' => $profile->get_barrier(false),
            'change' => $profile->get_change(),
            'rate_step' => $profile->get_highest(),
            'intermediates' => (float)$profile->count_intermediates(),
        };
    }

    /**
     * Energies of the student's own profile.
     *
     * @param array $response Answer.
     * @return energy_profile
     */
    private function read_profile(array $response): energy_profile {
        $energies = $this->profile->energies;
        foreach ($this->get_open_points() as $point) {
            $quantity = quantity::parse(self::read($response, substr(self::get_point_id($point), 1)));
            $value = $quantity === null
                ? null : unit_converter::convert($quantity->value, $quantity->unit ?: $this->unit, $this->unit);
            // A value can become too large for a number in the other unit.
            $energies[$point['point_id']] = $value !== null && is_finite($value) ? $value : null;
        }
        return new energy_profile($energies, array_keys($this->get_transitions()));
    }

    #[\Override]
    protected function get_own_question(question $question, array $response): ?question {
        $item = substr($question->id, strlen('_ep_'));
        if (!$this->get_open_points() || !in_array($item, ['barrier', 'reverse_barrier', 'change', 'rate_step'], true)) {
            return null;
        }
        $right = $this->solve($item, $this->read_profile($response));
        return $right === null ? null : $question->with($right);
    }

    /**
     * Check the order of the energies.
     *
     * @param array $response Answer.
     * @param float $weight Weight of the item.
     * @return item_result
     */
    private function grade_order(array $response, float $weight): item_result {
        $fields = array_map(static fn(array $point): string => substr(self::get_point_id($point), 1), $this->get_open_points());
        $isanswered = self::has_answer($response, $fields);
        $energies = $this->read_profile($response)->energies;
        $met = count(array_filter(
            $this->data['constraints'],
            fn(string $text): bool => constraint::parse($text)->is_met($energies, $this->get_tolerance())
        ));
        $share = $isanswered ? $met / count($this->data['constraints']) : 0.0;
        $verdict = match (true) {
            !$isanswered => verdict::BLANK,
            $share >= 1 => verdict::CORRECT,
            $share > 0 => verdict::SOMEORDER,
            default => verdict::ENERGYORDER,
        };
        return new item_result(
            self::ORDER,
            get_string('profile_order', 'qtype_unichem'),
            $weight,
            (float)$share,
            $isanswered,
            $verdict->value,
            $verdict->description(),
            $isanswered ? $this->write_order($energies) : ''
        );
    }

    /**
     * Write the points from the lowest to the highest.
     *
     * @param array $energies Energies by the id of the point.
     * @return string
     */
    private function write_order(array $energies): string {
        $labels = array_combine(array_column($this->data['points'], 'point_id'), array_map(
            self::get_point_label(...),
            $this->data['points']
        ));
        $energies = array_filter($energies, static fn(?float $energy): bool => $energy !== null);
        asort($energies);
        $text = '';
        $last = null;
        foreach ($energies as $id => $energy) {
            $text .= ($last === null ? '' : ($last === $energy ? ' = ' : ' < ')) . $labels[$id];
            $last = $energy;
        }
        return $text;
    }

    #[\Override]
    public function grade(array $response): array {
        $weights = $this->get_weights();
        $items = parent::grade($response);
        if (!isset($weights['points'])) {
            // The energies themselves do not count, only their order.
            $items = array_filter($items, static fn(string $id): bool => !str_starts_with($id, '_ep_p_'), ARRAY_FILTER_USE_KEY);
        }
        return isset($weights['order']) ? $items + [self::ORDER => $this->grade_order($response, $weights['order'])] : $items;
    }

    /**
     * The picture of the profile.
     *
     * @param array[] $open Points that are left out.
     * @return array
     */
    private function export_plot(array $open): array {
        $energies = array_diff_key($this->profile->energies, array_flip(array_column($open, 'point_id')));
        $ticks = $stops = [];
        foreach ($this->data['points'] as $index => $point) {
            $ticks[] = [$index + 1, self::get_point_label($point)];
            $stops[] = [
                'energy' => $energies[$point['point_id']] ?? null, 'transition' => $point['transition'] ?? false,
            ];
        }
        $quantity = get_string('quantity_' . ($this->data['quantity'] ?? 'energy'), 'qtype_unichem');
        return [
            'kind' => 'curve', 'axis' => [0.5, count($stops) + 0.5], 'range' => $this->range, 'points' => [],
            'stops' => $stops, 'xticks' => $ticks, 'xlabel' => get_string('reactioncoordinate', 'qtype_unichem'),
            'ylabel' => get_string('withunits', 'qtype_unichem', ['name' => $quantity, 'unit' => $this->unit]),
            'label' => get_string($open ? 'profileopen' : 'profileshown', 'qtype_unichem'),
        ];
    }

    #[\Override]
    public function export_task(): array {
        $open = $this->get_open_points();
        $questions = $this->get_questions();
        $points = [];
        foreach ($this->data['points'] as $point) {
            $question = $questions[self::get_point_id($point)] ?? null;
            unset($questions[self::get_point_id($point)]);
            $points[] = [
                'label' => self::get_point_label($point), 'transition' => $point['transition'] ?? false,
                'given' => $question === null ? question::format((float)$point['energy']) : '',
                'question' => $question?->export(),
            ];
        }
        return [
            'name' => trim($this->data['name'] ?? ''), 'unit' => $this->unit, 'plot' => $this->export_plot($open),
            'points' => $points, 'questions' => self::export_questions($questions),
        ];
    }

    #[\Override]
    public function get_feedback(): array {
        $weights = $this->get_weights();
        $feedback = parent::get_feedback();
        return isset($weights['points']) || !isset($weights['order'])
            ? $feedback : [self::ORDER => $this->data['feedback'] ?? ''] + $feedback;
    }

    #[\Override]
    public function export_comparison(array $response): array {
        $energies = $this->read_profile($response)->energies;
        if (!$this->is_drawn() || !array_filter($energies, 'is_float') || $energies === $this->profile->energies) {
            return [];
        }
        $stops = [];
        foreach ($this->data['points'] as $point) {
            $stops[] = ['energy' => $energies[$point['point_id']], 'transition' => $point['transition'] ?? false];
        }
        $key = $this->export_key();
        return [$key[count($key) - 1]['id'] => ['stops' => $stops]];
    }

    #[\Override]
    public function export_key(): array {
        $key = parent::export_key();
        if (isset($this->get_weights()['order'])) {
            $key[] = [
                'id' => self::ORDER, 'label' => get_string('profile_order', 'qtype_unichem'),
                'answer' => $this->write_order($this->profile->energies), 'isformula' => false,
            ];
        }
        if ($this->is_drawn()) {
            $key[count($key) - 1]['plot'] = $this->export_plot([]);
        }
        return $key;
    }

    #[\Override]
    public function get_outcomes(): array {
        $weights = $this->get_weights();
        $outcomes = array_intersect_key(parent::get_outcomes(), $this->grade([]));
        if (isset($weights['order'])) {
            foreach ([verdict::CORRECT, verdict::SOMEORDER, verdict::ENERGYORDER] as $verdict) {
                $outcomes[self::ORDER][$verdict->value] = $verdict;
            }
        }
        return $outcomes;
    }
}
