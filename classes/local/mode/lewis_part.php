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

use qtype_unichem\local\molecule\element;
use qtype_unichem\local\molecule\lewis_structure;
use qtype_unichem\local\molecule\molecule;
use qtype_unichem\local\molecule\smiles_parser;

/**
 * A Lewis structure in numbers: valence electrons, bond orders, nonbonding electrons and formal charges.
 *
 * Students see which atoms are bound to each other. The first structure of the author is the key; the others, such as
 * further resonance structures, get full marks as well.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lewis_part extends part_base {
    /** @var string[] What students can be asked for, with the ids of the items. Ids of cells start with a letter. */
    public const ITEMS = ['electrons' => '_electrons', 'structure' => '_structure', 'charges' => '_charges'];

    /** @var molecule|null Atoms and connections, once they were read. */
    private ?molecule $molecule = null;

    #[\Override]
    public static function validate(mixed $data): array {
        return lewis_validator::validate($data);
    }

    #[\Override]
    public function get_type(): string {
        return 'lewis';
    }

    /**
     * Weights of what students are asked for.
     *
     * @return array<string, float> By key of {@see lewis_part::ITEMS}.
     */
    private function get_weights(): array {
        $ask = $this->data['ask'] ?? ['structure' => 1];
        return array_map('floatval', array_merge(array_intersect_key(self::ITEMS, $ask), $ask));
    }

    /**
     * Whether students are asked for something.
     *
     * @param string $item Key of {@see lewis_part::ITEMS}.
     * @return bool
     */
    private function asks_for(string $item): bool {
        return isset($this->get_weights()[$item]);
    }

    /**
     * The molecule of the key.
     *
     * @return molecule
     */
    private function get_molecule(): molecule {
        return $this->molecule ??= smiles_parser::parse($this->data['structures'][0]);
    }

    /**
     * The key.
     *
     * @return lewis_structure
     */
    private function get_key(): lewis_structure {
        return lewis_structure::from_molecule($this->get_molecule());
    }

    /**
     * Fields of bonds or atoms.
     *
     * @param string $letter b for bond orders, n for nonbonding electrons, f for formal charges.
     * @return array<int, string> Names of the fields by the index of the bond or atom.
     */
    private function get_fields(string $letter): array {
        $molecule = $this->get_molecule();
        return array_map(
            static fn(int $index): string => 'lw_' . $letter . ($index + 1),
            array_keys($letter === 'b' ? $molecule->bonds : $molecule->atoms)
        );
    }

    /**
     * Fields by item.
     *
     * @return array<string, string[]> By key of {@see lewis_part::ITEMS}.
     */
    private function get_item_fields(): array {
        return array_intersect_key([
            'electrons' => ['lw_e'],
            'structure' => [...$this->get_fields('b'), ...$this->get_fields('n')],
            'charges' => $this->get_fields('f'),
        ], $this->get_weights());
    }

    #[\Override]
    public function get_correct_response(): array {
        $key = $this->get_key();
        $values = [
            'electrons' => [$key->count_electrons()],
            'structure' => [...$key->orders, ...$key->electrons],
            'charges' => array_map([lewis_numbers::class, 'write_charge'], $key->get_charges()),
        ];
        $response = [];
        foreach ($this->get_item_fields() as $item => $fields) {
            $response += array_combine($fields, array_map('strval', $values[$item]));
        }
        return $response;
    }

    /**
     * Answers to several fields.
     *
     * @param array $response Answer.
     * @param string[] $fields Names of the fields.
     * @return string[]
     */
    private static function read_fields(array $response, array $fields): array {
        return array_map(static fn(string $field): string => self::read($response, $field), $fields);
    }

    /**
     * The structure of a student. Atoms in the list are bound, so an empty bond order counts as 1.
     *
     * @param array $response Answer.
     * @return lewis_structure|null Null if there is none or it cannot be read.
     */
    private function read_structure(array $response): ?lewis_structure {
        [$bonds, $atoms] = [$this->get_fields('b'), $this->get_fields('n')];
        $orders = lewis_numbers::read_all(self::read_fields($response, $bonds), lewis_numbers::ORDER, 1);
        $electrons = lewis_numbers::read_all(self::read_fields($response, $atoms), lewis_numbers::COUNT, 0);
        if ($orders === null || $electrons === null || !self::has_answer($response, [...$bonds, ...$atoms])) {
            return null;
        }
        return new lewis_structure($this->get_molecule(), $orders, $electrons);
    }

    #[\Override]
    public function grade(array $response): array {
        $items = [];
        $structure = null;
        foreach ($this->get_item_fields() as $item => $fields) {
            $answered = self::has_answer($response, $fields);
            [$verdict, $fraction] = $answered ? match ($item) {
                'electrons' => $this->judge_electrons(self::read($response, $fields[0])),
                'structure' => $this->judge_structure($this->read_structure($response)),
                'charges' => $this->judge_charges($response, $structure),
            } : [verdict::BLANK, 0.0];
            if ($item === 'structure') {
                $structure = $verdict;
            }
            $id = self::ITEMS[$item];
            $items[$id] = new item_result(
                $id,
                get_string('lewis' . $item, 'qtype_unichem'),
                $this->get_weights()[$item],
                $fraction,
                $answered,
                $verdict->value,
                $verdict->description(),
                $this->write($response, $item)
            );
        }
        return $items;
    }

    /**
     * Check the number of valence electrons.
     *
     * @param string $answer Answer.
     * @return array Verdict and fraction.
     */
    private function judge_electrons(string $answer): array {
        $verdict = match (true) {
            !preg_match(lewis_numbers::TOTAL, $answer) => verdict::UNREADABLE,
            (int)$answer === $this->get_key()->count_electrons() => verdict::CORRECT,
            default => verdict::INCORRECT,
        };
        return [$verdict, $verdict->fraction()];
    }

    /**
     * Check bond orders and nonbonding electrons.
     *
     * @param lewis_structure|null $structure Structure of the student, null if it cannot be read.
     * @return array Verdict and fraction.
     */
    private function judge_structure(?lewis_structure $structure): array {
        if ($structure === null) {
            return [verdict::UNREADABLE, 0.0];
        }
        $accepted = array_map(
            static fn(string $smiles): lewis_structure => lewis_structure::from_molecule(smiles_parser::parse($smiles)),
            $this->data['structures']
        );
        $keys = array_map(static fn(lewis_structure $one): string => $one->get_key(), $accepted);
        $problems = array_map(static fn(lewis_structure $one): int => $one->count_shell_problems(), $accepted);
        $verdict = match (true) {
            $structure->count_electrons() !== $accepted[0]->count_electrons() => verdict::ELECTRONS,
            in_array($structure->get_key(), $keys, true) => verdict::CORRECT,
            $structure->count_shell_problems() > max($problems) => verdict::SHELLS,
            default => verdict::POSSIBLE,
        };
        return [$verdict, $verdict->fraction()];
    }

    /**
     * Check the formal charges, against the structure of the student if there is one.
     *
     * @param array $response Answer.
     * @param verdict|null $verdict Verdict on the structure of the student, null if the structure is given.
     * @return array Verdict and fraction.
     */
    private function judge_charges(array $response, ?verdict $verdict): array {
        $structure = $verdict === null ? $this->get_key() : $this->read_structure($response);
        $usable = $this->settings->cascadegrading || $verdict === null || $verdict === verdict::CORRECT;
        if ($structure === null || !$usable) {
            return [verdict::NOSTRUCTURE, 0.0];
        }
        $right = 0;
        $charges = $structure->get_charges();
        foreach ($this->get_fields('f') as $atom => $field) {
            $answer = self::read($response, $field);
            $charge = $answer === '' ? 0 : lewis_numbers::read_charge($answer);
            if ($charge === null) {
                return [verdict::UNREADABLE, 0.0];
            }
            $right += $charge === $charges[$atom] ? 1 : 0;
        }
        $fraction = $right / count($charges);
        return [$right === 0 ? verdict::INCORRECT : ($fraction < 1 ? verdict::PARTIAL : verdict::CORRECT), $fraction];
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $fields = $this->get_item_fields();
        $readable = !isset($fields['electrons'])
            || lewis_numbers::read_all(self::read_fields($response, $fields['electrons']), lewis_numbers::TOTAL, 0) !== null;
        if (isset($fields['structure'])) {
            $readable = $readable
                && lewis_numbers::read_all(self::read_fields($response, $this->get_fields('b')), lewis_numbers::ORDER, 1) !== null
                && lewis_numbers::read_all(self::read_fields($response, $this->get_fields('n')), lewis_numbers::COUNT, 0) !== null;
        }
        foreach ($fields['charges'] ?? [] as $field) {
            $answer = self::read($response, $field);
            $readable = $readable && ($answer === '' || lewis_numbers::read_charge($answer) !== null);
        }
        if (!$readable) {
            return get_string('pleasecorrectlewis', 'qtype_unichem');
        }
        $filled = self::is_filled($response, array_merge(...array_values($fields)));
        return $filled ? '' : get_string('pleasefillall', 'qtype_unichem');
    }

    /**
     * Name of an atom for students.
     *
     * @param int $index Atom.
     * @return string Symbol and number, such as O2.
     */
    private function get_atom_name(int $index): string {
        return element::get_symbol($this->get_molecule()->atoms[$index]->number) . ($index + 1);
    }

    /**
     * Name of a bond for students.
     *
     * @param int $index Bond.
     * @return string Such as N1–O2.
     */
    private function get_bond_name(int $index): string {
        $bond = $this->get_molecule()->bonds[$index];
        return $this->get_atom_name($bond->from) . "\u{2013}" . $this->get_atom_name($bond->to);
    }

    /**
     * An answer in one line.
     *
     * @param array $response Answer.
     * @param string $item Key of {@see lewis_part::ITEMS}.
     * @return string
     */
    private function write(array $response, string $item): string {
        if ($item === 'electrons') {
            return self::read($response, 'lw_e');
        }
        $lists = [];
        foreach ($item === 'charges' ? ['f'] : ['b', 'n'] as $letter) {
            $parts = [];
            foreach ($this->get_fields($letter) as $index => $field) {
                $answer = self::read($response, $field);
                if ($answer !== '') {
                    $name = $letter === 'b' ? $this->get_bond_name($index) : $this->get_atom_name($index);
                    $parts[] = $name . ': ' . $answer;
                }
            }
            if ($parts) {
                $name = ['b' => 'bondorder', 'n' => 'nonbonding', 'f' => 'formalcharge'][$letter];
                $lists[] = ($letter === 'f' ? '' : get_string($name, 'qtype_unichem') . ' ') . implode(', ', $parts);
            }
        }
        return implode('; ', $lists);
    }

    #[\Override]
    public function export_task(): array {
        $molecule = $this->get_molecule();
        $task = ['name' => trim($this->data['name'] ?? '') ?: $molecule->get_formula(), 'bonds' => [], 'atoms' => []];
        $task['electrons'] = $this->asks_for('electrons') ? ['field' => 'lw_e', 'id' => self::ITEMS['electrons']] : null;
        if (!$this->asks_for('structure') && !$this->asks_for('charges')) {
            return $task;
        }
        // Without a question about the structure, it is shown and only the charges are left to find.
        $key = $this->asks_for('structure') ? null : $this->get_key();
        $orders = $this->get_fields('b');
        $electrons = $this->get_fields('n');
        $make = static fn(string $field, ?int $given): array =>
            $given === null ? ['field' => $field, 'id' => self::ITEMS['structure']] : ['given' => (string)$given];
        foreach (array_keys($molecule->bonds) as $index) {
            $task['bonds'][] = [
                'name' => $this->get_bond_name($index),
                'order' => $make($orders[$index], $key?->orders[$index]),
            ];
        }
        foreach ($molecule->atoms as $index => $atom) {
            $task['atoms'][] = [
                'name' => $this->get_atom_name($index),
                'hydrogens' => $atom->hydrogens,
                'electrons' => $make($electrons[$index], $key?->electrons[$index]),
                'charge' => $this->asks_for('charges')
                    ? ['field' => $this->get_fields('f')[$index], 'id' => self::ITEMS['charges']] : null,
            ];
        }
        return $task;
    }

    #[\Override]
    public function get_feedback(): array {
        // One text for the whole structure, shown once.
        foreach (['structure', 'charges', 'electrons'] as $item) {
            if ($this->asks_for($item)) {
                return [self::ITEMS[$item] => $this->data['feedback'] ?? ''];
            }
        }
        return [];
    }

    #[\Override]
    public function export_key(): array {
        $response = $this->get_correct_response();
        $key = [];
        foreach (array_keys($this->get_item_fields()) as $item) {
            $key[] = [
                'label' => get_string('lewis' . $item, 'qtype_unichem'),
                'answer' => $this->write($response, $item),
                'isformula' => false,
            ];
        }
        return $key;
    }

    #[\Override]
    public function get_outcomes(): array {
        $verdicts = [
            'electrons' => [verdict::CORRECT, verdict::INCORRECT, verdict::UNREADABLE],
            'structure' => [
                verdict::CORRECT, verdict::POSSIBLE, verdict::SHELLS, verdict::ELECTRONS, verdict::UNREADABLE,
            ],
            'charges' => [
                verdict::CORRECT, verdict::PARTIAL, verdict::INCORRECT, verdict::NOSTRUCTURE, verdict::UNREADABLE,
            ],
        ];
        $outcomes = [];
        foreach (array_keys($this->get_item_fields()) as $item) {
            foreach ($verdicts[$item] as $verdict) {
                $outcomes[self::ITEMS[$item]][$verdict->value] = $verdict;
            }
        }
        return $outcomes;
    }
}
