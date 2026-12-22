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

namespace qtype_unichem\local\titration;

/**
 * Redox titration, calculated from the Nernst equations of both pairs.
 *
 * The potentials are formal ones, so the concentration of H+ is part of them. The titrant oxidises the analyte if its potential
 * is higher, otherwise it reduces it.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class redox_curve implements titration_curve {
    /** @var float Slope of the Nernst equation at 25 °C in V. */
    private const SLOPE = 0.05916;

    /** @var int Steps of the search, enough for the precision of a float. */
    private const STEPS = 60;

    /** @var float Share of the equivalence volume at which the curve starts. Without titrant there is no defined potential. */
    private const START = 0.01;

    /**
     * Constructor.
     *
     * @param float[] $potentials Formal potentials of the analyte and the titrant in V.
     * @param int[] $electrons Electrons in the half reactions of the analyte and the titrant.
     * @param float $concentration Concentration of the analyte in mol/L.
     * @param float $volume Volume of the analyte in mL.
     * @param float $titrant Concentration of the titrant in mol/L.
     */
    public function __construct(
        /** @var float[] Formal potentials of the analyte and the titrant in V. */
        private readonly array $potentials,
        /** @var int[] Electrons in the half reactions of the analyte and the titrant. */
        private readonly array $electrons,
        /** @var float Concentration of the analyte in mol/L. */
        private readonly float $concentration,
        /** @var float Volume of the analyte in mL. */
        private readonly float $volume,
        /** @var float Concentration of the titrant in mol/L. */
        private readonly float $titrant,
    ) {
    }

    #[\Override]
    public function get_value(float $volume): float {
        $isoxidation = $this->potentials[1] > $this->potentials[0];
        $analyte = $this->electrons[0] * $this->concentration * $this->volume;
        $titrant = $this->electrons[1] * $this->titrant * $volume;
        [$low, $high] = [min($this->potentials) - 2, max($this->potentials) + 2];
        for ($step = 0; $step < self::STEPS; $step++) {
            $middle = ($low + $high) / 2;
            // Electrons that are missing in both pairs, compared with the start. The number rises with the potential.
            $given = $analyte * ($this->get_oxidised(0, $middle) - ($isoxidation ? 0 : 1));
            $taken = $titrant * (($isoxidation ? 1 : 0) - $this->get_oxidised(1, $middle));
            if ($given < $taken) {
                $low = $middle;
            } else {
                $high = $middle;
            }
        }
        return ($low + $high) / 2;
    }

    /**
     * Share of the oxidised form.
     *
     * @param int $pair 0 for the analyte, 1 for the titrant.
     * @param float $potential Potential in V.
     * @return float
     */
    private function get_oxidised(int $pair, float $potential): float {
        return 1 / (1 + 10 ** (-$this->electrons[$pair] * ($potential - $this->potentials[$pair]) / self::SLOPE));
    }

    #[\Override]
    public function get_equivalence(float $number): float {
        return $number * $this->electrons[0] * $this->concentration * $this->volume / ($this->electrons[1] * $this->titrant);
    }

    #[\Override]
    public function count_equivalences(): int {
        return 1;
    }

    #[\Override]
    public function get_first_volume(): float {
        return self::START * $this->get_equivalence(1);
    }

    #[\Override]
    public function get_unit(): string {
        return 'V';
    }

    #[\Override]
    public function get_range(): array {
        return [floor(2 * min($this->potentials) - 0.4) / 2, ceil(2 * max($this->potentials) + 0.4) / 2];
    }
}
