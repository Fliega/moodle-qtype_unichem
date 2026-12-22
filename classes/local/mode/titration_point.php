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
use qtype_unichem\local\quantity\quantity_key;
use qtype_unichem\local\titration\titration_curve;

/**
 * A point of a titration curve that students find.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class titration_point {
    /** @var string The point before any titrant is added. */
    private const START = 'start';

    /** @var string An equivalence point. */
    private const EQUIVALENCE = 'equivalence';

    /** @var string A point halfway to an equivalence point. */
    private const HALF = 'half_equivalence';

    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['point_id', 'at', 'number', 'volume_ml', 'label', 'weight', 'feedback'];

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see titration_point::validate()}.
     * @param titration_curve $curve Curve.
     * @param float[] $tolerances Accepted differences of the volume and the value.
     */
    public function __construct(
        /** @var array Entry in the definition. */
        private readonly array $data,
        /** @var titration_curve Curve. */
        private readonly titration_curve $curve,
        /** @var float[] Accepted differences of the volume and the value. */
        private readonly array $tolerances,
    ) {
    }

    /**
     * Check an entry.
     *
     * @param mixed $data Entry.
     * @param titration_curve $curve Curve.
     * @param float $max Largest volume of the axis.
     * @return string Name of the language string of the problem; empty if there is none.
     */
    public static function validate(mixed $data, titration_curve $curve, float $max): string {
        $id = is_array($data) ? $data['point_id'] ?? null : null;
        if (!is_string($id) || !preg_match('~^[A-Za-z][A-Za-z0-9_]{0,19}$~D', $id)) {
            return 'errorpointid';
        }
        $valid = !array_diff(array_keys($data), self::KEYS) && part_base::is_text($data['label'] ?? '')
            && part_base::is_text($data['feedback'] ?? '') && part_base::is_weight($data['weight'] ?? 1);
        if (!$valid) {
            return 'errorpointvalues';
        }
        $number = $data['number'] ?? 1;
        $volume = $data['volume_ml'] ?? 0;
        $isplace = isset($data['at'])
            ? in_array($data['at'], [self::START, self::EQUIVALENCE, self::HALF], true) && !isset($data['volume_ml'])
            : isset($data['volume_ml']);
        $isnumber = is_int($number) && $number >= 1 && $number <= $curve->count_equivalences();
        if (!$isplace || !$isnumber || !part_base::is_weight($volume)) {
            return 'errorpointplace';
        }
        $volume = (new self($data, $curve, []))->get_volume();
        return $volume >= $curve->get_first_volume() && $volume <= $max ? '' : 'errorpointrange';
    }

    /**
     * Whether students also find the volume.
     *
     * @return bool
     */
    private function asks_volume(): bool {
        return isset($this->data['at']) && $this->data['at'] !== self::START;
    }

    /**
     * Id of the item. Ids of cells start with a letter.
     *
     * @return string
     */
    public function get_id(): string {
        return '_tt_' . $this->data['point_id'];
    }

    /**
     * Names of the answer fields.
     *
     * @return array<string, string> Fields by what they hold: volume and value.
     */
    public function get_fields(): array {
        $name = 'tt_' . $this->data['point_id'];
        return ($this->asks_volume() ? ['volume' => $name . '_v'] : []) + ['value' => $name . '_y'];
    }

    /**
     * Volume of the titrant.
     *
     * @return float Volume in mL.
     */
    public function get_volume(): float {
        $number = $this->data['number'] ?? 1;
        return match ($this->data['at'] ?? '') {
            self::EQUIVALENCE => $this->curve->get_equivalence($number),
            self::HALF => $this->curve->get_equivalence($number - 0.5),
            default => (float)($this->data['volume_ml'] ?? 0),
        };
    }

    /**
     * Name of the point for students.
     *
     * @return string
     */
    public function get_label(): string {
        $label = trim($this->data['label'] ?? '');
        if ($label !== '') {
            return $label;
        }
        $at = $this->data['at'] ?? '';
        if (!$this->asks_volume()) {
            return $at === self::START
                ? get_string('pointstart', 'qtype_unichem')
                : get_string('pointvolume', 'qtype_unichem', (string)$this->get_volume());
        }
        $name = $at === self::HALF ? 'pointhalf' : 'pointequivalence';
        return $this->curve->count_equivalences() > 1
            ? get_string($name . 'number', 'qtype_unichem', $this->data['number'] ?? 1) : get_string($name, 'qtype_unichem');
    }

    /**
     * Weight relative to the other items.
     *
     * @return float
     */
    public function get_weight(): float {
        return (float)($this->data['weight'] ?? 1);
    }

    /**
     * Feedback of the author for answers that are not right.
     *
     * @return string
     */
    public function get_feedback(): string {
        return $this->data['feedback'] ?? '';
    }

    /**
     * An answer that earns full marks.
     *
     * @return array<string, string> Values by what they are: volume and value.
     */
    public function get_answer(): array {
        $volume = $this->get_volume();
        $answer = ['volume' => (string)round($volume, 2), 'value' => sprintf('%.2F', $this->curve->get_value($volume))];
        return array_intersect_key($answer, $this->get_fields());
    }

    /**
     * Write an answer in one line.
     *
     * @param string[] $answer Values by what they are.
     * @return string Text such as 25 mL, pH 8.72.
     */
    public function write(array $answer): string {
        $unit = $this->curve->get_unit();
        $texts = [];
        foreach ($answer as $kind => $value) {
            $texts[] = match (true) {
                $value === '' => "\u{2013}",
                // Students can type the unit themselves.
                !is_numeric($value) => $value,
                $kind === 'volume' => $value . ' mL',
                default => $unit === 'pH' ? 'pH ' . $value : $value . ' ' . $unit,
            };
        }
        return implode(', ', $texts);
    }

    /**
     * Compare the values with the right ones.
     *
     * @param string[] $answer Values by what they are.
     * @return array<string, outcome>
     */
    public function check(array $answer): array {
        $volume = $this->get_volume();
        // Right answers are shown with two decimal places and must stay right.
        $tolerances = array_map(static fn(float $tolerance): float => max($tolerance, 0.005), $this->tolerances);
        $keys = [
            'volume' => new quantity_key($volume, 'mL', true, 0.0, $tolerances[0]),
            'value' => new quantity_key($this->curve->get_value($volume), $this->curve->get_unit(), true, 0.0, $tolerances[1]),
        ];
        $outcomes = [];
        foreach ($answer as $kind => $value) {
            $outcomes[$kind] = $keys[$kind]->check($value);
        }
        return $outcomes;
    }

    /**
     * Result of an answer.
     *
     * @param string[] $answer Values by what they are.
     * @return verdict
     */
    public function judge(array $answer): verdict {
        if (implode('', $answer) === '') {
            return verdict::BLANK;
        }
        $outcomes = $this->check($answer);
        $right = array_keys($outcomes, outcome::CORRECT, true);
        return match (true) {
            count($right) === count($outcomes) => verdict::CORRECT,
            $right === ['volume'] => verdict::ONLYVOLUME,
            $right === ['value'] => verdict::ONLYVALUE,
            default => verdict::INCORRECT,
        };
    }

    /**
     * What students may know about the point.
     *
     * @return array
     */
    public function export(): array {
        return [
            'id' => $this->get_id(),
            'label' => $this->get_label(),
            'fields' => $this->get_fields(),
            'given' => $this->asks_volume() ? '' : (string)round($this->get_volume(), 2),
        ];
    }
}
