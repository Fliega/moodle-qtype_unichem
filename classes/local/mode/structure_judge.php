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
use qtype_unichem\local\molecule\resonance;
use qtype_unichem\local\molecule\similarity;
use qtype_unichem\local\molecule\smiles_parser;
use qtype_unichem\local\molecule\valence;
use qtype_unichem\local\molecule\work_budget;

/**
 * Compares drawn structures with the right ones.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure_judge {
    /** @var int Largest number of accepted structures. */
    public const MAX_STRUCTURES = 10;

    /** @var verdict[] Results from the best to the worst. */
    public const RANKS = [
        verdict::CORRECT, verdict::ENANTIOMER, verdict::STEREOMISSING, verdict::STEREO, verdict::ISOMER, verdict::DIFFERENT,
        verdict::UNUSABLE,
    ];

    /**
     * Constructor.
     *
     * @param array $structures Right structures as SMILES or drawings.
     * @param settings $settings Grading settings.
     * @param bool $resonance Whether all resonance structures of the right ones count.
     * @param work_budget $budget Limit for the work on the answer.
     */
    public function __construct(
        /** @var array Right structures as SMILES or drawings. */
        private readonly array $structures,
        /** @var settings Grading settings. */
        private readonly settings $settings,
        /** @var bool Whether all resonance structures of the right ones count. */
        private readonly bool $resonance = false,
        /** @var work_budget Limit for the work on the answer. */
        private readonly work_budget $budget = new work_budget(),
    ) {
    }

    /**
     * Check a list of right structures.
     *
     * @param mixed $structures List of SMILES and drawings.
     * @return string Problem; empty if there is none.
     */
    public static function validate_list(mixed $structures): string {
        $islist = is_array($structures) && $structures && array_is_list($structures);
        if (!$islist || count($structures) > self::MAX_STRUCTURES) {
            return get_string('errordrawingstructures', 'qtype_unichem', self::MAX_STRUCTURES);
        }
        foreach ($structures as $index => $structure) {
            $error = self::validate_structure($structure);
            if ($error !== '') {
                return get_string('errordrawingstructure', 'qtype_unichem', ['number' => $index + 1, 'error' => $error]);
            }
        }
        return '';
    }

    /**
     * Check typical mistakes with their structures. These may have too many bonds.
     *
     * @param mixed $list Entry in the definition.
     * @return string Problem; empty if there is none.
     */
    public static function validate_misconceptions(mixed $list): string {
        if (!misconception::validate($list)) {
            return get_string('errormisconceptions', 'qtype_unichem', misconception::MAX);
        }
        foreach ($list as $data) {
            $error = self::validate_structure($data['structure'], false);
            if ($error !== '') {
                return get_string('errormisconception', 'qtype_unichem', ['code' => $data['code'], 'error' => $error]);
            }
        }
        return '';
    }

    /**
     * Check a structure.
     *
     * @param mixed $structure SMILES or a drawing.
     * @param bool $valences Whether atoms with too many bonds are a problem.
     * @return string Problem; empty if there is none.
     */
    private static function validate_structure(mixed $structure, bool $valences = true): string {
        try {
            $molecule = self::read_molecule($structure);
            if (!$molecule->atoms) {
                return get_string('errormoleculeempty', 'qtype_unichem');
            }
            $exceeded = array_search(valence::EXCEEDED, valence::check($molecule), true);
            if ($valences && $exceeded !== false) {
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
     * The molecule of a structure in the definition.
     *
     * @param mixed $structure SMILES or a drawing.
     * @return molecule
     * @throws molecule_exception If it cannot be read.
     */
    public static function read_molecule(mixed $structure): molecule {
        return is_string($structure) ? smiles_parser::parse($structure) : drawing::from_data($structure)->to_molecule();
    }

    /**
     * The drawing of a structure in the definition.
     *
     * @param string|array $structure SMILES or a drawing.
     * @return drawing
     * @throws molecule_exception If it cannot be read.
     */
    public static function read_drawing(string|array $structure): drawing {
        return is_string($structure) ? drawing_maker::make(smiles_parser::parse($structure)) : drawing::from_data($structure);
    }

    /**
     * Drawings of the right structures, to find the one that is closest to an answer.
     *
     * @param array $structures Structures from the definition.
     * @param bool $resonance Whether resonance structures are right too.
     * @return drawing[] At least one.
     */
    public static function get_right_drawings(array $structures, bool $resonance): array {
        $drawings = array_map([self::class, 'read_drawing'], $structures);
        if ($resonance) {
            $forms = resonance::get_forms(self::read_molecule($structures[0]));
            array_push($drawings, ...array_map([drawing_maker::class, 'make'], array_slice($forms, 0, self::MAX_STRUCTURES)));
        }
        return $drawings;
    }

    /**
     * Check a molecule.
     *
     * @param molecule $molecule Structure of the student.
     * @return verdict
     * @throws molecule_exception If it is too complex.
     */
    public function judge(molecule $molecule): verdict {
        $verdict = $this->find_best(array_map([self::class, 'read_molecule'], $this->structures), $molecule);
        if ($this->resonance && $verdict !== verdict::CORRECT) {
            $verdict = self::RANKS[min($this->rank($verdict), $this->rank($this->judge_resonance($molecule)))];
        }
        $points = $this->settings->valencelinter !== settings::VALENCE_IGNORE && !$verdict->fraction()
            && in_array(valence::EXCEEDED, valence::check($molecule), true);
        return $points ? verdict::VALENCE : $verdict;
    }

    /**
     * Compare a molecule with the resonance structures of the right ones.
     *
     * @param molecule $molecule Structure of the student.
     * @return verdict
     */
    private function judge_resonance(molecule $molecule): verdict {
        $wanted = canonicalizer::canonicalise($molecule, false, $this->budget)->key;
        $same = fn(molecule $form): bool => canonicalizer::canonicalise($form, false, $this->budget)->key === $wanted;
        $forms = [];
        foreach ($this->structures as $structure) {
            $right = self::read_molecule($structure);
            if ($right->get_formula() === $molecule->get_formula()) {
                array_push($forms, ...array_filter(resonance::get_forms($right), $same));
            }
        }
        return $forms ? $this->find_best($forms, $molecule) : verdict::DIFFERENT;
    }

    /**
     * Place of a verdict in the order from the best to the worst.
     *
     * @param verdict $verdict Verdict.
     * @return int
     */
    private function rank(verdict $verdict): int {
        return array_search($verdict, self::RANKS, true);
    }

    /**
     * Best result of comparing a molecule with several others.
     *
     * @param molecule[] $rights Right structures.
     * @param molecule $molecule Structure of the student.
     * @return verdict
     */
    public function find_best(array $rights, molecule $molecule): verdict {
        $ranks = array_map(fn(molecule $right): int => $this->rank($this->compare($right, $molecule)), $rights);
        return self::RANKS[min($ranks)];
    }

    /**
     * Find the typical mistake in a structure.
     *
     * @param array[] $misconceptions Typical mistakes in the definition.
     * @param molecule $molecule Structure of the student.
     * @param work_budget $budget Limit for the work on the answer.
     * @return misconception|null
     */
    public static function find_misconception(
        array $misconceptions,
        molecule $molecule,
        work_budget $budget = new work_budget(),
    ): ?misconception {
        foreach ($misconceptions as $data) {
            if (similarity::compare(self::read_molecule($data['structure']), $molecule, true, $budget) === similarity::SAME) {
                return new misconception($data);
            }
        }
        return null;
    }

    /**
     * Compare a structure with a right one.
     *
     * @param molecule $right Right structure.
     * @param molecule $molecule Structure of the student.
     * @return verdict
     */
    private function compare(molecule $right, molecule $molecule): verdict {
        return match (similarity::compare($right, $molecule, $this->settings->enforcestereo, $this->budget)) {
            similarity::SAME => verdict::CORRECT,
            similarity::ENANTIOMER => verdict::ENANTIOMER,
            similarity::STEREO_MISSING => verdict::STEREOMISSING,
            similarity::STEREO_DIFFERENT => verdict::STEREO,
            similarity::ISOMER => verdict::ISOMER,
            similarity::DIFFERENT => verdict::DIFFERENT,
        };
    }
}
