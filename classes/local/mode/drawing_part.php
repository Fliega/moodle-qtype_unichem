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
use qtype_unichem\local\molecule\drawing_maker;
use qtype_unichem\local\molecule\element;
use qtype_unichem\local\molecule\molecule;
use qtype_unichem\local\molecule\molecule_exception;
use qtype_unichem\local\molecule\similarity;
use qtype_unichem\local\molecule\smiles_parser;
use qtype_unichem\local\molecule\valence;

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
    private const KEYS = ['name', 'structures', 'initial_canvas', 'weight', 'feedback'];

    /** @var int Largest number of accepted structures. */
    private const MAX_STRUCTURES = 10;

    /** @var verdict[] Results from the best to the worst. */
    private const RANKS = [
        verdict::CORRECT, verdict::ENANTIOMER, verdict::STEREOMISSING, verdict::STEREO, verdict::ISOMER, verdict::DIFFERENT,
        verdict::UNUSABLE,
    ];

    #[\Override]
    public static function validate(mixed $data): array {
        if (!is_array($data) || array_diff(array_keys($data), self::KEYS)) {
            return [get_string('errordrawingkeys', 'qtype_unichem', implode(', ', self::KEYS))];
        }
        $texts = self::is_text($data['name'] ?? '') && self::is_text($data['feedback'] ?? '');
        if (!$texts || !self::is_weight($data['weight'] ?? 1)) {
            return [get_string('errordrawingvalues', 'qtype_unichem')];
        }
        $structures = $data['structures'] ?? null;
        $islist = is_array($structures) && $structures && array_is_list($structures);
        if (!$islist || count($structures) > self::MAX_STRUCTURES) {
            return [get_string('errordrawingstructures', 'qtype_unichem', self::MAX_STRUCTURES)];
        }
        foreach ($structures as $index => $structure) {
            $error = self::validate_structure($structure);
            if ($error !== '') {
                return [get_string('errordrawingstructure', 'qtype_unichem', ['number' => $index + 1, 'error' => $error])];
            }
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

    /**
     * Check a right structure.
     *
     * @param mixed $structure SMILES or a drawing.
     * @return string Problem; empty if there is none.
     */
    private static function validate_structure(mixed $structure): string {
        try {
            $molecule = self::read_structure($structure);
            if (!$molecule->atoms) {
                return get_string('errormoleculeempty', 'qtype_unichem');
            }
            $exceeded = array_search(valence::EXCEEDED, valence::check($molecule), true);
            if ($exceeded !== false) {
                return get_string('errordrawingvalence', 'qtype_unichem', element::get_symbol($molecule->atoms[$exceeded]->number));
            }
            if (is_string($structure)) {
                drawing_maker::make($molecule);
            } else {
                canonicalizer::canonicalise($molecule);
            }
        } catch (molecule_exception $e) {
            return $e->getMessage();
        }
        return '';
    }

    /**
     * The molecule of a right structure.
     *
     * @param mixed $structure SMILES or a drawing.
     * @return molecule
     * @throws molecule_exception If it cannot be read.
     */
    private static function read_structure(mixed $structure): molecule {
        return is_string($structure) ? smiles_parser::parse($structure) : drawing::from_data($structure)->to_molecule();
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
        $key = $this->data['structures'][0];
        return is_string($key) ? drawing_maker::make(smiles_parser::parse($key)) : drawing::from_data($key);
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
        [$verdict, $text] = $answered ? $this->judge(self::read($response, self::FIELD)) : [verdict::BLANK, ''];
        return [self::ID => new item_result(
            self::ID,
            $this->get_label(),
            (float)($this->data['weight'] ?? 1),
            $verdict->fraction(),
            $answered,
            $verdict->value,
            $verdict->description(),
            $text
        )];
    }

    /**
     * Check a drawing.
     *
     * @param string $answer Answer.
     * @return array Verdict and the structure as SMILES.
     */
    private function judge(string $answer): array {
        try {
            $molecule = drawing::from_json($answer)->to_molecule(false);
            $text = canonicalizer::canonicalise($molecule)->smiles;
            $ranks = array_map(
                fn(mixed $structure): int => array_search($this->compare(self::read_structure($structure), $molecule), self::RANKS),
                $this->data['structures']
            );
        } catch (molecule_exception $e) {
            return [verdict::UNUSABLE, get_string('unreadabledrawing', 'qtype_unichem')];
        }
        $verdict = self::RANKS[min($ranks)];
        $points = $this->settings->valencelinter !== settings::VALENCE_IGNORE && !$verdict->fraction()
            && in_array(valence::EXCEEDED, valence::check($molecule), true);
        return [$points ? verdict::VALENCE : $verdict, $text];
    }

    /**
     * Compare a drawing with a right structure.
     *
     * @param molecule $right Right structure.
     * @param molecule $molecule Structure of the student.
     * @return verdict
     */
    private function compare(molecule $right, molecule $molecule): verdict {
        return match (similarity::compare($right, $molecule, $this->settings->enforcestereo)) {
            similarity::SAME => verdict::CORRECT,
            similarity::ENANTIOMER => verdict::ENANTIOMER,
            similarity::STEREO_MISSING => verdict::STEREOMISSING,
            similarity::STEREO_DIFFERENT => verdict::STEREO,
            similarity::ISOMER => verdict::ISOMER,
            similarity::DIFFERENT => verdict::DIFFERENT,
        };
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
    public function export_key(): array {
        $drawing = $this->get_key_drawing();
        return [[
            'label' => $this->get_label(),
            'answer' => $drawing->to_molecule()->get_formula(),
            'isformula' => true,
            'drawing' => $drawing->to_json(),
        ]];
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach ([...self::RANKS, verdict::VALENCE] as $verdict) {
            $outcomes[self::ID][$verdict->value] = $verdict;
        }
        return $outcomes;
    }
}
