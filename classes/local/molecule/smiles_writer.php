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
 * Writes SMILES with the atoms in the order of given numbers.
 *
 * SMILES cannot leave a double bond open when both bonds next to it carry slashes for other double bonds.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class smiles_writer {
    /** @var array<int, int[]> Valences up to which hydrogen atoms are not written. */
    private const VALENCES = [
        5 => [3], 6 => [4], 7 => [3, 5], 8 => [2], 15 => [3, 5], 16 => [2, 4, 6], 9 => [1], 17 => [1], 35 => [1], 53 => [1],
    ];

    /** @var string[] Symbols of bonds that are always written. */
    private const SYMBOLS = [1 => '', 2 => '=', 3 => '#', bond::AROMATIC => ''];

    /** @var array<int, int[]> Atoms that follow an atom, in the order they are written. */
    private array $children = [];

    /** @var array<int, int[]> Atoms to which an atom has a ring bond, in the order of the ring numbers. */
    private array $closures = [];

    /** @var int[] Place in the text by atom. */
    private array $places = [];

    /** @var array<int, bool> Aromatic atoms as keys. */
    private array $aromatic = [];

    /** @var array<int, array<int, int>> 1 if the second atom is above the first, -1 if below. */
    private array $sides = [];

    /** @var array<string, int> Open ring numbers by their atoms. */
    private array $open = [];

    /**
     * Constructor.
     *
     * @param molecule $molecule Molecule in one part.
     * @param int[] $types Bond types.
     * @param int[] $ranks Number by atom.
     */
    private function __construct(
        /** @var molecule Molecule in one part. */
        private readonly molecule $molecule,
        /** @var int[] Bond types. */
        private readonly array $types,
        /** @var int[] Number by atom. */
        private readonly array $ranks,
    ) {
    }

    /**
     * Write SMILES.
     *
     * @param molecule $molecule Molecule in one part.
     * @param int[] $types Bond types with aromatic bonds.
     * @param int[] $ranks Different numbers by atom.
     * @return string
     */
    public static function write(molecule $molecule, array $types, array $ranks): string {
        $writer = new self($molecule, $types, $ranks);
        foreach ($types as $index => $type) {
            if ($type === bond::AROMATIC) {
                $writer->aromatic[$molecule->bonds[$index]->from] = true;
                $writer->aromatic[$molecule->bonds[$index]->to] = true;
            }
        }
        $start = array_search(min($ranks), $ranks, true);
        $writer->plan($start, null);
        foreach ($writer->closures as $atom => $others) {
            usort($others, static fn(int $a, int $b): int => $writer->places[$a] <=> $writer->places[$b]);
            $writer->closures[$atom] = $others;
        }
        $writer->plan_slashes();
        return $writer->write_from($start, null);
    }

    /**
     * Neighbours of an atom by their numbers.
     *
     * @param int $atom Atom.
     * @return int[]
     */
    private function get_neighbours(int $atom): array {
        $neighbours = array_keys($this->molecule->neighbours[$atom]);
        usort($neighbours, fn(int $a, int $b): int => $this->ranks[$a] <=> $this->ranks[$b]);
        return $neighbours;
    }

    /**
     * Decide which bonds follow the chain and which close rings.
     *
     * @param int $atom Atom.
     * @param int|null $parent Atom before.
     */
    private function plan(int $atom, ?int $parent): void {
        $this->places[$atom] = count($this->places);
        $this->children[$atom] = [];
        $this->closures[$atom] ??= [];
        foreach ($this->get_neighbours($atom) as $neighbour) {
            if (!isset($this->places[$neighbour])) {
                $this->children[$atom][] = $neighbour;
                $this->plan($neighbour, $atom);
            } else if ($neighbour !== $parent && $this->places[$neighbour] < $this->places[$atom]) {
                $this->closures[$atom][] = $neighbour;
                $this->closures[$neighbour][] = $atom;
            }
        }
    }

    /**
     * Choose the bonds that carry slashes and their directions.
     */
    private function plan_slashes(): void {
        $geometries = [];
        $chosen = [];
        foreach ($this->molecule->geometries as $index => [$first, $second, $same]) {
            $bond = $this->molecule->bonds[$index];
            $geometries[] = [$bond->from, $bond->to, $first, $second, $same];
            foreach ([[$bond->from, $bond->to], [$bond->to, $bond->from]] as [$end, $partner]) {
                $neighbour = $this->choose_neighbour($end, $partner);
                $chosen[$end][$neighbour] = $chosen[$neighbour][$end] = true;
            }
        }
        // Each rule says whether two bonds, seen from their first atoms, point to the same side.
        $rules = $this->get_rules_for_ends($chosen);
        foreach ($geometries as [$from, $to, $first, $second, $same]) {
            $near = array_keys(array_diff_key($chosen[$from], [$to => true]));
            $far = array_keys(array_diff_key($chosen[$to], [$from => true]));
            foreach ($near as $neighbour) {
                foreach ($far as $other) {
                    $turned = ($neighbour !== $first) !== ($other !== $second);
                    $rules[] = [[$from, $neighbour], [$to, $other], $same !== $turned ? 1 : -1];
                }
            }
        }
        $this->set_sides($chosen, $rules);
    }

    /**
     * Two slashes at one end of a double bond point to opposite sides, also if the double bond has no geometry.
     *
     * @param bool[][] $chosen Bonds with slashes by both atoms.
     * @return array[] Rules, see {@see smiles_writer::set_sides()}.
     */
    private function get_rules_for_ends(array $chosen): array {
        $rules = [];
        foreach ($chosen as $atom => $neighbours) {
            $types = array_intersect_key($this->types, array_flip($this->molecule->neighbours[$atom]));
            if (count($neighbours) === 2 && in_array(2, $types, true)) {
                [$first, $second] = array_keys($neighbours);
                $rules[] = [[$atom, $first], [$atom, $second], -1];
            }
        }
        return $rules;
    }

    /**
     * Neighbour at one end of a double bond that gets the slash.
     *
     * @param int $atom Atom of the double bond.
     * @param int $partner Other atom of the double bond.
     * @return int
     */
    private function choose_neighbour(int $atom, int $partner): int {
        $neighbours = array_diff($this->get_neighbours($atom), [$partner]);
        foreach ($neighbours as $neighbour) {
            // Slashes next to another double bond could give that one a geometry it does not have.
            if (!in_array(2, array_intersect_key($this->types, array_flip($this->molecule->neighbours[$neighbour])), true)) {
                return $neighbour;
            }
        }
        return reset($neighbours);
    }

    /**
     * Find directions that follow the rules. The first slash of each group is a forward slash.
     *
     * @param bool[][] $chosen Bonds with slashes by both atoms.
     * @param array[] $rules Two bonds and 1 for the same side or -1 for opposite sides.
     */
    private function set_sides(array $chosen, array $rules): void {
        $byplace = fn(int $a, int $b): int => $this->places[$a] <=> $this->places[$b];
        uksort($chosen, $byplace);
        foreach ($chosen as $atom => $neighbours) {
            uksort($neighbours, $byplace);
            foreach (array_keys($neighbours) as $neighbour) {
                if (!isset($this->sides[$atom][$neighbour])) {
                    $this->set_side($atom, $neighbour, 1);
                    $this->follow_rules($rules);
                }
            }
        }
    }

    /**
     * Set the direction of a bond.
     *
     * @param int $atom Atom.
     * @param int $neighbour Neighbour.
     * @param int $side 1 if the neighbour is above, -1 if below.
     */
    private function set_side(int $atom, int $neighbour, int $side): void {
        $this->sides[$atom][$neighbour] = $side;
        $this->sides[$neighbour][$atom] = -$side;
    }

    /**
     * Set the directions that follow from those already set.
     *
     * @param array[] $rules Rules.
     */
    private function follow_rules(array $rules): void {
        do {
            $changed = false;
            foreach ($rules as [[$atom, $neighbour], [$otheratom, $otherneighbour], $sign]) {
                $side = $this->sides[$atom][$neighbour] ?? null;
                $otherside = $this->sides[$otheratom][$otherneighbour] ?? null;
                if ($side !== null && $otherside === null) {
                    $this->set_side($otheratom, $otherneighbour, $side * $sign);
                    $changed = true;
                } else if ($side === null && $otherside !== null) {
                    $this->set_side($atom, $neighbour, $otherside * $sign);
                    $changed = true;
                }
            }
        } while ($changed);
    }

    /**
     * Write an atom and all that follows it.
     *
     * @param int $atom Atom.
     * @param int|null $parent Atom before.
     * @return string
     */
    private function write_from(int $atom, ?int $parent): string {
        $text = $this->write_atom($atom, $parent);
        foreach ($this->closures[$atom] as $other) {
            $text .= $this->write_closure($atom, $other);
        }
        $last = array_key_last($this->children[$atom]);
        foreach ($this->children[$atom] as $place => $child) {
            $branch = $this->write_bond($atom, $child) . $this->write_from($child, $atom);
            $text .= $place === $last ? $branch : "($branch)";
        }
        return $text;
    }

    /**
     * Write a ring number.
     *
     * @param int $atom Atom.
     * @param int $other Atom at the other end of the ring bond.
     * @return string
     */
    private function write_closure(int $atom, int $other): string {
        $name = min($atom, $other) . '-' . max($atom, $other);
        $symbol = '';
        if (isset($this->open[$name])) {
            $number = $this->open[$name];
            unset($this->open[$name]);
        } else {
            for ($number = 1; in_array($number, $this->open, true);) {
                $number++;
            }
            $this->open[$name] = $number;
            $symbol = $this->write_bond($atom, $other);
        }
        return $symbol . ($number > 9 ? '%' : '') . $number;
    }

    /**
     * Write a bond.
     *
     * @param int $from Atom that is written first.
     * @param int $to Other atom.
     * @return string
     */
    private function write_bond(int $from, int $to): string {
        $type = $this->types[$this->molecule->neighbours[$from][$to]];
        if ($type === 1 && isset($this->sides[$from][$to])) {
            return $this->sides[$from][$to] > 0 ? '/' : '\\';
        }
        return $type === 1 && isset($this->aromatic[$from], $this->aromatic[$to]) ? '-' : self::SYMBOLS[$type];
    }

    /**
     * Write an atom.
     *
     * @param int $index Atom.
     * @param int|null $parent Atom before.
     * @return string
     */
    private function write_atom(int $index, ?int $parent): string {
        $atom = $this->molecule->atoms[$index];
        $symbol = element::get_symbol($atom->number);
        if (isset($this->aromatic[$index])) {
            $symbol = strtolower($symbol);
        }
        $centre = $this->write_centre($index, $parent);
        if ($centre === '' && !$atom->charge && !$atom->isotope && $this->has_usual_hydrogens($index)) {
            return $symbol;
        }
        $text = ($atom->isotope ?: '') . $symbol . $centre;
        if ($atom->hydrogens) {
            $text .= 'H' . ($atom->hydrogens > 1 ? $atom->hydrogens : '');
        }
        if ($atom->charge) {
            $text .= ($atom->charge > 0 ? '+' : '-') . (abs($atom->charge) > 1 ? abs($atom->charge) : '');
        }
        return "[$text]";
    }

    /**
     * Whether the hydrogen atoms of an atom go without saying.
     *
     * @param int $index Atom.
     * @return bool
     */
    private function has_usual_hydrogens(int $index): bool {
        $atom = $this->molecule->atoms[$index];
        if (!isset(self::VALENCES[$atom->number])) {
            return false;
        }
        $valences = self::VALENCES[$atom->number];
        $bonds = 0;
        foreach ($this->molecule->neighbours[$index] as $bond) {
            $bonds += $this->types[$bond] === bond::AROMATIC ? 1 : $this->types[$bond];
        }
        if (isset($this->aromatic[$index])) {
            $valences = array_slice($valences, 0, 1);
            $bonds++;
        }
        return $atom->hydrogens === valence::get_missing($valences, $bonds);
    }

    /**
     * Write the configuration of a stereocentre.
     *
     * @param int $index Atom.
     * @param int|null $parent Atom before.
     * @return string
     */
    private function write_centre(int $index, ?int $parent): string {
        if (!isset($this->molecule->centres[$index])) {
            return '';
        }
        $order = $parent === null ? [] : [$parent];
        if (in_array(molecule::IMPLICIT, $this->molecule->centres[$index], true)) {
            $order[] = molecule::IMPLICIT;
        }
        $order = array_flip([...$order, ...$this->closures[$index], ...$this->children[$index]]);
        $places = array_map(static fn(int $neighbour): int => $order[$neighbour], $this->molecule->centres[$index]);
        return labelling::is_even($places) ? '@' : '@@';
    }
}
