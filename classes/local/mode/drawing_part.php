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

use qtype_unichem\local\molecule\canonicalizer;
use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\molecule_exception;
use qtype_unichem\local\molecule\work_budget;

/**
 * A structure that students draw.
 *
 * The first structure of the author is the key. The others get full marks as well.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class drawing_part extends part_base {
    /** @var string Id of the item. Ids of cells start with a letter. */
    public const ID = '_drawing';

    /** @var string Name of the field. */
    private const FIELD = 'answer';

    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['name', 'structures', 'initial_canvas', 'resonance', 'weight', 'feedback', 'misconceptions'];

    #[\Override]
    public static function validate(mixed $data): array {
        if (!is_array($data) || array_diff(array_keys($data), self::KEYS)) {
            return [get_string('errordrawingkeys', 'qtype_unichem', implode(', ', self::KEYS))];
        }
        $texts = self::is_text($data['name'] ?? '') && self::is_text($data['feedback'] ?? '');
        if (!$texts || !self::is_weight($data['weight'] ?? 1) || !is_bool($data['resonance'] ?? false)) {
            return [get_string('errordrawingvalues', 'qtype_unichem')];
        }
        $error = structure_judge::validate_list($data['structures'] ?? null)
            ?: structure_judge::validate_misconceptions($data['misconceptions'] ?? []);
        if ($error !== '') {
            return [$error];
        }
        try {
            if (isset($data['initial_canvas'])) {
                drawing::from_data($data['initial_canvas'])->to_molecule(false);
            }
        } catch (molecule_exception $e) {
            return [get_string('errordrawinginitial', 'qtype_unichem', $e->getMessage())];
        }
        return [];
    }

    #[\Override]
    public function get_type(): string {
        return 'drawing';
    }

    #[\Override]
    public function get_field_names(): array {
        return [self::FIELD];
    }

    #[\Override]
    public function get_correct_response(): array {
        return [self::FIELD => $this->get_key_drawing()->to_json()];
    }

    /**
     * Drawing of the key.
     *
     * @return drawing
     */
    private function get_key_drawing(): drawing {
        return structure_judge::read_drawing($this->data['structures'][0]);
    }

    /**
     * Name of the item for students.
     *
     * @return string
     */
    private function get_label(): string {
        return trim($this->data['name'] ?? '') ?: get_string('structure', 'qtype_unichem');
    }

    /**
     * Whether nothing was drawn.
     *
     * @param array $response Answer.
     * @return bool
     */
    private static function is_blank(array $response): bool {
        $answer = self::read($response, self::FIELD);
        return $answer === '' || (json_decode($answer, true, 8)['atoms'] ?? null) === [];
    }

    #[\Override]
    public function grade(array $response): array {
        $answered = !self::is_blank($response);
        [$verdict, $text, $mistake] = $answered ? $this->judge(self::read($response, self::FIELD)) : [verdict::BLANK, '', null];
        return [self::ID => new item_result(
            self::ID,
            $this->get_label(),
            (float)($this->data['weight'] ?? 1),
            $verdict->fraction(),
            $answered,
            $mistake?->get_code() ?? $verdict->value,
            $verdict->description(),
            $text,
            $mistake?->get_feedback() ?? ''
        )];
    }

    /**
     * Tool for comparing structures.
     *
     * @param work_budget $budget Limit for the work on the answer.
     * @return structure_judge
     */
    private function get_judge(work_budget $budget = new work_budget()): structure_judge {
        return new structure_judge($this->data['structures'], $this->settings, $this->data['resonance'] ?? false, $budget);
    }

    /**
     * Check a drawing.
     *
     * @param string $answer Answer.
     * @return array Verdict, the structure as SMILES, and the typical mistake or null.
     */
    private function judge(string $answer): array {
        $budget = new work_budget();
        try {
            $molecule = drawing::from_json($answer)->to_molecule(false);
            $text = canonicalizer::canonicalise($molecule, true, $budget)->smiles;
            $verdict = $this->get_judge($budget)->judge($molecule);
            $mistake = $verdict === verdict::CORRECT
                ? null : structure_judge::find_misconception($this->data['misconceptions'] ?? [], $molecule, $budget);
        } catch (molecule_exception $e) {
            return [verdict::UNUSABLE, get_string('unreadabledrawing', 'qtype_unichem'), null];
        }
        return [$verdict, $text, $mistake];
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        if (self::is_blank($response)) {
            return get_string('pleasedraw', 'qtype_unichem');
        }
        try {
            drawing::from_json(self::read($response, self::FIELD))->to_molecule($this->settings->enforcestereo);
        } catch (molecule_exception $e) {
            return $e->getMessage();
        }
        return '';
    }

    #[\Override]
    public function export_task(): array {
        return [
            'name' => trim($this->data['name'] ?? ''),
            'field' => self::FIELD,
            'id' => self::ID,
            'initial' => isset($this->data['initial_canvas']) ? drawing::from_data($this->data['initial_canvas'])->to_json() : '',
            'width' => $this->settings->canvaswidth,
            'height' => $this->settings->canvasheight,
            'warnvalence' => $this->settings->valencelinter === settings::VALENCE_WARN,
        ];
    }

    #[\Override]
    public function get_feedback(): array {
        return [self::ID => $this->data['feedback'] ?? ''];
    }

    #[\Override]
    public function export_comparison(array $response): array {
        $answer = self::read($response, self::FIELD);
        return self::is_blank($response) ? [] : [self::ID => [
            'rights' => structure_judge::get_right_drawings($this->data['structures'], $this->data['resonance'] ?? false),
            'answer' => $answer, 'arrows' => false,
        ]];
    }

    #[\Override]
    public function export_key(): array {
        $drawing = $this->get_key_drawing();
        return [[
            'id' => self::ID,
            'label' => $this->get_label(),
            'answer' => $drawing->to_molecule()->get_formula(),
            'isformula' => true,
            'drawing' => $drawing->to_json(),
        ]];
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach ([...structure_judge::RANKS, verdict::VALENCE] as $verdict) {
            $outcomes[self::ID][$verdict->value] = $verdict;
        }
        foreach ($this->data['misconceptions'] ?? [] as $data) {
            $verdict = $this->get_judge()->judge(structure_judge::read_molecule($data['structure']));
            $mistake = new misconception($data, $verdict->fraction());
            $outcomes[self::ID][$mistake->get_code()] = $mistake;
        }
        return $outcomes;
    }
}
