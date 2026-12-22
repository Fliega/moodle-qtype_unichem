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
 * Collects atoms and bonds while a structure is read and makes a molecule of them.
 *
 * It places the double bonds of aromatic rings, fills up hydrogen atoms, writes nitro groups and azides with charges and
 * counts hydrogen atoms instead of keeping them as atoms.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class molecule_builder {
    /** @var array[] Atoms with number, charge, hydrogens (null to fill up), isotope, aromatic and unpaired. */
    private array $atoms = [];

    /** @var array[] Bonds with from, to and order. */
    private array $bonds = [];

    /** @var array<int, array<int, int>> Bond index by the indexes of both atoms. */
    private array $neighbours = [];

    /** @var array<int, int[]> Neighbours by stereocentre, see {@see molecule}. */
    private array $centres = [];

    /** @var array<int, array> Geometry by double bond, see {@see molecule}. */
    private array $geometries = [];

    /**
     * Constructor.
     *
     * @param int[][] $valences Valences of neutral atoms that differ from {@see valence}.
     */
    public function __construct(
        /** @var array<int, int[]> Valences of neutral atoms that differ from the usual ones. */
        private readonly array $valences = [],
    ) {
    }

    /**
     * Add an atom.
     *
     * @param int $number Atomic number.
     * @param int $charge Formal charge.
     * @param int|null $hydrogens Hydrogen atoms, null to fill up missing bonds.
     * @param int $isotope Mass number, 0 if not given.
     * @param bool $aromatic Whether it was written as aromatic.
     * @param int $unpaired Bonds that stay open when hydrogen atoms are filled up.
     * @return int Index.
     * @throws molecule_exception If there are too many atoms.
     */
    public function add_atom(
        int $number,
        int $charge = 0,
        ?int $hydrogens = null,
        int $isotope = 0,
        bool $aromatic = false,
        int $unpaired = 0,
    ): int {
        // Hydrogen atoms may be drawn, so more atoms are accepted here than in the finished molecule.
        if (count($this->atoms) >= 4 * molecule::MAX_ATOMS) {
            throw new molecule_exception('toolarge', molecule::MAX_ATOMS);
        }
        $this->atoms[] = [
            'number' => $number, 'charge' => $charge, 'hydrogens' => $hydrogens, 'isotope' => $isotope,
            'aromatic' => $aromatic, 'unpaired' => $unpaired,
        ];
        $this->neighbours[] = [];
        return count($this->atoms) - 1;
    }

    /**
     * Add a bond.
     *
     * @param int $from Index of the first atom.
     * @param int $to Index of the second atom.
     * @param int $order Bond order, or {@see bond::AROMATIC} for a bond that is single or double in an aromatic ring.
     * @return int Index.
     * @throws molecule_exception If the atoms are the same or already have a bond.
     */
    public function add_bond(int $from, int $to, int $order): int {
        if ($from === $to || !isset($this->atoms[$from], $this->atoms[$to]) || isset($this->neighbours[$from][$to])) {
            throw new molecule_exception('bond');
        }
        $index = count($this->bonds);
        $this->bonds[] = ['from' => $from, 'to' => $to, 'order' => $order];
        $this->neighbours[$from][$to] = $index;
        $this->neighbours[$to][$from] = $index;
        return $index;
    }

    /**
     * Set the configuration of a stereocentre.
     *
     * @param int $atom Atom.
     * @param int[] $neighbours Four neighbours; seen from the first, the others run counterclockwise.
     */
    public function set_centre(int $atom, array $neighbours): void {
        $this->centres[$atom] = $neighbours;
    }

    /**
     * Set the geometry of a double bond.
     *
     * @param int $bond Bond.
     * @param int $first Neighbour of its first atom.
     * @param int $second Neighbour of its second atom.
     * @param bool $same Whether they are on the same side.
     */
    public function set_geometry(int $bond, int $first, int $second, bool $same): void {
        $this->geometries[$bond] = [$first, $second, $same];
    }

    /**
     * Neighbours of an atom.
     *
     * @param int $atom Atom.
     * @return array<int, int> Bond index by neighbour.
     */
    public function get_neighbours(int $atom): array {
        return $this->neighbours[$atom];
    }

    /**
     * Bonds added so far.
     *
     * @return array[] With from, to and order.
     */
    public function get_bonds(): array {
        return $this->bonds;
    }

    /**
     * Make the molecule.
     *
     * @return molecule
     * @throws molecule_exception If aromatic rings are not possible or there are too many atoms.
     */
    public function build(): molecule {
        $this->open_chain_bonds();
        foreach (array_keys($this->atoms) as $index) {
            $this->atoms[$index]['hydrogens'] ??= $this->count_missing_hydrogens($index);
        }
        $this->place_double_bonds();
        $this->separate_charges();
        return $this->count_hydrogens();
    }

    /**
     * Bonds between aromatic atoms that are not in a ring are single, as in biphenyl.
     */
    private function open_chain_bonds(): void {
        if (!in_array(bond::AROMATIC, array_column($this->bonds, 'order'), true)) {
            return;
        }
        $sizes = rings::get_sizes($this->neighbours);
        foreach ($this->bonds as $index => $bond) {
            if ($bond['order'] === bond::AROMATIC && !isset($sizes[$index])) {
                $this->bonds[$index]['order'] = 1;
            }
        }
    }

    /**
     * Sum of the bond orders of an atom. Aromatic bonds count as single bonds.
     *
     * @param int $index Atom.
     * @return int
     */
    private function get_bond_sum(int $index): int {
        $sum = (int)$this->atoms[$index]['hydrogens'];
        foreach ($this->neighbours[$index] as $bond) {
            $order = $this->bonds[$bond]['order'];
            $sum += $order === bond::AROMATIC ? 1 : $order;
        }
        return $sum;
    }

    /**
     * Valences of an atom.
     *
     * @param int $index Atom.
     * @return int[]
     */
    private function get_valences(int $index): array {
        ['number' => $number, 'charge' => $charge] = $this->atoms[$index];
        return $charge === 0 && isset($this->valences[$number])
            ? $this->valences[$number]
            : valence::get_valences($number, $charge);
    }

    /**
     * Hydrogen atoms that are not written.
     *
     * @param int $index Atom.
     * @return int
     */
    private function count_missing_hydrogens(int $index): int {
        $atom = $this->atoms[$index];
        if (!valence::is_filled_up($atom['number'])) {
            return 0;
        }
        $valences = $this->get_valences($index);
        $bonds = $this->get_bond_sum($index);
        if ($atom['aromatic']) {
            // One bond is kept for the ring, and only the lowest valence is filled up.
            $valences = array_slice($valences, 0, 1);
            $bonds++;
        }
        return max(0, valence::get_missing($valences, $bonds) - $atom['unpaired']);
    }

    /**
     * Replace aromatic bonds with single and double bonds.
     */
    private function place_double_bonds(): void {
        $open = [];
        foreach ($this->atoms as $index => $atom) {
            if ($atom['aromatic'] && valence::get_missing($this->get_valences($index), $this->get_bond_sum($index))) {
                $open[$index] = [];
            }
        }
        foreach ($this->bonds as $index => $bond) {
            if ($bond['order'] !== bond::AROMATIC) {
                continue;
            }
            $this->bonds[$index]['order'] = 1;
            if (isset($open[$bond['from']], $open[$bond['to']])) {
                $open[$bond['from']][] = $bond['to'];
                $open[$bond['to']][] = $bond['from'];
            }
        }
        $partners = matching::find_perfect($open);
        if ($partners === null) {
            throw new molecule_exception('aromatic');
        }
        foreach ($partners as $atom => $partner) {
            $this->bonds[$this->neighbours[$atom][$partner]]['order'] = 2;
        }
    }

    /**
     * Write nitrogen atoms with five bonds with charges: nitro groups, N-oxides, azides and diazo compounds.
     */
    private function separate_charges(): void {
        foreach ($this->atoms as $index => $atom) {
            if ($atom['number'] !== 7 || $atom['charge'] !== 0 || $this->get_bond_sum($index) !== 5) {
                continue;
            }
            foreach ($this->neighbours[$index] as $neighbour => $bond) {
                $other = $this->atoms[$neighbour];
                $wanted = [8 => 2, 7 => 3][$other['number']] ?? 0;
                $ends = count($this->neighbours[$neighbour]) === 1 && $other['charge'] === 0 && !$other['hydrogens'];
                if ($ends && $this->bonds[$bond]['order'] === $wanted) {
                    $this->bonds[$bond]['order']--;
                    $this->atoms[$index]['charge'] = 1;
                    $this->atoms[$neighbour]['charge'] = -1;
                    break;
                }
            }
        }
    }

    /**
     * The neighbour of a hydrogen atom that can be counted instead of kept.
     *
     * @param int $index Atom.
     * @return int|null Null if the atom has to stay.
     */
    private function get_carrier(int $index): ?int {
        $atom = $this->atoms[$index];
        $plain = $atom['number'] === 1 && !$atom['charge'] && !$atom['isotope'] && !$atom['hydrogens'];
        if (!$plain || count($this->neighbours[$index]) !== 1) {
            return null;
        }
        $carrier = array_key_first($this->neighbours[$index]);
        $single = $this->bonds[$this->neighbours[$index][$carrier]]['order'] === 1;
        return $single && $this->atoms[$carrier]['number'] !== 1 ? $carrier : null;
    }

    /**
     * Count hydrogen atoms at their neighbours and make the molecule.
     *
     * @return molecule
     */
    private function count_hydrogens(): molecule {
        $places = [];
        $kept = [];
        foreach (array_keys($this->atoms) as $index) {
            $carrier = $this->get_carrier($index);
            if ($carrier === null) {
                $places[$index] = $index;
                $kept[] = $index;
            } else {
                $places[$index] = molecule::IMPLICIT;
                $this->atoms[$carrier]['hydrogens']++;
            }
        }
        if (count($kept) > molecule::MAX_ATOMS) {
            throw new molecule_exception('toolarge', molecule::MAX_ATOMS);
        }
        $atoms = [];
        foreach ($this->atoms as $index => $atom) {
            $atoms[] = new atom($atom['number'], $atom['charge'], $atom['hydrogens'], $atom['isotope'], $index);
        }
        $bonds = array_map(static fn(array $bond): bond => new bond($bond['from'], $bond['to'], $bond['order']), $this->bonds);
        $centres = [];
        foreach ($this->centres as $index => $centre) {
            $centres[$index] = array_map(static fn(int $neighbour): int => $places[$neighbour] ?? $neighbour, $centre);
        }
        $molecule = new molecule($atoms, $bonds, $centres, $this->keep_geometries($places));
        return $molecule->extract($kept);
    }

    /**
     * Describe the geometry of double bonds without hydrogen atoms that are only counted.
     *
     * @param int[] $places Index by atom, {@see molecule::IMPLICIT} for counted hydrogen atoms.
     * @return array<int, array>
     */
    private function keep_geometries(array $places): array {
        $kept = [];
        foreach ($this->geometries as $index => [$first, $second, $same]) {
            ['from' => $from, 'to' => $to] = $this->bonds[$index];
            $firstkept = $this->get_kept_neighbour($places, $from, $first, $to);
            $secondkept = $this->get_kept_neighbour($places, $to, $second, $from);
            if ($firstkept !== null && $secondkept !== null) {
                // Each change to the other neighbour of an end turns the description around.
                $turned = ($firstkept !== $first) !== ($secondkept !== $second);
                $kept[$index] = [$firstkept, $secondkept, $same !== $turned];
            }
        }
        return $kept;
    }

    /**
     * A neighbour that describes one end of a double bond and stays an atom.
     *
     * @param int[] $places Index by atom, {@see molecule::IMPLICIT} for counted hydrogen atoms.
     * @param int $atom Atom of the double bond.
     * @param int $wanted Neighbour in the description so far.
     * @param int $partner Other atom of the double bond.
     * @return int|null Null if there are only hydrogen atoms.
     */
    private function get_kept_neighbour(array $places, int $atom, int $wanted, int $partner): ?int {
        foreach ([$wanted, ...array_keys($this->neighbours[$atom])] as $neighbour) {
            if ($neighbour !== $partner && $places[$neighbour] !== molecule::IMPLICIT) {
                return $neighbour;
            }
        }
        return null;
    }
}
