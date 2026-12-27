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

use qtype_unichem\local\complex\arrangement;
use qtype_unichem\local\complex\geometry;
use qtype_unichem\local\complex\ligand;
use qtype_unichem\local\complex\symmetry;

/**
 * A complex to build, and questions about its isomers and symmetry. All answers except the complex itself are calculated.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class complex_part extends part_base {
    /** @var array<string, string> What students can be asked for, with the ids of the items. */
    public const ITEMS = [
        'structure' => '_cx_structure', 'isomer' => '_cx_isomer', 'isomers' => '_cx_isomers', 'chirality' => '_cx_chirality',
        'point_group' => '_cx_group',
    ];

    /** @var array<string, string> Fields of the items with a single one. */
    private const FIELDS = [
        'isomer' => 'cx_isomer', 'isomers' => 'cx_isomers', 'chirality' => 'cx_chirality', 'point_group' => 'cx_group',
    ];

    /** @var string Field for the geometry. */
    private const GEOMETRY = 'cx_geometry';

    /** @var int Number of positions of the largest geometry. */
    private const MAX_SITES = 6;

    /** @var arrangement Right complex. */
    private readonly arrangement $key;

    /** @var ligand[] Ligands to choose from. */
    private readonly array $ligands;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see complex_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->key = complex_validator::make_key($data);
        $this->ligands = complex_validator::read_ligands($data['ligands']);
    }

    #[\Override]
    public static function validate(mixed $data): array {
        $error = complex_validator::validate($data);
        return $error === '' ? [] : [get_string('errorcomplex', 'qtype_unichem', $error)];
    }

    #[\Override]
    public function get_type(): string {
        return 'complex';
    }

    /**
     * Weights of what students are asked for.
     *
     * @return array<string, float> By key of {@see complex_part::ITEMS}.
     */
    private function get_weights(): array {
        return self::sort_weights($this->data['ask'] ?? ['structure' => 1], self::ITEMS);
    }

    /**
     * Whether students choose the geometry.
     *
     * @return bool
     */
    private function is_geometry_open(): bool {
        return isset($this->get_weights()['structure']) && ($this->data['choose_geometry'] ?? false);
    }

    /**
     * Fields for the positions.
     *
     * @return string[]
     */
    private function get_site_fields(): array {
        $count = $this->is_geometry_open() ? self::MAX_SITES : count($this->key->tokens);
        return array_map(static fn(int $number): string => 'cx_' . $number, range(1, $count));
    }

    /**
     * Everything that can be put at a position, sorted by text. Authors often write the ligands that do not belong to the
     * complex last. Answers contain the text, not the place in the list.
     *
     * @return string[]
     */
    private function get_tokens(): array {
        $tokens = complex_validator::list_tokens($this->ligands, count($this->get_site_fields()));
        sort($tokens, SORT_STRING | SORT_FLAG_CASE);
        return $tokens;
    }

    /**
     * Choices of a question.
     *
     * @param string $item Key of {@see complex_part::FIELDS}.
     * @return array<string, string>|null Texts by value, or null if a number is asked for.
     */
    private static function get_options(string $item): ?array {
        $name = static fn(string $value): string => get_string($value, 'qtype_unichem');
        return match ($item) {
            'isomer' => array_combine(['cis', 'trans', 'fac', 'mer'], ['cis', 'trans', 'fac', 'mer']),
            'chirality' => ['chiral' => $name('chiral'), 'achiral' => $name('achiral')],
            'point_group' => array_combine(symmetry::GROUPS, array_map([symmetry::class, 'get_label'], symmetry::GROUPS)),
            default => null,
        };
    }

    /**
     * Right answer to a question about a complex.
     *
     * @param string $item Key of {@see complex_part::FIELDS}.
     * @param arrangement $complex Complex.
     * @return string|null Null if there is none.
     */
    private function solve(string $item, arrangement $complex): ?string {
        return match ($item) {
            'isomer' => $complex->get_isomer(),
            'isomers' => (string)$complex->count_isomers($this->ligands),
            'chirality' => $complex->is_chiral() ? 'chiral' : 'achiral',
            'point_group' => $complex->get_point_group(),
        };
    }

    #[\Override]
    public function get_correct_response(): array {
        $response = [];
        foreach (array_keys($this->get_weights()) as $item) {
            if ($item !== 'structure') {
                $response[self::FIELDS[$item]] = $this->solve($item, $this->key);
                continue;
            }
            if ($this->is_geometry_open()) {
                $response[self::GEOMETRY] = $this->key->geometry->value;
            }
            foreach ($this->get_site_fields() as $index => $field) {
                $response[$field] = $this->key->tokens[$index] ?? '';
            }
        }
        return $response;
    }

    /**
     * Geometry in an answer.
     *
     * @param array $response Answer.
     * @return geometry|null Null if none was chosen.
     */
    private function read_geometry(array $response): ?geometry {
        return $this->is_geometry_open() ? geometry::tryFrom(self::read($response, self::GEOMETRY)) : $this->key->geometry;
    }

    /**
     * What an answer has at each position.
     *
     * @param array $response Answer.
     * @param geometry|null $geometry Geometry, null if none was chosen.
     * @return string[] Empty texts for positions without an answer.
     */
    private function read_tokens(array $response, ?geometry $geometry): array {
        $fields = array_slice($this->get_site_fields(), 0, $geometry ? count($geometry->get_sites()) : null);
        $tokens = $this->get_tokens();
        return array_map(static fn(string $field): string => self::read_choice($response, $field, $tokens), $fields);
    }

    /**
     * Check the complex.
     *
     * @param array $response Answer.
     * @return verdict
     */
    private function judge_structure(array $response): verdict {
        $geometry = $this->read_geometry($response);
        $tokens = $this->read_tokens($response, $geometry);
        if (!array_filter($tokens) && ($geometry === null || !$this->is_geometry_open())) {
            return verdict::BLANK;
        }
        if ($geometry !== $this->key->geometry) {
            return verdict::GEOMETRY;
        }
        $complex = new arrangement($geometry, $tokens);
        return match (true) {
            in_array('', $tokens, true) => verdict::VACANT,
            !$complex->has_possible_chelates($this->ligands) => verdict::CHELATE,
            array_map('count', $complex->get_donors()) !== array_map('count', $this->key->get_donors()) => verdict::LIGANDS,
            $this->key->equals($complex) => verdict::CORRECT,
            $this->key->mirrors($complex) => $this->settings->enforcestereo ? verdict::ENANTIOMER : verdict::CORRECT,
            default => verdict::STEREO,
        };
    }

    /**
     * Check the answer to a question about the complex.
     *
     * @param array $response Answer.
     * @param string $item Key of {@see complex_part::FIELDS}.
     * @param verdict|null $structure Verdict on the complex of the student, null if the complex is given.
     * @return verdict
     */
    private function judge_question(array $response, string $item, ?verdict $structure): verdict {
        $options = self::get_options($item);
        $answer = $options === null
            ? self::read($response, self::FIELDS[$item]) : self::read_choice($response, self::FIELDS[$item], array_keys($options));
        if ($answer === '') {
            return verdict::BLANK;
        }
        if ($options === null && !preg_match(lewis_numbers::TOTAL, $answer)) {
            return verdict::UNREADABLE;
        }
        $isright = static fn(?string $right): bool => $options === null ? (int)$answer === (int)$right : $answer === $right;
        if ($isright($this->solve($item, $this->key))) {
            return verdict::CORRECT;
        }
        // Only a complex with the right ligands counts, so that a simpler one does not make the question easier.
        if ($this->settings->cascadegrading && $structure === verdict::STEREO) {
            $own = new arrangement($this->key->geometry, $this->read_tokens($response, $this->key->geometry));
            return $isright($this->solve($item, $own)) ? verdict::FOLLOWS : verdict::INCORRECT;
        }
        return verdict::INCORRECT;
    }

    #[\Override]
    public function grade(array $response): array {
        $items = [];
        $structure = null;
        foreach ($this->get_weights() as $item => $weight) {
            if ($item === 'structure') {
                $verdict = $structure = $this->judge_structure($response);
            } else {
                $verdict = $this->judge_question($response, $item, $structure);
            }
            $isanswered = $verdict !== verdict::BLANK;
            $id = self::ITEMS[$item];
            $items[$id] = new item_result(
                $id,
                get_string('complex_' . $item, 'qtype_unichem'),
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
        $items = $this->get_weights();
        $isfilled = true;
        if (isset($items['structure'])) {
            $geometry = $this->read_geometry($response);
            $isfilled = $geometry !== null && !in_array('', $this->read_tokens($response, $geometry), true);
        }
        $count = isset($items['isomers']) ? self::read($response, self::FIELDS['isomers']) : '';
        if ($count !== '' && !preg_match(lewis_numbers::TOTAL, $count)) {
            return get_string('pleasecorrect', 'qtype_unichem', get_string('complex_isomers', 'qtype_unichem'));
        }
        $isfilled = $isfilled && self::is_filled($response, array_values(array_intersect_key(self::FIELDS, $items)));
        return $isfilled ? '' : get_string('pleasefillall', 'qtype_unichem');
    }

    /**
     * An answer in one line.
     *
     * @param array $response Answer.
     * @param string $item Key of {@see complex_part::ITEMS}.
     * @return string
     */
    private function write(array $response, string $item): string {
        if ($item !== 'structure') {
            $answer = self::read($response, self::FIELDS[$item]);
            return self::get_options($item)[$answer] ?? $answer;
        }
        $geometry = $this->read_geometry($response);
        $sites = $geometry?->get_site_names() ?? [];
        $texts = [];
        foreach ($this->read_tokens($response, $geometry) as $index => $token) {
            $label = isset($sites[$index]) ? geometry::get_site_label($sites[$index]) : $index + 1;
            $texts[] = $label . ': ' . ($token === '' ? "\u{2013}" : ligand::describe($token));
        }
        $text = implode(', ', $texts);
        return $this->is_geometry_open() ? ($geometry?->get_name() ?? "\u{2013}") . '; ' . $text : $text;
    }

    #[\Override]
    public function export_task(): array {
        $asksstructure = isset($this->get_weights()['structure']);
        $questions = [];
        foreach (array_keys(array_intersect_key(self::FIELDS, $this->get_weights())) as $item) {
            $questions[] = [
                'id' => self::ITEMS[$item], 'label' => get_string('complex_' . $item, 'qtype_unichem'),
                'field' => self::FIELDS[$item], 'options' => self::get_options($item), 'unit' => '',
            ];
        }
        return [
            'name' => trim($this->data['name'] ?? ''),
            'metal' => $this->data['metal'],
            'id' => self::ITEMS['structure'],
            'geometry' => $this->is_geometry_open() ? null : $this->key->geometry->value,
            'geometryfield' => $this->is_geometry_open() ? self::GEOMETRY : null,
            'fields' => $asksstructure ? $this->get_site_fields() : [],
            'tokens' => $asksstructure ? $this->get_tokens() : [],
            'given' => $asksstructure ? [] : $this->key->tokens,
            'questions' => $questions,
        ];
    }

    #[\Override]
    public function get_feedback(): array {
        // One text for the whole part, shown once.
        return [self::ITEMS[array_key_first($this->get_weights())] => $this->data['feedback'] ?? ''];
    }

    #[\Override]
    public function export_comparison(array $response): array {
        $geometry = $this->read_geometry($response);
        $tokens = $this->read_tokens($response, $geometry);
        if (!isset($this->get_weights()['structure']) || $geometry !== $this->key->geometry || !array_filter($tokens)) {
            return [];
        }
        $right = $this->key->turn_towards(new arrangement($geometry, $tokens));
        return [self::ITEMS['structure'] => ['complex' => [
            'metal' => $this->data['metal'], 'geometry' => $geometry->value, 'tokens' => $tokens,
            'right' => $right->tokens, 'marks' => $right->find_differences($tokens),
        ]]];
    }

    #[\Override]
    public function export_key(): array {
        $response = $this->get_correct_response();
        $key = [];
        foreach (array_keys($this->get_weights()) as $item) {
            $key[] = [
                'id' => self::ITEMS[$item],
                'label' => get_string('complex_' . $item, 'qtype_unichem'),
                'answer' => $this->write($response, $item),
                'isformula' => $item === 'structure',
            ] + ($item === 'structure' ? ['complex' => [
                'metal' => $this->data['metal'], 'geometry' => $this->key->geometry->value, 'tokens' => $this->key->tokens,
            ]] : []);
        }
        return $key;
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach (array_keys($this->get_weights()) as $item) {
            $verdicts = match ($item) {
                'structure' => [
                    verdict::CORRECT, verdict::ENANTIOMER, verdict::STEREO, verdict::LIGANDS, verdict::CHELATE, verdict::VACANT,
                    verdict::GEOMETRY,
                ],
                'isomers' => [verdict::CORRECT, verdict::INCORRECT, verdict::UNREADABLE],
                default => [verdict::CORRECT, verdict::FOLLOWS, verdict::INCORRECT],
            };
            foreach ($verdicts as $verdict) {
                $outcomes[self::ITEMS[$item]][$verdict->value] = $verdict;
            }
        }
        return $outcomes;
    }
}
