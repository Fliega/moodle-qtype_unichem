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
use qtype_unichem\local\quantity\quantity;
use qtype_unichem\local\quantity\quantity_key;

/**
 * A single question with one field: a number with a unit, or a choice.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class question {
    /** @var int Significant figures of the right answers that are shown. */
    private const FIGURES = 4;

    /**
     * Constructor.
     *
     * @param string $id Id of the item.
     * @param string $field Name of the field.
     * @param string $label Name for students.
     * @param float $weight Weight relative to the other items.
     * @param float|string $right Right number, or the value of the right choice.
     * @param array|null $options Texts of the choices by value, null for a number.
     * @param string $unit Unit of the number.
     * @param bool $unitshown Whether the unit is printed next to the field.
     * @param float $relative Accepted difference as a share of the right number.
     * @param float $absolute Accepted difference in the unit of the right number. The larger one counts.
     * @param string $feedback Feedback of the author.
     */
    public function __construct(
        /** @var string Id of the item. */
        public readonly string $id,
        /** @var string Name of the field. */
        public readonly string $field,
        /** @var string Name for students. */
        public readonly string $label,
        /** @var float Weight relative to the other items. */
        public readonly float $weight,
        /** @var float|string Right number, or the value of the right choice. */
        private readonly float|string $right,
        /** @var array<string, string>|null Texts of the choices by value. */
        private readonly ?array $options = null,
        /** @var string Unit of the number. */
        private readonly string $unit = '',
        /** @var bool Whether the unit is printed next to the field. */
        private readonly bool $unitshown = true,
        /** @var float Accepted difference as a share of the right number. */
        private readonly float $relative = 0.0,
        /** @var float Accepted difference in the unit of the right number. */
        private readonly float $absolute = 0.0,
        /** @var string Feedback of the author. */
        public readonly string $feedback = '',
    ) {
    }

    /**
     * Write a number.
     *
     * @param float $value Number.
     * @param int $figures Significant figures.
     * @return string Such as 12.35 or 1.235e-5.
     */
    public static function format(float $value, int $figures = self::FIGURES): string {
        [$mantissa, $exponent] = explode('E', sprintf('%.' . ($figures - 1) . 'E', $value));
        $rounded = (float)($mantissa . 'E' . $exponent);
        if ($rounded == 0) {
            return '0';
        }
        return abs($rounded) >= 1e-3 && abs($rounded) < 1e6
            ? (string)$rounded : (string)(float)$mantissa . 'e' . (int)$exponent;
    }

    /**
     * The same question with another right answer.
     *
     * @param float|string $right Right number or choice.
     * @param string|null $unit Unit, null to keep it.
     * @return self
     */
    public function with(float|string $right, ?string $unit = null): self {
        return new self(
            $this->id,
            $this->field,
            $this->label,
            $this->weight,
            $right,
            $this->options,
            $unit ?? $this->unit,
            $this->unitshown,
            $this->relative,
            $this->absolute,
            $this->feedback
        );
    }

    /**
     * An answer that earns full marks.
     *
     * @return string
     */
    public function get_answer(): string {
        if (is_string($this->right)) {
            return $this->right;
        }
        return self::format($this->right) . ($this->unitshown ? '' : ' ' . $this->unit);
    }

    /**
     * Read the answer.
     *
     * @param array $response Answer to the whole question.
     * @return string Empty if there is none, or one that cannot be chosen.
     */
    public function read(array $response): string {
        $answer = trim((string)($response[$this->field] ?? ''));
        return $this->options === null || isset($this->options[$answer]) ? $answer : '';
    }

    /**
     * Compare an answer with the right one.
     *
     * @param string $answer Answer from {@see question::read()}.
     * @return outcome
     */
    public function check(string $answer): outcome {
        if (is_string($this->right)) {
            return match ($answer) {
                '' => outcome::BLANK,
                $this->right => outcome::CORRECT,
                default => outcome::INCORRECT,
            };
        }
        // Right answers are shown with a few figures and must stay right.
        // One that is too large for a number cannot be shown, and no answer is close to it.
        $rounding = is_finite($this->right) ? 1.001 * abs($this->right - (float)self::format($this->right)) : INF;
        $tolerance = max($this->absolute, $this->relative * abs($this->right), $rounding);
        return (new quantity_key($this->right, $this->unit, $this->unitshown, 0.0, $tolerance))->check($answer);
    }

    /**
     * An answer in one line.
     *
     * @param string $answer Answer from {@see question::read()}.
     * @return string
     */
    public function write(string $answer): string {
        if ($this->options !== null) {
            return $this->options[$answer] ?? '';
        }
        return $this->unitshown && quantity::parse($answer)?->unit === '' ? trim($answer . ' ' . $this->unit) : $answer;
    }

    /**
     * What students may know about the question.
     *
     * @return array
     */
    public function export(): array {
        return [
            'id' => $this->id, 'label' => $this->label, 'field' => $this->field, 'options' => $this->options,
            'unit' => $this->unitshown ? $this->unit : '', 'needsunit' => !$this->unitshown,
        ];
    }

    /**
     * All results the question can have.
     *
     * @return possible_result[]
     */
    public function get_outcomes(): array {
        $outcomes = [outcome::CORRECT, verdict::FOLLOWS, outcome::INCORRECT];
        if ($this->options === null) {
            array_push($outcomes, outcome::WRONGUNIT, outcome::UNREADABLE);
        }
        return $this->unitshown ? $outcomes : [...$outcomes, outcome::MISSINGUNIT];
    }
}
