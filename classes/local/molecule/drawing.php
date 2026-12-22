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
 * A structure as it was drawn: atoms with their places, and bonds with wedges.
 *
 * Coordinates are those of the screen, with the y axis pointing down.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class drawing {
    /** @var int Largest drawing in bytes. */
    public const MAX_SIZE = 200000;

    /** @var float Usual length of a bond. */
    public const BOND_LENGTH = 40.0;

    /** @var array<string, int> Wedges with their direction; the narrow end is at the first atom. */
    private const WEDGES = ['wedge' => 1, 'dash' => -1];

    /** @var string Mark of a double bond whose geometry is left open. */
    public const EITHER = 'either';

    /** @var array<string, int[]> Smallest and largest value of the numbers of an atom. All are 0 if left out. */
    private const NUMBERS = ['charge' => [-9, 9], 'isotope' => [0, 400], 'radical' => [0, 4]];

    /**
     * Constructor.
     *
     * @param array[] $atoms Atoms with id, element, x, y, charge, isotope and radical.
     * @param array[] $bonds Bonds with from, to (indexes of atoms), order and stereo.
     */
    public function __construct(
        /** @var array[] Atoms with id, element, x, y, charge, isotope and radical, the number of bonds left open. */
        public readonly array $atoms,
        /** @var array[] Bonds with from, to (indexes of atoms), order and stereo: wedge, dash, either or empty. */
        public readonly array $bonds,
    ) {
    }

    /**
     * Read a drawing from JSON.
     *
     * @param string $json JSON.
     * @return self
     * @throws molecule_exception If it is not a drawing.
     */
    public static function from_json(string $json): self {
        if (strlen($json) > self::MAX_SIZE) {
            throw new molecule_exception('toolong', self::MAX_SIZE);
        }
        return self::from_data(json_decode($json, true, 8));
    }

    /**
     * Read a drawing from decoded JSON, where bonds refer to the ids of the atoms.
     *
     * @param mixed $data Decoded JSON.
     * @return self
     * @throws molecule_exception If it is not a drawing.
     */
    public static function from_data(mixed $data): self {
        $lists = is_array($data) ? [$data['atoms'] ?? null, $data['bonds'] ?? []] : [];
        if (count(array_filter($lists, static fn(mixed $list): bool => is_array($list) && array_is_list($list))) !== 2) {
            throw new molecule_exception('drawing');
        }
        [$atoms, $places] = [[], []];
        foreach ($lists[0] as $entry) {
            $atom = self::read_atom($entry);
            if (isset($places[$atom['id']])) {
                throw new molecule_exception('drawing');
            }
            $places[$atom['id']] = count($atoms);
            $atoms[] = $atom;
        }
        return new self($atoms, array_map(static fn(mixed $bond): array => self::read_bond($bond, $places), $lists[1]));
    }

    /**
     * Read an atom.
     *
     * @param mixed $data Entry of the list.
     * @return array
     * @throws molecule_exception If it is not valid.
     */
    private static function read_atom(mixed $data): array {
        $known = ['id', 'element', 'x', 'y', ...array_keys(self::NUMBERS)];
        $valid = is_array($data) && !array_diff(array_keys($data), $known)
            && is_string($data['id'] ?? null) && preg_match('~^[a-zA-Z]\w{0,19}$~D', $data['id'])
            && is_string($data['element'] ?? null) && self::is_place($data['x'] ?? null) && self::is_place($data['y'] ?? null);
        if (!$valid) {
            throw new molecule_exception('drawing');
        }
        element::get_number($data['element']);
        $atom = ['id' => $data['id'], 'element' => $data['element'], 'x' => (float)$data['x'], 'y' => (float)$data['y']];
        foreach (self::NUMBERS as $name => [$min, $max]) {
            $value = $data[$name] ?? 0;
            if (!is_int($value) || $value < $min || $value > $max) {
                throw new molecule_exception('drawing');
            }
            $atom[$name] = $value;
        }
        return $atom;
    }

    /**
     * Whether a value is a coordinate.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_place(mixed $value): bool {
        return (is_int($value) || is_float($value)) && abs($value) <= 100000;
    }

    /**
     * Read a bond.
     *
     * @param mixed $data Entry of the list.
     * @param int[] $places Index of the atoms by their id.
     * @return array
     * @throws molecule_exception If it is not valid.
     */
    private static function read_bond(mixed $data, array $places): array {
        if (!is_array($data) || array_diff(array_keys($data), ['from', 'to', 'order', 'stereo'])) {
            throw new molecule_exception('drawing');
        }
        [$from, $to, $order, $stereo] = [$data['from'] ?? '', $data['to'] ?? '', $data['order'] ?? 1, $data['stereo'] ?? ''];
        $allowed = [1 => ['', ...array_keys(self::WEDGES)], 2 => ['', self::EITHER], 3 => ['']];
        $valid = is_string($from) && is_string($to) && isset($places[$from], $places[$to])
            && is_int($order) && in_array($stereo, $allowed[$order] ?? [], true);
        if (!$valid) {
            throw new molecule_exception('drawing');
        }
        return ['from' => $places[$from], 'to' => $places[$to], 'order' => $order, 'stereo' => $stereo];
    }

    /**
     * The drawing as data for JSON, without numbers that are 0 and empty marks.
     *
     * @return array
     */
    public function to_data(): array {
        $bonds = [];
        foreach ($this->bonds as $bond) {
            $bonds[] = array_filter([
                'from' => $this->atoms[$bond['from']]['id'],
                'to' => $this->atoms[$bond['to']]['id'],
                'order' => $bond['order'],
                'stereo' => $bond['stereo'],
            ]);
        }
        $numbers = array_fill_keys(array_keys(self::NUMBERS), 0);
        $atoms = array_map(static fn(array $atom): array => array_diff_assoc($atom, $numbers), $this->atoms);
        foreach ($atoms as $index => $atom) {
            // A coordinate of 0 is a value and stays.
            $atoms[$index] = array_merge($atom, ['x' => $this->atoms[$index]['x'], 'y' => $this->atoms[$index]['y']]);
        }
        return ['atoms' => $atoms, 'bonds' => $bonds];
    }

    /**
     * The drawing as JSON.
     *
     * @return string
     */
    public function to_json(): string {
        return json_encode($this->to_data(), JSON_THROW_ON_ERROR);
    }

    /**
     * The molecule that was drawn. Hydrogen atoms are added where bonds are missing.
     *
     * @param bool $strict Whether wedges that show no clear configuration are an error. Otherwise they are left out.
     * @return molecule
     * @throws molecule_exception If the molecule is not possible.
     */
    public function to_molecule(bool $strict = true): molecule {
        $builder = new molecule_builder();
        $positions = $wedges = $open = [];
        foreach ($this->atoms as $atom) {
            $builder->add_atom(
                element::get_number($atom['element']),
                $atom['charge'],
                null,
                $atom['isotope'],
                false,
                $atom['radical']
            );
            $positions[] = [$atom['x'], -$atom['y'], 0.0];
        }
        foreach ($this->bonds as $bond) {
            $index = $builder->add_bond($bond['from'], $bond['to'], $bond['order']);
            if (isset(self::WEDGES[$bond['stereo']])) {
                $wedges[$index] = self::WEDGES[$bond['stereo']];
            } else if ($bond['stereo'] === self::EITHER) {
                $open[$index] = true;
            }
        }
        $unclear = (new stereo_reader($builder, $positions, $wedges, $open))->read();
        if ($unclear && $strict) {
            throw new molecule_exception('wedge', reset($unclear) + 1);
        }
        return $builder->build();
    }
}
