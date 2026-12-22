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
 * Titration of an acid with a strong base, or of a base with a strong acid, calculated from the charge balance.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class acid_base_curve implements titration_curve {
    /** @var float Ion product of water at 25 °C. */
    private const KW = 1e-14;

    /** @var int Steps of the search, enough for the precision of a float. */
    private const STEPS = 60;

    /**
     * Constructor.
     *
     * @param bool $isacid Whether the analyte is an acid.
     * @param float[] $constants Values of pKa, rising; those of the conjugate acids for a base. None for a strong acid or base.
     * @param float $concentration Concentration of the analyte in mol/L.
     * @param float $volume Volume of the analyte in mL.
     * @param float $titrant Concentration of the titrant in mol/L.
     */
    public function __construct(
        /** @var bool Whether the analyte is an acid. */
        private readonly bool $isacid,
        /** @var float[] Values of pKa, rising. */
        private readonly array $constants,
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
        $total = $this->volume + $volume;
        $analyte = $this->concentration * $this->volume / $total;
        $titrant = $this->titrant * $volume / $total;
        [$low, $high] = [-2.0, 16.0];
        for ($step = 0; $step < self::STEPS; $step++) {
            $middle = ($low + $high) / 2;
            if ($this->get_charge($middle, $analyte, $titrant) > 0) {
                $low = $middle;
            } else {
                $high = $middle;
            }
        }
        return ($low + $high) / 2;
    }

    /**
     * Sum of all charges at a pH. It falls with the pH and is 0 at the right one.
     *
     * @param float $ph The pH.
     * @param float $analyte Concentration of the analyte in the mixture.
     * @param float $titrant Concentration of the titrant in the mixture.
     * @return float
     */
    private function get_charge(float $ph, float $analyte, float $titrant): float {
        $protons = 10 ** -$ph;
        $lost = $this->get_lost_protons($ph);
        $charge = $this->isacid ? $titrant - $analyte * $lost : $analyte * ($this->count_equivalences() - $lost) - $titrant;
        return $protons - self::KW / $protons + $charge;
    }

    /**
     * Average number of protons that a molecule of the acid, or of the conjugate acid, has lost.
     *
     * @param float $ph The pH.
     * @return float
     */
    private function get_lost_protons(float $ph): float {
        if (!$this->constants) {
            return $this->isacid ? 1.0 : 0.0;
        }
        $terms = [1.0];
        foreach (array_values($this->constants) as $index => $constant) {
            $terms[] = $terms[$index] * 10 ** ($ph - $constant);
        }
        $lost = 0.0;
        foreach ($terms as $count => $term) {
            $lost += $count * $term;
        }
        return $lost / array_sum($terms);
    }

    #[\Override]
    public function get_equivalence(float $number): float {
        return $number * $this->concentration * $this->volume / $this->titrant;
    }

    #[\Override]
    public function count_equivalences(): int {
        return max(1, count($this->constants));
    }

    #[\Override]
    public function get_first_volume(): float {
        return 0.0;
    }

    #[\Override]
    public function get_unit(): string {
        return 'pH';
    }

    #[\Override]
    public function get_range(): array {
        return [0.0, 14.0];
    }
}
