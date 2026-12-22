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

namespace qtype_unichem\local\spectrum;

use qtype_unichem\local\molecule\atom;
use qtype_unichem\local\molecule\canonicalizer;
use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\molecule;

/**
 * Reads lists of atoms such as C3, C5 and compares them up to the symmetry of the structure.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class atom_picker {
    /** @var int Added to the isotope of an atom to mark it. Larger than any real one. */
    private const MARK = 1000;

    /** @var molecule Molecule of the drawing. */
    private readonly molecule $molecule;

    /** @var array<int, int> Atom of the molecule by the number in the drawing. */
    private readonly array $atoms;

    /** @var array<string, string> Descriptions of sets of atoms that were needed before. */
    private array $descriptions = [];

    /**
     * Constructor.
     *
     * @param drawing $drawing Structure whose atoms are meant.
     */
    public function __construct(
        /** @var drawing Structure whose atoms are meant. */
        private readonly drawing $drawing,
    ) {
        $this->molecule = $drawing->to_molecule(false);
        $sources = array_flip(array_map(static fn(atom $atom): int => $atom->source, $this->molecule->atoms));
        $atoms = [];
        foreach (array_keys($drawing->atoms) as $index) {
            $place = $sources[$index] ?? null;
            foreach ($place === null ? $drawing->bonds : [] as $bond) {
                // A drawn hydrogen atom stands for the atom it is bound to.
                if (in_array($index, [$bond['from'], $bond['to']], true)) {
                    $place = $sources[$bond['from'] + $bond['to'] - $index] ?? null;
                }
            }
            if ($place !== null) {
                $atoms[$index + 1] = $place;
            }
        }
        $this->atoms = $atoms;
    }

    /**
     * Read a list of atoms.
     *
     * @param string $text Text such as C3, C5 or 3 5 or C3–O4. Hydrogen atoms can be named after the atom they are bound to.
     * @return int[]|null Numbers in the drawing, rising. Null if there is no such atom or the text cannot be read.
     */
    public function parse(string $text): ?array {
        $parts = preg_split('~[\s,;+/=&\-\x{2013}\x{2212}\x{2261}]+~u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts || count($parts) > molecule::MAX_ATOMS) {
            return null;
        }
        $numbers = [];
        foreach ($parts as $part) {
            if (!preg_match('~^([A-Za-z]{0,2})(\d{1,3})$~D', $part, $matches)) {
                return null;
            }
            $number = (int)$matches[2];
            $element = strtolower($matches[1]);
            $wanted = strtolower($this->drawing->atoms[$number - 1]['element'] ?? '');
            if (!isset($this->atoms[$number]) || !in_array($element, ['', $wanted, 'h'], true)) {
                return null;
            }
            $numbers[$number] = $number;
        }
        sort($numbers);
        return $numbers;
    }

    /**
     * Write a list of atoms.
     *
     * @param int[] $numbers Numbers in the drawing.
     * @return string Text such as C3, C5.
     */
    public function write(array $numbers): string {
        $name = fn(int $number): string => $this->drawing->atoms[$number - 1]['element'] . $number;
        return implode(', ', array_map($name, $numbers));
    }

    /**
     * An atom of the molecule.
     *
     * @param int $number Number in the drawing.
     * @return atom|null Null if there is none.
     */
    public function get_atom(int $number): ?atom {
        return isset($this->atoms[$number]) ? $this->molecule->atoms[$this->atoms[$number]] : null;
    }

    /**
     * Describe atoms so that equivalent ones have the same description. Mirror images count as equivalent, as in a spectrum.
     *
     * @param int[] $numbers Numbers in the drawing.
     * @return string
     * @throws \qtype_unichem\local\molecule\molecule_exception If the structure is too complex.
     */
    public function describe(array $numbers): string {
        $marked = array_flip(array_map(fn(int $number): int => $this->atoms[$number], $numbers));
        ksort($marked);
        $id = implode(',', array_keys($marked));
        if (!isset($this->descriptions[$id])) {
            $atoms = [];
            foreach ($this->molecule->atoms as $index => $atom) {
                $isotope = $atom->isotope + (isset($marked[$index]) ? self::MARK : 0);
                $atoms[] = new atom($atom->number, $atom->charge, $atom->hydrogens, $isotope, $atom->source);
            }
            $molecule = new molecule($atoms, $this->molecule->bonds, $this->molecule->centres, $this->molecule->geometries);
            $this->descriptions[$id] = min(
                canonicalizer::canonicalise($molecule)->key,
                canonicalizer::canonicalise($molecule->mirror())->key
            );
        }
        return $this->descriptions[$id];
    }

    /**
     * Share of atoms that agree when each atom counts by itself, as the signals of an NMR spectrum do.
     *
     * @param int[] $wanted Right atoms.
     * @param int[] $chosen Atoms of the student.
     * @return float From 0 to 1. Leaving out equivalent atoms costs nothing.
     */
    public function compare_each(array $wanted, array $chosen): float {
        $describe = fn(int $number): string => $this->describe([$number]);
        $wanted = array_unique(array_map($describe, $wanted));
        $chosen = array_unique(array_map($describe, $chosen));
        return count(array_intersect($wanted, $chosen)) / max(count($wanted), count($chosen), 1);
    }
}
