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

use qtype_unichem\local\molecule\work_budget;

/**
 * Steps of a mechanism or a synthesis.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class steps_part extends part_base {
    /** @var int Largest number of steps. */
    private const MAX_STEPS = 10;

    /** @var step[] Steps. */
    private readonly array $steps;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see steps_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->steps = array_map(
            static fn(array $step, int $index): step => new step($step, $index + 1, $settings),
            $data,
            array_keys($data)
        );
    }

    #[\Override]
    public static function validate(mixed $data): array {
        if (!is_array($data) || !$data || !array_is_list($data) || count($data) > self::MAX_STEPS) {
            return [get_string('errorsteps', 'qtype_unichem', self::MAX_STEPS)];
        }
        $errors = [];
        $before = null;
        foreach ($data as $index => $step) {
            $error = step_validator::validate($step, $before);
            if ($error !== '') {
                $errors[] = get_string('steperror', 'qtype_unichem', ['number' => $index + 1, 'error' => $error]);
            }
            $before = $error === '' ? $step : null;
        }
        return $errors;
    }

    #[\Override]
    public function get_type(): string {
        return 'steps';
    }

    #[\Override]
    public function get_field_names(): array {
        return array_map(static fn(step $step): string => $step->get_field(), $this->steps);
    }

    #[\Override]
    public function get_correct_response(): array {
        $response = [];
        foreach ($this->steps as $step) {
            $response[$step->get_field()] = $step->get_key()->to_json();
        }
        return $response;
    }

    #[\Override]
    public function grade(array $response): array {
        $items = [];
        $before = null;
        $budget = new work_budget();
        foreach ($this->steps as $step) {
            $answer = self::read($response, $step->get_field());
            $item = $items[$step->get_id()] = $step->grade($answer, $before, $budget);
            // Only a wrong structure is carried forward.
            $iscarried = $this->settings->cascadegrading && $item->answered && $item->fraction < 1;
            $before = $iscarried && $step->get_task() !== step::ARROWS ? $answer : null;
        }
        return $items;
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $errors = array_map(
            static fn(step $step): string => $step->get_validation_error(self::read($response, $step->get_field())),
            $this->steps
        );
        return implode(' ', array_filter($errors, static fn(string $error): bool => $error !== ''));
    }

    #[\Override]
    public function export_task(): array {
        return ['steps' => array_map(static fn(step $step): array => $step->export_task(), $this->steps)];
    }

    #[\Override]
    public function get_feedback(): array {
        $feedback = [];
        foreach ($this->steps as $step) {
            $feedback[$step->get_id()] = $step->get_feedback();
        }
        return $feedback;
    }

    #[\Override]
    public function export_comparison(array $response): array {
        $pictures = [];
        foreach ($this->steps as $step) {
            $pictures[$step->get_id()] = $step->export_comparison(self::read($response, $step->get_field()));
        }
        return array_filter($pictures);
    }

    #[\Override]
    public function export_key(): array {
        return array_map(static function (step $step): array {
            $drawing = $step->get_key();
            $isstructure = $step->get_task() === step::STRUCTURE;
            return [
                'id' => $step->get_id(),
                'label' => $step->get_label(),
                'answer' => $isstructure ? $drawing->to_molecule()->get_formula() : $drawing->describe_arrows(),
                'isformula' => $isstructure,
                'drawing' => $drawing->to_json(),
            ];
        }, $this->steps);
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach ($this->steps as $step) {
            $outcomes[$step->get_id()] = $step->get_outcomes();
        }
        return $outcomes;
    }
}
