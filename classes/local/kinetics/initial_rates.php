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
 * Initial rates of experiments with different concentrations.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class initial_rates implements rate_data {
    /** @var float Largest difference between a fitted order and the next half. */
    private const ROUNDING = 0.15;

    /**
     * Constructor.
     *
     * @param float[][] $concentrations Positive concentrations of the reactants in each experiment.
     * @param float[] $rates Positive rate of each experiment.
     */
    public function __construct(
        /** @var float[][] Concentrations of the reactants in each experiment. */
        private readonly array $concentrations,
        /** @var float[] Rate of each experiment. */
        private readonly array $rates,
    ) {
    }

    #[\Override]
    public function get_orders(): ?array {
        $logarithms = array_map(static fn(array $row): array => array_map('log', $row), $this->concentrations);
        $fitted = regression::fit_plane($logarithms, array_map('log', $this->rates));
        if ($fitted === null) {
            return null;
        }
        $orders = [];
        foreach ($fitted as $order) {
            // Adding 0 turns a negative zero into a plain one.
            $rounded = round(2 * $order) / 2 + 0.0;
            if (abs($rounded - $order) > self::ROUNDING) {
                return null;
            }
            $orders[] = $rounded;
        }
        return $orders;
    }

    #[\Override]
    public function get_constant(array $orders): ?float {
        $logarithms = [];
        foreach ($this->concentrations as $index => $row) {
            $sum = log($this->rates[$index]);
            foreach (array_values($row) as $i => $concentration) {
                $sum -= $orders[$i] * log($concentration);
            }
            $logarithms[] = $sum;
        }
        $constant = exp(array_sum($logarithms) / count($logarithms));
        return is_finite($constant) ? $constant : null;
    }
}
