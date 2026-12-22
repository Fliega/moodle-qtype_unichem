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
 * Concentration of one reactant at different times.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class concentration_series implements rate_data {
    /** @var int[] Orders whose integrated rate laws are compared. */
    public const ORDERS = [0, 1, 2];

    /** @var float Smallest quality of the line for the right order. */
    private const QUALITY = 0.98;

    /** @var float How many times worse the lines of all other orders have to be. */
    private const CONTRAST = 4.0;

    /** @var float Smallest lack of quality of the lines of all other orders. */
    private const CURVATURE = 0.001;

    /**
     * Constructor.
     *
     * @param float[] $times Rising times.
     * @param float[] $concentrations Positive concentrations.
     */
    public function __construct(
        /** @var float[] Times. */
        private readonly array $times,
        /** @var float[] Concentrations. */
        private readonly array $concentrations,
    ) {
    }

    /**
     * Values that fall on a line for an order.
     *
     * @param int $order Order, 0 to 2.
     * @return float[] Concentrations, their logarithms or their inverses.
     */
    public function transform(int $order): array {
        return array_map(static fn(float $value): float => match ($order) {
            0 => $value,
            1 => log($value),
            2 => 1 / $value,
        }, $this->concentrations);
    }

    /**
     * Line for an order.
     *
     * @param int $order Order, 0 to 2.
     * @return regression
     */
    public function fit(int $order): regression {
        return regression::fit($this->times, $this->transform($order));
    }

    #[\Override]
    public function get_orders(): ?array {
        $errors = array_map(fn(int $order): float => 1 - $this->fit($order)->quality, self::ORDERS);
        asort($errors);
        $order = (float)array_key_first($errors);
        [$best, $second] = array_values($errors);
        $isclear = $best <= 1 - self::QUALITY && $second >= max(self::CURVATURE, self::CONTRAST * $best);
        return $isclear && $this->get_constant([$order]) !== null ? [$order] : null;
    }

    #[\Override]
    public function get_constant(array $orders): ?float {
        if (!in_array($orders[0], array_map('floatval', self::ORDERS), true)) {
            return null;
        }
        $order = (int)$orders[0];
        $constant = ($order === 2 ? 1 : -1) * $this->fit($order)->slope;
        return $constant > 0 ? $constant : null;
    }

    /**
     * Time in which the first concentration falls to its half.
     *
     * @param float $order Order.
     * @return float|null Null if there is none for this order.
     */
    public function get_half_life(float $order): ?float {
        $constant = $this->get_constant([$order]);
        $first = $this->concentrations[0];
        return $constant === null ? null : match ((int)$order) {
            0 => $first / (2 * $constant),
            1 => log(2) / $constant,
            2 => 1 / ($constant * $first),
        };
    }
}
