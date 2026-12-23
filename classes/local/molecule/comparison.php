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

namespace qtype_unichem\local\molecule;

/**
 * Differences between a drawing and the closest right one, for showing them to students.
 *
 * Atoms, bonds and arrows are given by their index in the drawings.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class comparison {
    /**
     * Constructor.
     *
     * @param drawing $right The closest right drawing.
     * @param int[][] $wrong What is too much or different in the answer: lists atoms, bonds and arrows.
     * @param int[][] $missing What the answer lacks: lists atoms, bonds and arrows of the right drawing.
     * @param int[] $turned Atoms of the answer with another configuration.
     * @param int $common Number of atoms and bonds that are the same.
     */
    private function __construct(
        /** @var drawing The closest right drawing. */
        public readonly drawing $right,
        /** @var int[][] What is too much or different in the answer: lists atoms, bonds and arrows. */
        public readonly array $wrong,
        /** @var int[][] What the answer lacks: lists atoms, bonds and arrows of the right drawing. */
        public readonly array $missing,
        /** @var int[] Atoms of the answer with another configuration. */
        public readonly array $turned,
        /** @var int Number of atoms and bonds that are the same. */
        private readonly int $common,
    ) {
    }

    /**
     * Compare a drawing with several right ones.
     *
     * @param drawing[] $rights Right drawings, at least one.
     * @param drawing $answer Drawing of the student.
     * @param bool $stereo Whether stereochemistry counts.
     * @param bool $arrows Whether arrows count.
     * @param work_budget $budget Limit for the work on all pictures of an answer.
     * @return self Differences to the closest one.
     * @throws molecule_exception If a drawing is too complex.
     */
    public static function find(
        array $rights,
        drawing $answer,
        bool $stereo,
        bool $arrows,
        work_budget $budget = new work_budget(),
    ): self {
        $best = null;
        foreach ($rights as $right) {
            $one = self::compare($right, $answer, $stereo, $arrows, $budget);
            if ($best === null || $one->count_differences() < $best->count_differences()) {
                $best = $one;
            }
        }
        return $best;
    }

    /**
     * Number of differences.
     *
     * @return int
     */
    public function count_differences(): int {
        return array_sum(array_map('count', [...array_values($this->wrong), ...array_values($this->missing), $this->turned]));
    }

    /**
     * Whether so little is the same that marks would not help.
     *
     * @return bool
     */
    public function is_unrelated(): bool {
        return $this->common < 3 && $this->count_differences() > $this->common;
    }

    /**
     * Compare a drawing with a right one.
     *
     * @param drawing $right Right drawing.
     * @param drawing $answer Drawing of the student.
     * @param bool $stereo Whether stereochemistry counts.
     * @param bool $arrows Whether arrows count.
     * @param work_budget $budget Limit for the work.
     * @return self
     */
    private static function compare(
        drawing $right,
        drawing $answer,
        bool $stereo,
        bool $arrows,
        work_budget $budget,
    ): self {
        $alignment = new alignment($right->to_molecule(false), $answer->to_molecule(false));
        [$rightmolecule, $molecule] = [$alignment->right, $alignment->answer];
        $pairs = $alignment->find_pairs();
        $wrongatoms = array_diff(array_keys($molecule->atoms), array_keys($pairs));
        $missingatoms = array_diff(array_keys($rightmolecule->atoms), $pairs);
        foreach ($pairs as $atom => $partner) {
            [$one, $other] = [$molecule->atoms[$atom], $rightmolecule->atoms[$partner]];
            if ([$one->number, $one->charge, $one->isotope] !== [$other->number, $other->charge, $other->isotope]) {
                $wrongatoms[] = $atom;
                $missingatoms[] = $partner;
            }
        }
        $wrongbonds = $found = [];
        foreach ($molecule->bonds as $index => $bond) {
            $partner = $alignment->find_bond($bond, $pairs);
            if ($partner === null || !$alignment->is_same_bond($index, $partner)) {
                $wrongbonds[] = $index;
            } else {
                $found[] = $partner;
            }
        }
        $missingbonds = array_diff(array_keys($rightmolecule->bonds), $found);
        [$wrongarrows, $missingarrows] = $arrows ? self::compare_arrows($right, $answer, $budget) : [[], []];
        return new self(
            $right,
            self::locate($molecule, $answer, $wrongatoms, $wrongbonds) + ['arrows' => $wrongarrows],
            self::locate($rightmolecule, $right, $missingatoms, $missingbonds) + ['arrows' => $missingarrows],
            $stereo ? self::locate($molecule, $answer, $alignment->find_turned($pairs), [])['atoms'] : [],
            count($molecule->atoms) - count($wrongatoms) + count($found)
        );
    }

    /**
     * Arrows that only one of two drawings has.
     *
     * @param drawing $right Right drawing.
     * @param drawing $answer Drawing of the student.
     * @param work_budget $budget Limit for the work.
     * @return int[][] Indexes in the answer and in the right drawing.
     */
    private static function compare_arrows(drawing $right, drawing $answer, work_budget $budget): array {
        [$mine, $others] = [new arrow_graph($answer, $budget), new arrow_graph($right, $budget)];
        return [$mine->find_unshared($others), $others->find_unshared($mine)];
    }

    /**
     * Find atoms and bonds of a molecule in its drawing, where hydrogen atoms may be drawn too.
     *
     * @param molecule $molecule Molecule.
     * @param drawing $drawing Its drawing.
     * @param int[] $atoms Atoms of the molecule.
     * @param int[] $bonds Bonds of the molecule.
     * @return int[][] Lists atoms and bonds of the drawing.
     */
    private static function locate(molecule $molecule, drawing $drawing, array $atoms, array $bonds): array {
        $places = array_map(static fn(atom $atom): int => $atom->source, $molecule->atoms);
        $found = [];
        foreach ($bonds as $index) {
            $wanted = [$places[$molecule->bonds[$index]->from], $places[$molecule->bonds[$index]->to]];
            foreach ($drawing->bonds as $number => ['from' => $from, 'to' => $to]) {
                if ([$from, $to] === $wanted || [$to, $from] === $wanted) {
                    $found[] = $number;
                }
            }
        }
        sort($found);
        $atoms = array_map(static fn(int $atom): int => $places[$atom], array_values($atoms));
        sort($atoms);
        return ['atoms' => $atoms, 'bonds' => $found];
    }
}
