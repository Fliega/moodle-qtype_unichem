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
 * Makes a drawing of a molecule, with wedges and double bonds that show its stereochemistry.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class drawing_maker {
    /** @var array[] Atoms of the drawing. */
    private array $atoms = [];

    /** @var array[] Bonds of the drawing. */
    private array $bonds = [];

    /**
     * Constructor.
     *
     * @param molecule $molecule Molecule.
     */
    private function __construct(
        /** @var molecule Molecule. */
        private readonly molecule $molecule,
    ) {
        foreach ($molecule->atoms as $atom) {
            $this->atoms[] = [
                'id' => 'a' . (count($this->atoms) + 1), 'element' => element::get_symbol($atom->number), 'x' => 0.0, 'y' => 0.0,
                'charge' => $atom->charge, 'isotope' => $atom->isotope, 'radical' => 0,
            ];
        }
        foreach ($molecule->bonds as $bond) {
            $this->bonds[] = ['from' => $bond->from, 'to' => $bond->to, 'order' => $bond->order, 'stereo' => ''];
        }
        foreach (array_keys($molecule->atoms) as $index) {
            $this->show_hydrogens($index);
        }
    }

    /**
     * Read SMILES or a MOL file and draw the structure.
     *
     * @param string $text SMILES or contents of a MOL file.
     * @return drawing
     * @throws molecule_exception If it cannot be read or drawn.
     */
    public static function read(string $text): drawing {
        if (!preg_match('~V[23]000|M  END~', $text)) {
            return self::make(smiles_parser::parse(trim($text)));
        }
        $molecule = mol_parser::parse($text, $positions);
        $places = self::scale($molecule, $positions);
        if ($places) {
            try {
                return self::make($molecule, $places);
            } catch (molecule_exception $e) {
                // The places in the file cannot show the structure, so new ones are found.
                $places = [];
            }
        }
        return self::make($molecule);
    }

    /**
     * Places from a file in the units of a drawing.
     *
     * @param molecule $molecule Molecule.
     * @param float[][] $positions Coordinates x, y and z by the position of the atom in the file.
     * @return array<int, float[]> Places x and y by atom; empty if the file has no usable places in the plane.
     */
    private static function scale(molecule $molecule, array $positions): array {
        if (array_filter(array_column($positions, 2)) || !$molecule->bonds) {
            return [];
        }
        $places = array_map(static fn(atom $atom): array => array_slice($positions[$atom->source], 0, 2), $molecule->atoms);
        $lengths = array_map(static fn(bond $bond): float => hypot(
            $places[$bond->from][0] - $places[$bond->to][0],
            $places[$bond->from][1] - $places[$bond->to][1]
        ), $molecule->bonds);
        if (min($lengths) < 0.01) {
            return [];
        }
        $factor = count($lengths) / array_sum($lengths);
        return array_map(static fn(array $place): array => [$place[0] * $factor, $place[1] * $factor], $places);
    }

    /**
     * Draw a molecule.
     *
     * @param molecule $molecule Molecule.
     * @param float[][]|null $places Places x and y by atom with the y axis up and bonds of length 1, null to find them.
     * @return drawing
     * @throws molecule_exception If its stereochemistry cannot be shown.
     */
    public static function make(molecule $molecule, ?array $places = null): drawing {
        $wanted = canonicalizer::canonicalise($molecule)->key;
        // Places in a regular pattern can overlap, but they show every configuration.
        foreach ([true, false] as $relaxed) {
            $maker = new self($molecule);
            $isgiven = $places !== null && count($places) === count($maker->atoms);
            $maker->set_places($isgiven ? $places : $maker->find_places($relaxed));
            $maker->add_wedges();
            $maker->open_double_bonds();
            $drawing = $maker->get_drawing();
            if (canonicalizer::canonicalise($drawing->to_molecule(false))->key === $wanted) {
                return $drawing;
            }
        }
        throw new molecule_exception('layout');
    }

    /**
     * Find places for the atoms.
     *
     * @param bool $relaxed Whether atoms that overlap may move out of the regular pattern.
     * @return array<int, float[]> Places x and y by atom.
     */
    private function find_places(bool $relaxed): array {
        $neighbours = array_fill_keys(array_keys($this->atoms), []);
        $bonds = [];
        foreach ($this->bonds as $index => $bond) {
            $neighbours[$bond['from']][$bond['to']] = $neighbours[$bond['to']][$bond['from']] = $index;
            $bonds[] = new bond($bond['from'], $bond['to'], $bond['order']);
        }
        return layout::place($neighbours, $bonds, $this->molecule->geometries, $relaxed);
    }

    /**
     * Set the places of the atoms.
     *
     * @param float[][] $places Places x and y by atom with the y axis up and bonds of length 1.
     */
    private function set_places(array $places): void {
        foreach ($places as $index => [$x, $y]) {
            $this->atoms[$index]['x'] = round($x * drawing::BOND_LENGTH, 1);
            $this->atoms[$index]['y'] = round(-$y * drawing::BOND_LENGTH, 1);
        }
    }

    /**
     * The drawing so far.
     *
     * @return drawing
     */
    private function get_drawing(): drawing {
        return new drawing($this->atoms, $this->bonds);
    }

    /**
     * Mark radicals, and draw the hydrogen atoms of an atom that would not get them by itself.
     *
     * @param int $index Atom.
     */
    private function show_hydrogens(int $index): void {
        $atom = $this->molecule->atoms[$index];
        $valences = valence::is_filled_up($atom->number) ? valence::get_valences($atom->number, $atom->charge) : [];
        $bonds = $this->molecule->get_bond_sum($index);
        $missing = valence::get_missing($valences, $bonds - $atom->hydrogens);
        if ($missing >= $atom->hydrogens) {
            $this->atoms[$index]['radical'] = $missing - $atom->hydrogens;
            return;
        }
        $this->atoms[$index]['radical'] = valence::get_missing($valences, $bonds);
        for ($count = 0; $count < $atom->hydrogens; $count++) {
            $this->bonds[] = ['from' => $index, 'to' => count($this->atoms), 'order' => 1, 'stereo' => ''];
            $this->atoms[] = [
                'id' => 'a' . (count($this->atoms) + 1), 'element' => 'H', 'x' => 0.0, 'y' => 0.0,
                'charge' => 0, 'isotope' => 0, 'radical' => 0,
            ];
        }
    }

    /**
     * Give each stereocentre a wedge that shows its configuration.
     */
    private function add_wedges(): void {
        foreach ($this->molecule->centres as $centre => $wanted) {
            foreach ($this->get_wedge_bonds($centre) as $bond) {
                $before = $this->bonds[$bond];
                if ($before['from'] !== $centre) {
                    [$this->bonds[$bond]['from'], $this->bonds[$bond]['to']] = [$before['to'], $before['from']];
                }
                foreach (['wedge', 'dash'] as $stereo) {
                    $this->bonds[$bond]['stereo'] = $stereo;
                    $found = $this->get_drawing()->to_molecule(false)->centres[$centre] ?? null;
                    if ($found !== null && self::is_same_centre($wanted, $found)) {
                        continue 3;
                    }
                }
                $this->bonds[$bond] = $before;
            }
        }
    }

    /**
     * Bonds that can have the wedge of a stereocentre, the best ones first.
     *
     * @param int $centre Atom.
     * @return int[] Indexes of the bonds.
     */
    private function get_wedge_bonds(int $centre): array {
        $ranks = [];
        foreach ($this->bonds as $index => $bond) {
            if (!in_array($centre, [$bond['from'], $bond['to']], true) || $bond['order'] !== 1 || $bond['stereo'] !== '') {
                continue;
            }
            $other = $bond['from'] === $centre ? $bond['to'] : $bond['from'];
            // Bonds to ends of chains are best, bonds to other stereocentres worst.
            $ranks[$index] = (isset($this->molecule->centres[$other]) ? 10 : 0)
                + count($this->molecule->neighbours[$other] ?? []);
        }
        asort($ranks);
        return array_keys($ranks);
    }

    /**
     * Whether two descriptions of a stereocentre mean the same configuration.
     *
     * @param int[] $one Four neighbours.
     * @param int[] $other The same neighbours in another order.
     * @return bool
     */
    private static function is_same_centre(array $one, array $other): bool {
        $order = array_flip($one);
        return labelling::is_even(array_map(static fn(int $neighbour): int => $order[$neighbour], $other));
    }

    /**
     * Mark double bonds whose geometry the molecule leaves open.
     */
    private function open_double_bonds(): void {
        $drawn = $this->get_drawing()->to_molecule(false);
        $extra = array_diff_key($drawn->geometries, $this->molecule->geometries);
        $wanted = canonicalizer::canonicalise($this->molecule)->key;
        if (!$extra || canonicalizer::canonicalise($drawn)->key === $wanted) {
            return;
        }
        foreach ($extra as $index => $geometry) {
            $one = $this->molecule->with_stereo($this->molecule->centres, $this->molecule->geometries + [$index => $geometry]);
            if (canonicalizer::canonicalise($one)->key !== $wanted) {
                $this->bonds[$index]['stereo'] = drawing::EITHER;
            }
        }
    }
}
