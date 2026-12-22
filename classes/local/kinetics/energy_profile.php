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

namespace qtype_unichem\local\kinetics;

/**
 * Energies along a reaction: states with transition states between them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class energy_profile {
    /**
     * Constructor.
     *
     * @param array $energies Energies in the order of the reaction, null if not known.
     * @param string[] $transitions Names of the transition states.
     */
    public function __construct(
        /** @var array<string, float|null> Energies in the order of the reaction. */
        public readonly array $energies,
        /** @var string[] Names of the transition states. */
        private readonly array $transitions,
    ) {
    }

    /**
     * Name of the highest transition state.
     *
     * @param float $gap How much higher than all others it has to be.
     * @return string|null Null if there is none, or an energy is not known.
     */
    public function get_highest(float $gap = 0.0): ?string {
        $energies = array_intersect_key($this->energies, array_flip($this->transitions));
        if (!$energies || in_array(null, $energies, true)) {
            return null;
        }
        arsort($energies);
        $values = array_values($energies);
        return count($values) === 1 || $values[0] - $values[1] > $gap ? array_key_first($energies) : null;
    }

    /**
     * Energy from the reactants, or from the products, to the highest transition state.
     *
     * @param bool $isforward Whether to start from the reactants.
     * @return float|null Null if an energy is not known.
     */
    public function get_barrier(bool $isforward): ?float {
        $highest = $this->get_highest();
        $start = $this->energies[$isforward ? array_key_first($this->energies) : array_key_last($this->energies)];
        return $highest === null || $start === null ? null : $this->energies[$highest] - $start;
    }

    /**
     * Energy of the products minus that of the reactants.
     *
     * @return float|null Null if an energy is not known.
     */
    public function get_change(): ?float {
        $energies = array_values($this->energies);
        [$first, $last] = [$energies[0], $energies[count($energies) - 1]];
        return $first === null || $last === null ? null : $last - $first;
    }

    /**
     * Number of intermediates.
     *
     * @return int
     */
    public function count_intermediates(): int {
        return count($this->energies) - count($this->transitions) - 2;
    }
}
