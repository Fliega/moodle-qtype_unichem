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

namespace qtype_unichem\local\complex;

/**
 * The d orbitals of a metal ion between ligands, and how electrons fill them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class crystal_field {
    /** @var array<string, array[]> Levels by geometry, from the lowest: energy as a share of the splitting, and orbitals. */
    private const LEVELS = [
        'octahedral' => ['t2g' => [-0.4, ['xy', 'xz', 'yz']], 'eg' => [0.6, ['z2', 'x2y2']]],
        'tetrahedral' => ['e' => [-0.6, ['z2', 'x2y2']], 't2' => [0.4, ['xy', 'xz', 'yz']]],
        'square_planar' => [
            'eg' => [-0.514, ['xz', 'yz']], 'a1g' => [-0.428, ['z2']], 'b2g' => [0.228, ['xy']], 'b1g' => [1.228, ['x2y2']],
        ],
        'square_pyramidal' => [
            'e' => [-0.457, ['xz', 'yz']], 'b2' => [-0.086, ['xy']], 'a1' => [0.086, ['z2']], 'b1' => [0.914, ['x2y2']],
        ],
        'trigonal_bipyramidal' => [
            "e''" => [-0.272, ['xz', 'yz']], "e'" => [-0.082, ['xy', 'x2y2']], "a1'" => [0.707, ['z2']],
        ],
    ];

    /** @var int[][] First and last atomic number of the transition metals in each period, starting with group 3. */
    private const PERIODS = [[21, 30], [39, 48], [71, 80]];

    /**
     * Constructor.
     *
     * @param geometry $geometry Geometry, one of {@see crystal_field::get_geometries()}.
     * @param int $electrons Number of d electrons.
     */
    public function __construct(
        /** @var geometry Geometry. */
        private readonly geometry $geometry,
        /** @var int Number of d electrons. */
        public readonly int $electrons,
    ) {
    }

    /**
     * Geometries whose levels are known.
     *
     * @return string[]
     */
    public static function get_geometries(): array {
        return array_keys(self::LEVELS);
    }

    /**
     * Number of d electrons of an ion.
     *
     * @param int $number Atomic number.
     * @param int $state Oxidation state.
     * @return int|null Null if this is not a transition metal or it does not have so many electrons.
     */
    public static function count_electrons(int $number, int $state): ?int {
        foreach (self::PERIODS as [$first, $last]) {
            if ($number >= $first && $number <= $last) {
                $electrons = $number - $first + 3 - $state;
                return $electrons >= 0 && $electrons <= 10 ? $electrons : null;
            }
        }
        return null;
    }

    /**
     * Levels from the lowest to the highest.
     *
     * @return array<string, string[]> Orbitals by level.
     */
    public function get_levels(): array {
        return array_map(static fn(array $level): array => $level[1], self::LEVELS[$this->geometry->value]);
    }

    /**
     * Fill the orbitals.
     *
     * @param bool $ishighspin Whether all orbitals get one electron before any gets two.
     * @return array<string, int> Electrons by orbital.
     */
    public function fill(bool $ishighspin): array {
        $levels = array_values($this->get_levels());
        $filled = [];
        $left = $this->electrons;
        foreach ($ishighspin ? [array_merge(...$levels)] : $levels as $orbitals) {
            foreach ([1, 2] as $count) {
                foreach ($orbitals as $orbital) {
                    $filled[$orbital] ??= 0;
                    if ($left > 0) {
                        $filled[$orbital] = $count;
                        $left--;
                    }
                }
            }
        }
        return $filled;
    }

    /**
     * Whether high and low spin differ.
     *
     * @return bool
     */
    public function has_spin_states(): bool {
        return $this->count_by_level($this->fill(true)) !== $this->count_by_level($this->fill(false));
    }

    /**
     * Electrons in each level.
     *
     * @param int[] $filled Electrons by orbital.
     * @return array<string, int>
     */
    public function count_by_level(array $filled): array {
        return array_map(
            static fn(array $orbitals): int => array_sum(array_intersect_key($filled, array_flip($orbitals))),
            $this->get_levels()
        );
    }

    /**
     * Number of unpaired electrons.
     *
     * @param int[] $filled Electrons by orbital.
     * @return int
     */
    public static function count_unpaired(array $filled): int {
        return count(array_keys($filled, 1, true));
    }

    /**
     * Stabilisation energy without the energy for pairing electrons.
     *
     * @param int[] $filled Electrons by orbital.
     * @return float As a share of the splitting, negative if the field stabilises the ion.
     */
    public function get_energy(array $filled): float {
        $energy = 0.0;
        foreach ($this->count_by_level($filled) as $level => $electrons) {
            $energy += $electrons * self::LEVELS[$this->geometry->value][$level][0];
        }
        // Adding 0 turns a negative zero into a plain one.
        return round($energy, 3) + 0.0;
    }

    /**
     * Magnetic moment from the spin alone.
     *
     * @param int[] $filled Electrons by orbital.
     * @return float In Bohr magnetons.
     */
    public static function get_moment(array $filled): float {
        $unpaired = self::count_unpaired($filled);
        return sqrt($unpaired * ($unpaired + 2));
    }
}
