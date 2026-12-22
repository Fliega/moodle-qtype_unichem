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

use qtype_unichem\local\complex\crystal_field;
use qtype_unichem\local\quantity\outcome;
use qtype_unichem\local\quantity\quantity_key;

/**
 * A crystal field diagram to fill with electrons, and questions about it. The key is calculated from ion, geometry and spin.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class field_part extends part_base {
    /** @var array<string, string> What students can be asked for, with the ids of the items. */
    public const ITEMS = [
        'diagram' => '_cf_diagram', 'spin' => '_cf_spin', 'unpaired' => '_cf_unpaired', 'cfse' => '_cf_cfse',
        'moment' => '_cf_moment',
    ];

    /** @var array<string, string> Fields of the items with a single one. */
    private const FIELDS = ['spin' => 'cf_spin', 'unpaired' => 'cf_unpaired', 'cfse' => 'cf_cfse', 'moment' => 'cf_moment'];

    /** @var array<string, string> Contents of an orbital by their code. */
    public const CONTENTS = ['u' => "\u{2191}", 'd' => "\u{2193}", 'ud' => "\u{2191}\u{2193}"];

    /** @var float Accepted difference of the stabilisation energy as a share of the splitting. */
    private const ENERGY_TOLERANCE = 0.05;

    /** @var float Accepted difference of the magnetic moment for rounding, whatever the tolerance of the question. */
    private const MOMENT_ROUNDING = 0.005;

    /** @var crystal_field Orbitals of the ion. */
    private readonly crystal_field $field;

    /** @var array<string, int> Right number of electrons by orbital. */
    private readonly array $filled;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see field_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->field = field_validator::make_field($data);
        $this->filled = $this->field->fill(($data['spin_state'] ?? 'high') === 'high');
    }

    #[\Override]
    public static function validate(mixed $data): array {
        $error = field_validator::validate($data);
        return $error === '' ? [] : [get_string('errorfield', 'qtype_unichem', $error)];
    }

    #[\Override]
    public function get_type(): string {
        return 'field';
    }

    /**
     * Weights of what students are asked for.
     *
     * @return array<string, float> By key of {@see field_part::ITEMS}.
     */
    private function get_weights(): array {
        return self::sort_weights($this->data['ask'] ?? ['diagram' => 1], self::ITEMS);
    }

    /**
     * Fields of the orbitals.
     *
     * @return array<string, string> By orbital.
     */
    private function get_orbital_fields(): array {
        $orbitals = array_merge(...array_values($this->field->get_levels()));
        return array_combine($orbitals, array_map(static fn(string $orbital): string => 'cf_' . $orbital, $orbitals));
    }

    /**
     * What an answer has in each orbital.
     *
     * @param array $response Answer.
     * @return array<string, string> Codes of the contents by orbital, empty texts for empty orbitals.
     */
    private function read_orbitals(array $response): array {
        return array_map(
            static fn(string $field): string => self::read_choice($response, $field, array_keys(self::CONTENTS)),
            $this->get_orbital_fields()
        );
    }

    /**
     * Name of a spin state for students.
     *
     * @return array<string, string> Names by value.
     */
    private static function get_spin_states(): array {
        return ['high' => get_string('highspin', 'qtype_unichem'), 'low' => get_string('lowspin', 'qtype_unichem')];
    }

    /**
     * Right answer to a question about filled orbitals.
     *
     * @param string $item Key of {@see field_part::FIELDS}.
     * @param int[] $filled Electrons by orbital.
     * @return string|float Text for a choice, otherwise a number.
     */
    private function solve(string $item, array $filled): string|float {
        $levels = $this->field->count_by_level($filled);
        return match ($item) {
            'spin' => $levels === $this->field->count_by_level($this->field->fill(true)) ? 'high' : 'low',
            'unpaired' => (float)crystal_field::count_unpaired($filled),
            'cfse' => $this->field->get_energy($filled),
            'moment' => crystal_field::get_moment($filled),
        };
    }

    #[\Override]
    public function get_correct_response(): array {
        $response = [];
        $codes = ['', 'u', 'ud'];
        foreach (array_keys($this->get_weights()) as $item) {
            if ($item === 'diagram') {
                foreach ($this->get_orbital_fields() as $orbital => $field) {
                    $response[$field] = $codes[$this->filled[$orbital]];
                }
                continue;
            }
            $right = $this->solve($item, $this->filled);
            $response[self::FIELDS[$item]] = is_string($right) ? $right : (string)round($right, 2);
        }
        return $response;
    }

    /**
     * Check the diagram.
     *
     * @param string[] $orbitals Contents by orbital.
     * @return verdict
     */
    private function judge_diagram(array $orbitals): verdict {
        if (!array_filter($orbitals)) {
            return verdict::BLANK;
        }
        $filled = array_map('strlen', $orbitals);
        if (array_sum($filled) !== $this->field->electrons) {
            return verdict::DELECTRONS;
        }
        $levels = $this->field->count_by_level($filled);
        $right = $this->field->count_by_level($this->filled);
        if ($levels === $right) {
            // Unpaired electrons are parallel, and there are as many as the level allows.
            $single = array_unique(array_filter($orbitals, static fn(string $content): bool => strlen($content) === 1));
            $isunpaired = crystal_field::count_unpaired($filled) === crystal_field::count_unpaired($this->filled);
            return $isunpaired && count($single) <= 1 ? verdict::CORRECT : verdict::HUND;
        }
        $states = array_map(fn(bool $high): array => $this->field->count_by_level($this->field->fill($high)), [true, false]);
        return in_array($levels, $states, true) ? verdict::SPINSTATE : verdict::LEVELS;
    }

    /**
     * Compare the answer to a question with a right one.
     *
     * @param string $answer Answer.
     * @param string $item Key of {@see field_part::FIELDS}.
     * @param int[] $filled Electrons by orbital.
     * @return outcome
     */
    private function compare(string $answer, string $item, array $filled): outcome {
        $right = $this->solve($item, $filled);
        if (is_string($right)) {
            return $answer === $right ? outcome::CORRECT : outcome::INCORRECT;
        }
        $tolerance = match ($item) {
            'cfse' => self::ENERGY_TOLERANCE,
            'moment' => max(self::MOMENT_ROUNDING, $this->settings->numerictolerance / 100 * $right),
            default => 0.0,
        };
        $outcome = (new quantity_key($right, '', true, 0, $tolerance))->check($answer);
        // Some textbooks give the energy that is gained as a positive number.
        return $item === 'cfse' && $outcome === outcome::INCORRECT
            ? (new quantity_key(-$right, '', true, 0, $tolerance))->check($answer) : $outcome;
    }

    /**
     * Check the answer to a question.
     *
     * @param array $response Answer.
     * @param string $item Key of {@see field_part::FIELDS}.
     * @param verdict|null $diagram Verdict on the diagram of the student, null if there is none.
     * @return possible_result One of {@see verdict} or {@see outcome}.
     */
    private function judge_question(array $response, string $item, ?verdict $diagram): possible_result {
        $answer = $item === 'spin'
            ? self::read_choice($response, self::FIELDS[$item], array_keys(self::get_spin_states()))
            : self::read($response, self::FIELDS[$item]);
        if ($answer === '') {
            return outcome::BLANK;
        }
        $outcome = $this->compare($answer, $item, $this->filled);
        $wrong = [verdict::HUND, verdict::SPINSTATE, verdict::LEVELS];
        if ($outcome === outcome::INCORRECT && $this->settings->cascadegrading && in_array($diagram, $wrong, true)) {
            $own = array_map('strlen', $this->read_orbitals($response));
            return $this->compare($answer, $item, $own) === outcome::CORRECT ? verdict::FOLLOWS : $outcome;
        }
        return $outcome;
    }

    #[\Override]
    public function grade(array $response): array {
        $items = [];
        $diagram = null;
        foreach ($this->get_weights() as $item => $weight) {
            if ($item === 'diagram') {
                $verdict = $diagram = $this->judge_diagram($this->read_orbitals($response));
            } else {
                $verdict = $this->judge_question($response, $item, $diagram);
            }
            $isanswered = $verdict !== verdict::BLANK && $verdict !== outcome::BLANK;
            $id = self::ITEMS[$item];
            $items[$id] = new item_result(
                $id,
                get_string('field_' . $item, 'qtype_unichem'),
                $weight,
                $verdict->fraction(),
                $isanswered,
                $verdict->value,
                $verdict->description(),
                $isanswered ? $this->write($response, $item) : ''
            );
        }
        return $items;
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $unreadable = [];
        $isfilled = true;
        foreach ($this->grade($response) as $id => $item) {
            $isfilled = $isfilled && $item->answered;
            if (in_array($item->code, [outcome::UNREADABLE->value, outcome::WRONGUNIT->value], true)) {
                $unreadable[$id] = $item->label;
            }
        }
        if ($unreadable) {
            return get_string('pleasecorrect', 'qtype_unichem', implode('; ', $unreadable));
        }
        return $isfilled ? '' : get_string('pleasefillall', 'qtype_unichem');
    }

    /**
     * Unit of a question.
     *
     * @param string $item Key of {@see field_part::FIELDS}.
     * @return string
     */
    private function get_unit(string $item): string {
        return match ($item) {
            'cfse' => $this->data['geometry'] === 'tetrahedral' ? "\u{0394}t" : "\u{0394}o",
            'moment' => "\u{03BC}B",
            default => '',
        };
    }

    /**
     * An answer in one line.
     *
     * @param array $response Answer.
     * @param string $item Key of {@see field_part::ITEMS}.
     * @return string
     */
    private function write(array $response, string $item): string {
        if ($item !== 'diagram') {
            $answer = self::read($response, self::FIELDS[$item]);
            return $item === 'spin' ? self::get_spin_states()[$answer] : trim($answer . ' ' . $this->get_unit($item));
        }
        $contents = $this->read_orbitals($response);
        $texts = [];
        foreach ($this->field->get_levels() as $level => $orbitals) {
            $codes = array_map(static fn(string $one): string => self::CONTENTS[$contents[$one]] ?? "\u{2013}", $orbitals);
            $texts[] = $level . ': ' . implode(' ', $codes);
        }
        return implode('; ', $texts);
    }

    /**
     * Name of the ion.
     *
     * @return string Such as Co^3+.
     */
    private function get_ion(): string {
        $state = $this->data['oxidation_state'];
        $size = abs($state) === 1 ? '' : abs($state);
        return $this->data['metal'] . ($state === 0 ? '' : '^' . $size . ($state > 0 ? '+' : '-'));
    }

    #[\Override]
    public function export_task(): array {
        $fields = $this->get_orbital_fields();
        $levels = $questions = [];
        foreach (isset($this->get_weights()['diagram']) ? $this->field->get_levels() : [] as $level => $orbitals) {
            $levels[] = ['name' => $level, 'fields' => array_intersect_key($fields, array_flip($orbitals))];
        }
        foreach (array_keys(array_intersect_key(self::FIELDS, $this->get_weights())) as $item) {
            $questions[] = [
                'id' => self::ITEMS[$item], 'label' => get_string('field_' . $item, 'qtype_unichem'),
                'field' => self::FIELDS[$item], 'options' => $item === 'spin' ? self::get_spin_states() : null,
                'unit' => $this->get_unit($item),
            ];
        }
        return [
            'name' => trim($this->data['name'] ?? '') ?: $this->get_ion(),
            'geometry' => $this->data['geometry'],
            'id' => self::ITEMS['diagram'],
            'levels' => $levels,
            'questions' => $questions,
        ];
    }

    #[\Override]
    public function get_feedback(): array {
        // One text for the whole part, shown once.
        return [self::ITEMS[array_key_first($this->get_weights())] => $this->data['feedback'] ?? ''];
    }

    #[\Override]
    public function export_key(): array {
        $response = $this->get_correct_response();
        $key = [];
        foreach (array_keys($this->get_weights()) as $item) {
            $key[] = [
                'id' => self::ITEMS[$item],
                'label' => get_string('field_' . $item, 'qtype_unichem'),
                'answer' => $this->write($response, $item),
                'isformula' => false,
            ];
        }
        return $key;
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach (array_keys($this->get_weights()) as $item) {
            $results = match ($item) {
                'diagram' => [
                    verdict::CORRECT, verdict::HUND, verdict::SPINSTATE, verdict::LEVELS, verdict::DELECTRONS,
                ],
                'spin' => [outcome::CORRECT, verdict::FOLLOWS, outcome::INCORRECT],
                default => [outcome::CORRECT, verdict::FOLLOWS, outcome::INCORRECT, outcome::WRONGUNIT, outcome::UNREADABLE],
            };
            foreach ($results as $result) {
                $outcomes[self::ITEMS[$item]][$result->value] = $result;
            }
        }
        return $outcomes;
    }
}
