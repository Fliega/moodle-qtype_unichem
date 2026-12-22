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

namespace qtype_unichem\local\thermodynamics;

/**
 * Phase diagram of a pure substance, calculated from its triple point and critical point.
 *
 * The boundaries to the gas follow the equation of Clausius and Clapeyron. With a boiling point, the heat of vaporisation changes
 * evenly with the temperature. Melting is a straight line. Temperatures are in K, pressures in bar.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class phase_diagram {
    /** @var float Gas constant in kJ/(mol K). */
    private const GAS_CONSTANT = 8.314462618e-3;

    /** @var float Normal pressure in bar. */
    public const ATMOSPHERE = 1.01325;

    /** @var float Heat of vaporisation at 0 K in units of the gas constant. */
    private readonly float $vaporisation;

    /** @var float Change of the heat of vaporisation with the temperature in units of the gas constant. */
    private readonly float $change;

    /** @var float Heat of sublimation in units of the gas constant. */
    private readonly float $sublimation;

    /**
     * Constructor.
     *
     * @param float[] $triple Temperature and pressure of the triple point.
     * @param float[] $critical Temperature and pressure of the critical point, both higher.
     * @param float $slope Slope of the melting line in bar/K, not 0.
     * @param float $sublimation Heat of sublimation in kJ/mol.
     * @param float|null $boiling Boiling point at normal pressure, null if it is not known.
     */
    public function __construct(
        /** @var float[] Temperature and pressure of the triple point. */
        public readonly array $triple,
        /** @var float[] Temperature and pressure of the critical point. */
        public readonly array $critical,
        /** @var float Slope of the melting line. */
        private readonly float $slope,
        float $sublimation,
        ?float $boiling = null,
    ) {
        $this->sublimation = $sublimation / self::GAS_CONSTANT;
        // Both points have to lie on ln(p / p0) = a (1 / T0 - 1 / T) + b ln(T / T0), where T0 and p0 belong to the triple point.
        $inverse = static fn(float $temperature): float => 1 / $triple[0] - 1 / $temperature;
        $height = log($critical[1] / $triple[1]);
        if ($boiling === null) {
            $this->change = 0.0;
        } else {
            $ratio = $inverse($boiling) / $inverse($critical[0]);
            $this->change = (log(self::ATMOSPHERE / $triple[1]) - $ratio * $height)
                / (log($boiling / $triple[0]) - $ratio * log($critical[0] / $triple[0]));
        }
        $this->vaporisation = ($height - $this->change * log($critical[0] / $triple[0])) / $inverse($critical[0]);
    }

    /**
     * Whether the vapour pressure rises all the way from the triple point to the critical point.
     *
     * @return bool
     */
    public function is_rising(): bool {
        $heats = [
            $this->vaporisation + $this->change * $this->triple[0], $this->vaporisation + $this->change * $this->critical[0],
        ];
        return min($heats) > 0;
    }

    /**
     * Pressure at which the gas is in equilibrium with the solid or the liquid.
     *
     * @param float $temperature Temperature up to the critical one.
     * @return float
     */
    public function get_vapour_pressure(float $temperature): float {
        $inverse = 1 / $this->triple[0] - 1 / $temperature;
        return $this->triple[1] * exp($temperature < $this->triple[0]
            ? $this->sublimation * $inverse
            : $this->vaporisation * $inverse + $this->change * log($temperature / $this->triple[0]));
    }

    /**
     * Temperature at which the gas is in equilibrium with the solid or the liquid.
     *
     * @param float $pressure Pressure up to the critical one.
     * @return float
     */
    public function get_vapour_temperature(float $pressure): float {
        if ($pressure < $this->triple[1]) {
            return 1 / (1 / $this->triple[0] - log($pressure / $this->triple[1]) / $this->sublimation);
        }
        [$low, $high] = [$this->triple[0], $this->critical[0]];
        for ($i = 0; $i < 50; $i++) {
            $middle = ($low + $high) / 2;
            [$low, $high] = $this->get_vapour_pressure($middle) < $pressure ? [$middle, $high] : [$low, $middle];
        }
        return ($low + $high) / 2;
    }

    /**
     * Temperature at which solid and liquid are in equilibrium.
     *
     * @param float $pressure Pressure from the triple point on.
     * @return float
     */
    public function get_melting_temperature(float $pressure): float {
        return $this->triple[0] + ($pressure - $this->triple[1]) / $this->slope;
    }

    /**
     * Phase at a temperature and a pressure.
     *
     * @param float $temperature Temperature.
     * @param float $pressure Pressure.
     * @return phase
     */
    public function get_phase(float $temperature, float $pressure): phase {
        [$istriple, $iscritical] = [$pressure > $this->triple[1], $pressure >= $this->critical[1]];
        return match (true) {
            $istriple && $temperature < $this->get_melting_temperature($pressure) => phase::SOLID,
            !$istriple && $temperature < $this->get_vapour_temperature($pressure) => phase::SOLID,
            $temperature > $this->critical[0] => $iscritical ? phase::SUPERCRITICAL : phase::GAS,
            $istriple && ($iscritical || $temperature < $this->get_vapour_temperature($pressure)) => phase::LIQUID,
            default => phase::GAS,
        };
    }
}
